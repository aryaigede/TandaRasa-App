<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Backup database harian (NFR09), dijadwalkan pukul 02.00 WIB di routes/console.php. Hasilnya ada di
 * folder deployment.backup.path dan disimpan selama deployment.backup.keep_days hari.
 *
 * Backup memuat isi jurnal, jadi file backup hanya bisa dibaca pemiliknya dan log hanya mencatat nama
 * file atau jenis error. Pesan error lengkap hanya tampil di terminal saat perintah dijalankan manual.
 */
#[Signature('tandarasa:backup-database')]
#[Description('Backup database ke storage privat dan hapus backup yang melewati batas simpan')]
class BackupDatabase extends Command
{
    /**
     * Hanya file dengan pola nama ini yang ikut dihapus saat membersihkan backup lama.
     */
    private const FILE_PATTERN = '/^tandarasa-\d{4}-\d{2}-\d{2}-\d{6}\.(sql|sqlite)$/';

    public function handle(): int
    {
        $connection = config()->string('database.default');
        /** @var array<string, mixed> $config */
        $config = config()->array("database.connections.{$connection}");
        $driver = is_string($config['driver'] ?? null) ? $config['driver'] : '';
        $directory = config()->string('deployment.backup.path');
        $file = $directory.DIRECTORY_SEPARATOR.'tandarasa-'.now()->format('Y-m-d-His').($driver === 'sqlite' ? '.sqlite' : '.sql');

        try {
            File::ensureDirectoryExists($directory, 0700);

            match ($driver) {
                'sqlite' => $this->backupSqlite($connection, $file),
                'mysql', 'mariadb' => $this->backupMysql($config, $directory, $file),
                default => throw new RuntimeException("Backup untuk driver database [{$driver}] belum didukung. Gunakan MySQL/MariaDB atau SQLite."),
            };

            if (! File::exists($file) || File::size($file) === 0) {
                throw new RuntimeException('File backup kosong atau tidak terbentuk.');
            }
        } catch (Throwable $e) {
            File::delete($file);

            Log::error('Backup database gagal.', [
                'driver' => $driver,
                'error' => $e::class,
                'exit_code' => $e->getCode(),
            ]);
            $this->components->error('Backup database gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        chmod($file, 0600);
        $deleted = $this->pruneOldBackups($directory, basename($file));

        Log::info('Backup database selesai.', ['file' => basename($file), 'deleted_old' => $deleted]);
        $this->components->info("Backup tersimpan di {$file}.");

        return self::SUCCESS;
    }

    /**
     * VACUUM INTO menghasilkan salinan yang utuh walau ada penulisan saat backup berjalan.
     */
    private function backupSqlite(string $connection, string $file): void
    {
        DB::connection($connection)->statement('VACUUM INTO ?', [$file]);
    }

    /**
     * Sandi diberikan lewat file opsi sementara, bukan argumen perintah, supaya tidak terlihat di daftar
     * proses server. --no-tablespaces dibutuhkan karena akun database di shared hosting biasanya tidak
     * punya hak PROCESS.
     *
     * @param  array<string, mixed>  $config
     */
    private function backupMysql(array $config, string $directory, string $file): void
    {
        $credentials = $directory.DIRECTORY_SEPARATOR.'.mysql-'.Str::random(16).'.cnf';

        try {
            File::put($credentials, "[client]\npassword=".$this->optionFileValue((string) ($config['password'] ?? ''))."\n");
            chmod($credentials, 0600);

            $socket = (string) ($config['unix_socket'] ?? '');
            $server = $socket !== ''
                ? ['--socket='.$socket]
                : ['--host='.(string) ($config['host'] ?? ''), '--port='.(string) ($config['port'] ?? '')];

            $result = Process::timeout(900)->run([
                'mysqldump',
                '--defaults-extra-file='.$credentials, // Wajib menjadi opsi pertama.
                '--single-transaction',
                '--quick',
                '--no-tablespaces',
                ...$server,
                '--user='.(string) ($config['username'] ?? ''),
                '--result-file='.$file,
                (string) ($config['database'] ?? ''),
            ]);

            if ($result->failed()) {
                throw new RuntimeException(trim($result->errorOutput()) ?: 'mysqldump gagal.', $result->exitCode() ?? 1);
            }
        } finally {
            File::delete($credentials);
        }
    }

    /**
     * Nilai untuk file opsi MySQL: backslash di-escape lalu dibungkus kutip, supaya karakter seperti #
     * tidak dianggap awal komentar.
     */
    private function optionFileValue(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);

        if (! str_contains($value, '"')) {
            return '"'.$value.'"';
        }

        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.str_replace('"', '\\"', $value).'"';
    }

    private function pruneOldBackups(string $directory, string $latest): int
    {
        $threshold = now()->subDays(max(1, config()->integer('deployment.backup.keep_days')))->getTimestamp();
        $deleted = 0;

        foreach (File::files($directory) as $backup) {
            $name = $backup->getFilename();

            if ($name === $latest || ! preg_match(self::FILE_PATTERN, $name) || $backup->getMTime() >= $threshold) {
                continue;
            }

            File::delete($backup->getPathname());
            $deleted++;
        }

        return $deleted;
    }
}
