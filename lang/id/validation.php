<?php

/*
 * Pesan validasi berbahasa Indonesia yang hangat dan tidak menghakimi (NFR-02). Hanya aturan yang
 * dipakai form TandaRasa; aturan lain otomatis memakai teks bahasa Inggris (fallback_locale).
 */

return [

    'accepted' => 'Kamu perlu menyetujui :attribute untuk melanjutkan.',
    'confirmed' => 'Ulangan :attribute belum sama. Coba ketik ulang, ya.',
    'current_password' => 'Kata sandinya belum cocok. Coba lagi, ya.',
    'email' => 'Format :attribute belum benar. Coba cek lagi, ya.',
    'lowercase' => ':Attribute perlu ditulis dengan huruf kecil.',
    'max' => [
        'string' => ':Attribute paling banyak :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter, ya.',
    ],
    'password' => [
        'letters' => ':Attribute perlu memuat setidaknya satu huruf.',
        'mixed' => ':Attribute perlu memuat huruf besar dan huruf kecil.',
        'numbers' => ':Attribute perlu memuat setidaknya satu angka.',
        'symbols' => ':Attribute perlu memuat setidaknya satu simbol, misalnya ! atau #.',
        'uncompromised' => ':Attribute ini pernah muncul di kebocoran data. Pakai kata sandi lain, ya.',
    ],
    'required' => ':Attribute perlu diisi dulu, ya.',
    'string' => ':Attribute perlu berupa teks.',
    'unique' => ':Attribute ini sudah dipakai. Coba yang lain, ya.',

    'custom' => [
        'email' => [
            'unique' => 'Email ini sudah terdaftar. Coba masuk, atau pakai email lain.',
        ],
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'password_confirmation' => 'ulangan kata sandi',
        'current_password' => 'kata sandi saat ini',
        'code' => 'kode',
        'recovery_code' => 'kode pemulihan',
    ],

];
