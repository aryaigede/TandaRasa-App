<?php

use Illuminate\Support\Facades\Route;

/*
 * Pengaturan akun dibuka dari halaman Profil (PB11). Halaman tampilan bawaan starter kit dihapus
 * karena aplikasi selalu memakai mode terang.
 */
Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
