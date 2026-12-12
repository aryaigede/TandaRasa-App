<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('check-in', 'pages::check-in')->name('check-in');
    Route::livewire('entries/{entryId}', 'pages::entry-result')->whereNumber('entryId')->name('entry-result');
    Route::livewire('history', 'pages::history')->name('history');
    Route::livewire('support', 'pages::support')->name('support');
    Route::livewire('profile', 'pages::profile')->name('profile');
});

// Halaman penutup setelah hapus akun (FR-05). Pengguna sudah keluar, jadi tanpa middleware auth.
Route::view('account-deleted', 'pages.account-deleted')->name('account-deleted');

require __DIR__.'/settings.php';

// Alamat yang tidak dikenal tetap lewat grup web (sesi), supaya halaman 404 tahu pengguna sudah masuk
// dan menawarkan tombol kembali ke Beranda.
Route::fallback(fn () => abort(404));
