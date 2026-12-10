# TandaRasa — Aturan Frontend

Berlaku untuk semua pekerjaan di `resources/views`, `resources/css`, `resources/js`, dan `routes/web.php`.
Aturan proyek dan domain di `tandarasa-project.md` dan `tandarasa-domain.md` tetap berlaku dan menang bila berbeda.

## Batas frontend dan backend

- Frontend hanya memanggil Action di `app/Actions/` dan menampilkan hasilnya. Jangan menulis query Eloquent, aturan tier, atau validasi bisnis di komponen Livewire.
- Kontrak Action ada di `docs/api-mapping.md` bagian 2 dan 3. Ikuti nama field persis seperti di sana.
- Bila Action yang dibutuhkan belum ada di branch saat ini: **berhenti dan laporkan**. Jangan membuat Action, model, migrasi, job, atau seeder sendiri; itu milik backend. Boleh membuat data contoh di dalam komponen hanya bila aku memintanya, dengan bentuk yang sama persis dengan kontrak, dan diberi komentar `// TODO: ganti dengan <NamaAction>`.
- Pengguna selalu `auth()->user()`. Jangan pernah menerima `user_id` dari input. Halaman detail menerima `entryId` dan menyerahkan pengecekan kepemilikan ke Action (hasilnya 404).

## Struktur Livewire 4

- Halaman = single-file component di `resources/views/pages/⚡<nama>.blade.php`, didaftarkan di `routes/web.php` dengan `Route::livewire('<url>', 'pages::<nama>')->name('<nama>')` di dalam grup `auth` (ikuti pola `routes/settings.php`).
- Komponen tampilan yang dipakai ulang (kartu tier, kartu dukungan, pemilih mood) di `resources/views/components/`.
- Pakai komponen Flux bila ada (`flux:button`, `flux:textarea`, `flux:card`, `flux:badge`, `flux:modal`). Cek dokumentasi lewat Boost (`search-docs`) sebelum menebak API Flux atau Livewire 4.

## Layar prioritas (urutan demo)

1. Check-in: pemilih mood 1–5 satu ketukan (ikon + label, bukan warna saja) yang langsung memanggil `SaveDailyEntry`; textarea jurnal opsional dengan pemantik refleksi; mode edit bila `GetTodayEntry` mengembalikan entri. Isian tidak hilang saat error; error tampil lewat `@error`.
2. Hasil entri (`GetEntryResult`): status `pending`/`processing` → "Sedang membaca entrimu…" dengan `wire:poll.3s`; lewat ±10 detik atau `failed` → "Analisis tertunda. Entrimu sudah tersimpan."; `done` → label tier (`Tier::label()`) + ikon, `reason`, `summary`, `responseMessage`, kartu 1–3 `interventions` (hanya Kuning), kartu Pusat Dukungan bila `showSupport`, kontak darurat bila `safetyFlag`. Selalu tampilkan "Hasil ini indikasi awal, bukan diagnosis." Hentikan polling setelah `done`.
3. Dashboard (`GetDashboardSummary` + `GetMoodChart`): tombol "Check-in hari ini"/"Ubah entri", tier terbaru atau status tertunda, grafik 7 hari Chart.js.
4. Pusat Dukungan (`GetSupportContacts`): bisa dibuka dari navigasi kapan saja. Bila `verified_at` null tampilkan "Data belum diverifikasi" dan jangan jadikan nomor tautan `tel:`. Jangan pernah menulis nomor atau jam layanan sendiri.

## Grafik 7 hari

- Chart.js (dependensi `chart.js` sudah disetujui tim). Inisialisasi lewat Alpine (`x-data`, `x-init`) di file JS terpisah di `resources/js/`, data dari Livewire sebagai JSON.
- Hari dengan `moodScore` null = celah (`spanGaps: false`), bukan nol. Sumbu Y 1–5. Ikon/label tier per hari di bawah grafik, bukan warna saja. Harus terbaca di lebar 360 px.
- Hancurkan instance chart lama sebelum membuat ulang (Livewire bisa merender ulang).

## Gaya visual (dari prototipe Figma)

- Sumber: https://www.figma.com/design/nRMVpzCuCStJpL0NkQfI73. Ambil warna, radius, spasi, dan font lewat Figma MCP (`get_variable_defs`, `get_design_context`) dan pindahkan ke `@theme` di `resources/css/app.css`. Jangan menulis nilai hex acak di kelas.
- Font: Fredoka (judul) dan Plus Jakarta Sans (teks), menggantikan Instrument Sans.
- Latar krem, kartu membulat, gradasi ungu-oranye lembut, maskot "Rasa". Hasil Figma adalah referensi; terjemahkan ke Tailwind + Flux, jangan salin markup absolut-posisi.
- Mobile-first (360–430 px), tetap rapi di desktop. Mode gelap tidak wajib untuk demo.

## Teks dan aksesibilitas

- Bahasa Indonesia santai, hangat, tidak menghakimi (NFR-02), termasuk pesan error dan tampilan kosong. Hindari "diagnosis", "gangguan", "penyakit", dan label klinis.
- Setiap halaman punya tampilan loading (`wire:loading`), kosong (pengguna baru), dan error.
- Target sentuh minimal 44 px, label pada setiap input, kontras cukup, tier selalu ikon + teks.

## Tes

- Setiap halaman baru punya tes Pest di `tests/Feature/Pages/`: tamu dialihkan ke login, pemilik melihat datanya, entri milik akun lain menghasilkan 404, dan teks wajib (keterangan bukan diagnosis, status tertunda) muncul. Pakai factory yang ada (`EntryFactory`, `AnalysisResultFactory`, `SupportContactFactory`) dan `Livewire::test()`.
- Sebelum commit: `vendor/bin/pint --dirty` lalu `php artisan test`.
