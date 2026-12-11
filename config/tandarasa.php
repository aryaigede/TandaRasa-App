<?php

/*
|--------------------------------------------------------------------------
| Teks tetap TandaRasa
|--------------------------------------------------------------------------
|
| Teks yang dilihat pengguna dan tidak berasal dari AI (docs/api-mapping.md bagian 4 dan 5).
| Dikumpulkan di satu file supaya mudah direview tim. Aturan untuk setiap teks di sini:
| suportif dan tidak menghakimi, tanpa label diagnosis, tanpa saran obat atau tindakan medis.
| Tes tests/Feature/FixedTextsTest.php memeriksa istilah terlarang.
|
*/

return [

    /*
     * Respons di halaman hasil (field `responseMessage` pada EntryResult).
     * - hijau: afirmasi ringan dan ajakan refleksi (FR-16).
     * - kuning: pengantar untuk micro-intervention di bawahnya (FR-17).
     * - merah: pesan suportif dan arahan ke Pusat Dukungan; keputusan tetap di tangan pengguna (FR-18).
     * - safety: indikasi keselamatan, dipakai apa pun tiernya (FR-24).
     */
    'responses' => [
        'hijau' => 'Kondisimu terlihat cukup stabil. Terima kasih sudah meluangkan waktu untuk dirimu hari ini. Kalau mau, coba ingat satu hal kecil yang membuatmu bersyukur hari ini.',
        'kuning' => 'Sepertinya beberapa hari ini cukup berat. Kamu tidak harus menyelesaikan semuanya sekaligus. Coba satu langkah kecil di bawah ini, ya.',
        'merah' => 'Beberapa hari terakhir sepertinya berat untukmu, dan kamu tidak perlu menanggungnya sendirian. Layanan konseling kampus siap mendengarkan kalau kamu mau. Kapan menghubungi mereka, sepenuhnya keputusanmu.',
        'safety' => 'Terima kasih sudah mau menuliskan perasaanmu. Kamu tidak sendirian. Kalau kamu merasa tidak aman atau butuh teman bicara sekarang, kamu bisa menghubungi layanan di bawah ini kapan pun kamu siap.',
    ],

    /*
     * Micro-intervention cadangan untuk tier kuning (FR-17): dipakai bila entri tidak punya saran
     * dari AI, misalnya entri tanpa jurnal yang tidak dikirim ke AI (FR-09). Satu sampai tiga
     * saran, masing-masing bisa dilakukan kurang dari 15 menit, maksimal 150 karakter.
     */
    'fallback_interventions' => [
        'Tarik napas pelan 4 hitungan, tahan 4 hitungan, lalu buang 6 hitungan. Ulangi 5 kali.',
        'Jalan santai atau regangkan badan selama 10 menit, jauh dari layar.',
        'Tulis 3 hal paling penting untuk besok, lalu biarkan sisanya dulu.',
    ],

    /*
     * Hasil untuk entri tanpa jurnal (FR-09, FR-12): entri ini tidak dikirim ke AI, sinyalnya dari
     * skor mood (1 = tinggi, 2 = sedang, 3–5 = rendah). `reasons` maksimal 200 karakter per sinyal,
     * `summary` maksimal 400 karakter.
     */
    'mood_rule' => [
        'reasons' => [
            'tinggi' => 'Kamu memilih skor mood 1, tanda hari ini terasa sangat berat untukmu.',
            'sedang' => 'Kamu memilih skor mood 2, tanda hari ini terasa cukup berat untukmu.',
            'rendah' => 'Skor mood yang kamu pilih menunjukkan kondisimu cukup baik.',
        ],
        'summary' => 'Hasil ini hanya dari skor mood karena entri ini tanpa jurnal. Kalau mau, tulis beberapa kalimat jurnal supaya gambarannya lebih lengkap.',
    ],

];
