<?php

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/*
 * Backup database berkala (NFR09, docs/deployment.md). Backup memuat isi jurnal, jadi disimpan di
 * storage privat dan kegagalannya dicatat tanpa sandi database.
 */

beforeEach(function () {
    $this->backupDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tandarasa-backup-'.Str::random(8);
    config(['deployment.backup.path' => $this->backupDir, 'deployment.backup.keep_days' => 14]);
});

afterEach(function () {
    File::deleteDirectory($this->backupDir);
});

/**
 * Jalankan callback dengan koneksi utama lain, lalu kembalikan ke koneksi tes supaya transaksi
 * RefreshDatabase tetap di-rollback pada koneksi yang benar.
 */
function usingDefaultConnection(string $name, array $config, Closure $callback): void
{
    $original = config('database.default');
    config(["database.connections.{$name}" => $config, 'database.default' => $name]);

    try {
        $callback();
    } finally {
        config(['database.default' => $original]);
        DB::purge($name);
    }
}

function mysqlTestConfig(): array
{
    return [
        'driver' => 'mysql',
        'host' => 'db.hosting.test',
        'port' => '3306',
        'database' => 'tandarasa_prod',
        'username' => 'tandarasa_user',
        'password' => 'Sandi"Rahasia#1\\',
        'unix_socket' => '',
    ];
}

/**
 * Semua file di folder backup, termasuk file tersembunyi (file opsi berisi sandi harus sudah hilang).
 *
 * @return list<string>
 */
function backupFiles(string $directory): array
{
    return collect(File::files($directory, hidden: true))->map->getFilename()->sort()->values()->all();
}

test('backup SQLite berisi salinan data', function () {
    $source = $this->backupDir.'-sumber.sqlite';
    touch($source);

    usingDefaultConnection('sumber', ['driver' => 'sqlite', 'database' => $source, 'prefix' => ''], function () {
        DB::statement('create table catatan (isi text)');
        DB::table('catatan')->insert(['isi' => 'entri uji']);

        $this->artisan('tandarasa:backup-database')->assertSuccessful();
    });

    $files = backupFiles($this->backupDir);
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/^tandarasa-\d{4}-\d{2}-\d{2}-\d{6}\.sqlite$/');

    $backup = new PDO('sqlite:'.$this->backupDir.DIRECTORY_SEPARATOR.$files[0]);
    expect($backup->query('select isi from catatan')->fetchColumn())->toBe('entri uji');
    $backup = null;

    unlink($source);
});

test('backup MySQL memakai mysqldump tanpa sandi di argumen perintah', function () {
    $credentials = null;

    Process::fake(function (PendingProcess $process) use (&$credentials) {
        $args = collect($process->command);
        $credentials = Str::after($args->first(fn ($arg) => str_starts_with($arg, '--defaults-extra-file=')), '=');
        $resultFile = Str::after($args->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '=');

        // Sandi hanya ada di file opsi sementara selama mysqldump berjalan.
        expect(File::get($credentials))->toBe("[client]\npassword='Sandi\"Rahasia#1\\\\'\n");
        File::put($resultFile, "-- dump uji\n");

        return Process::result();
    });

    usingDefaultConnection('mysql', mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')->assertSuccessful();
    });

    Process::assertRan(function (PendingProcess $process) {
        $args = $process->command;

        expect($args[0])->toBe('mysqldump')
            ->and($args[1])->toStartWith('--defaults-extra-file=')
            ->and($args)->toContain('--single-transaction', '--quick', '--no-tablespaces', '--host=db.hosting.test', '--port=3306', '--user=tandarasa_user')
            ->and(end($args))->toBe('tandarasa_prod')
            ->and(implode(' ', $args))->not->toContain('Rahasia');

        return true;
    });

    expect(File::exists($credentials))->toBeFalse();

    $files = backupFiles($this->backupDir);
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/^tandarasa-\d{4}-\d{2}-\d{2}-\d{6}\.sql$/');
});

test('backup MariaDB lewat socket memakai --socket', function () {
    Process::fake(function (PendingProcess $process) {
        $resultFile = Str::after(collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '=');
        File::put($resultFile, "-- dump uji\n");

        return Process::result();
    });

    usingDefaultConnection('mariadb', ['driver' => 'mariadb', 'unix_socket' => '/var/lib/mysql/mysql.sock'] + mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')->assertSuccessful();
    });

    Process::assertRan(function (PendingProcess $process) {
        expect($process->command)->toContain('--socket=/var/lib/mysql/mysql.sock')
            ->and(collect($process->command)->contains(fn ($arg) => str_starts_with($arg, '--host=')))->toBeFalse();

        return true;
    });
});

