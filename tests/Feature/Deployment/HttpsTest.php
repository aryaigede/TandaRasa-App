<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/*
 * Akses lewat HTTPS di hosting publik (NFR-05, NFR09). Lihat docs/deployment.md.
 */

/**
 * Boot ulang AppServiceProvider dengan environment tertentu. Selalu dikembalikan ke "testing"
 * supaya aturan production (sandi ketat, larangan migrate:fresh) tidak bocor ke tes lain.
 */
function bootAppIn(string $environment, Closure $callback): void
{
    try {
        app()->detectEnvironment(fn () => $environment);
        app()->getProvider(AppServiceProvider::class)?->boot();

        $callback();
    } finally {
        app()->detectEnvironment(fn () => 'testing');
        app()->getProvider(AppServiceProvider::class)?->boot();
    }
}

test('di production semua link dibuat dengan https', function () {
    config(['app.url' => 'http://tandarasa.test']);
    url()->useOrigin('http://tandarasa.test');

    bootAppIn('production', function () {
        expect(url('/dashboard'))->toBe('https://tandarasa.test/dashboard')
            ->and(route('dashboard'))->toBe('https://tandarasa.test/dashboard');
    });
});

test('di luar production link mengikuti skema APP_URL', function () {
    config(['app.url' => 'http://tandarasa.test']);
    url()->useOrigin('http://tandarasa.test');

    expect(route('dashboard'))->toBe('http://tandarasa.test/dashboard');
});

/**
 * Rute sementara yang menampilkan apa yang dilihat aplikasi tentang permintaan dari proxy.
 */
function requestSeenThroughProxy(): TestResponse
{
    Route::get('/_tes-proxy', fn (Request $request) => [
        'secure' => $request->secure(),
        'ip' => $request->ip(),
    ]);

    return test()
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'])
        ->get('/_tes-proxy');
}

test('secara bawaan header dari proxy tidak dipercaya, jadi IP pengunjung tidak bisa dipalsukan', function () {
    expect(config('trustedproxy.proxies'))->toBeNull();

    requestSeenThroughProxy()->assertExactJson(['secure' => false, 'ip' => '10.0.0.5']);
});

test('proxy dari TRUSTED_PROXIES dipercaya untuk HTTPS dan IP pengunjung', function () {
    config(['trustedproxy.proxies' => '10.0.0.0/8, 192.168.1.1']);

    requestSeenThroughProxy()->assertExactJson(['secure' => true, 'ip' => '203.0.113.7']);
});

test('daftar proxy tepercaya dibaca dari env TRUSTED_PROXIES', function () {
    $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = '10.0.0.0/8';

    try {
        expect(require config_path('trustedproxy.php'))->toBe(['proxies' => '10.0.0.0/8']);
    } finally {
        unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
    }

    expect(require config_path('trustedproxy.php'))->toBe(['proxies' => null]);
});

test('proxy di luar TRUSTED_PROXIES tetap tidak dipercaya', function () {
    config(['trustedproxy.proxies' => '192.168.1.1']);

    requestSeenThroughProxy()->assertExactJson(['secure' => false, 'ip' => '10.0.0.5']);
});