test('backup gagal dicatat di log tanpa sandi dan tidak menyisakan file', function () {
    Log::spy();
    File::ensureDirectoryExists($this->backupDir);
    $old = $this->backupDir.DIRECTORY_SEPARATOR.'tandarasa-2026-11-01-020000.sql';
    File::put($old, '-- backup lama');
    touch($old, now()->subDays(30)->getTimestamp());

    Process::fake(function (PendingProcess $process) {
        // mysqldump sempat menulis sebagian dump sebelum gagal.
        $resultFile = Str::after(collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '=');
        File::put($resultFile, "-- dump terpotong\n");

        return Process::result(
            errorOutput: "mysqldump: Got error: 1045: Access denied for user 'tandarasa_user'@'localhost' (using password: YES)",
            exitCode: 2,
        );
    });

    usingDefaultConnection('mysql', mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')
            ->expectsOutputToContain('Access denied')
            ->assertFailed();
    });

    Log::shouldHaveReceived('error')->once()->with('Backup database gagal.', [
        'driver' => 'mysql',
        'error' => RuntimeException::class,
        'exit_code' => 2,
    ]);

    // Dump terpotong dan file opsi berisi sandi dibersihkan, dan backup lama tidak dihapus bila backup baru gagal.
    expect(backupFiles($this->backupDir))->toBe(['tandarasa-2026-11-01-020000.sql']);
});

test('hasil dump yang tidak terbentuk atau kosong dianggap gagal', function (bool $createEmptyFile) {
    Process::fake(function (PendingProcess $process) use ($createEmptyFile) {
        if ($createEmptyFile) {
            File::put(Str::after(collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '='), '');
        }

        return Process::result();
    });

    usingDefaultConnection('mysql', mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')->assertFailed();
    });

    expect(backupFiles($this->backupDir))->toBe([]);
})->with([
    'file tidak terbentuk' => [false],
    'file kosong' => [true],
]);

test('sandi ditulis ke file opsi MySQL tanpa berubah arti', function (string $password, string $expectedLine) {
    $written = null;

    Process::fake(function (PendingProcess $process) use (&$written) {
        $args = collect($process->command);
        $written = File::get(Str::after($args->first(fn ($arg) => str_starts_with($arg, '--defaults-extra-file=')), '='));
        File::put(Str::after($args->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '='), "-- dump uji\n");

        return Process::result();
    });

    usingDefaultConnection('mysql', ['password' => $password] + mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')->assertSuccessful();
    });

    expect($written)->toBe("[client]\n{$expectedLine}\n");
})->with([
    // Dibungkus kutip supaya # tidak dianggap awal komentar.
    'biasa' => ['Sandi#Biasa', 'password="Sandi#Biasa"'],
    'ada kutip ganda dan backslash' => ['Sandi"Rahasia#1\\', 'password=\'Sandi"Rahasia#1\\\\\''],
    'ada kedua jenis kutip' => ['a\'b"c', 'password="a\'b\\"c"'],
    'kosong' => ['', 'password=""'],
]);

test('driver database yang belum didukung ditolak dengan jelas', function () {
    Process::fake();

    usingDefaultConnection('pgsql', ['driver' => 'pgsql', 'database' => 'tandarasa'], function () {
        $this->artisan('tandarasa:backup-database')
            ->expectsOutputToContain('pgsql')
            ->assertFailed();
    });

    Process::assertNothingRan();
});

test('backup lebih lama dari batas simpan dihapus, file lain tidak disentuh', function () {
    File::ensureDirectoryExists($this->backupDir);
    $file = fn (string $name, int $daysAgo) => tap($this->backupDir.DIRECTORY_SEPARATOR.$name, function (string $path) use ($daysAgo) {
        File::put($path, 'isi');
        touch($path, now()->subDays($daysAgo)->getTimestamp());
    });

    $file('tandarasa-2026-11-01-020000.sql', 20);
    $file('tandarasa-2026-11-10-020000.sqlite', 15);
    $file('tandarasa-2026-12-01-020000.sql', 3);
    $file('catatan-tim.txt', 60);

    Process::fake(function (PendingProcess $process) {
        $resultFile = Str::after(collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--result-file=')), '=');
        File::put($resultFile, "-- dump uji\n");

        return Process::result();
    });

    usingDefaultConnection('mysql', mysqlTestConfig(), function () {
        $this->artisan('tandarasa:backup-database')->assertSuccessful();
    });

    $files = backupFiles($this->backupDir);

    expect($files)->toHaveCount(3)
        ->and($files)->toContain('catatan-tim.txt', 'tandarasa-2026-12-01-020000.sql')
        ->and($files)->not->toContain('tandarasa-2026-11-01-020000.sql', 'tandarasa-2026-11-10-020000.sqlite');
});
