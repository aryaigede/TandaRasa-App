# Deployment TandaRasa (NFR09)

Panduan memasang TandaRasa di hosting publik dengan HTTPS dan backup berkala. Panduan ini ditulis untuk
**shared hosting dengan akses SSH dan database MySQL/MariaDB** (cPanel, hPanel, atau sejenisnya).
Catatan untuk VPS ada di bagian 6.

Komponen yang harus jalan di server:

| Komponen            | Fungsi                                                         | Cara jalan di shared hosting                       |
| ------------------- | -------------------------------------------------------------- | -------------------------------------------------- |
| Web                 | Halaman aplikasi (Livewire)                                    | Document root diarahkan ke folder `public/`        |
| Scheduler           | Pengingat check-in tiap menit, retry analisis AI tiap 15 menit, backup harian 02.00 WIB | Cron tiap menit: `php artisan schedule:run` |
| Queue worker        | Mengirim email pengingat dan menjalankan analisis AI          | Lewat scheduler: `QUEUE_WORK_VIA_SCHEDULER=true`  |
| Database            | MySQL/MariaDB, juga dipakai untuk sesi, cache, dan antrean     | Dibuat lewat panel hosting                         |
| Email               | Pengingat check-in dan reset sandi                             | SMTP email domain dari panel hosting               |

## 1. Kebutuhan server

- PHP **8.3 atau lebih baru**, untuk web dan CLI. Di shared hosting versi PHP web dan CLI sering berbeda:
  cek lewat SSH dengan `php -v`. Bila CLI masih versi lama, pakai path lengkap PHP 8.3+ dari panel
  (misalnya `/usr/local/bin/php83` atau `/opt/alt/php83/usr/bin/php`) di semua perintah dan cron.
- Ekstensi PHP: `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `dom`, `fileinfo`, `iconv`, `session`
  (cek dengan `composer check-platform-reqs --no-dev` setelah langkah 3.2).
- Composer 2 (bila tidak tersedia: unduh `composer.phar` ke folder proyek, lalu pakai `php composer.phar`).
- MySQL 8 atau MariaDB 10.6+, dan perintah `mysqldump` tersedia di SSH (`mysqldump --version`).
- Cron yang bisa dijalankan **tiap menit**. Pengingat check-in dicocokkan per menit dengan jam pilihan
  pengguna; bila hosting hanya mengizinkan cron tiap 5 menit atau lebih, pengingat bisa terlewat.
- Sertifikat SSL untuk domain (biasanya gratis lewat AutoSSL/Let's Encrypt di panel).
- Node.js **tidak wajib** di server: aset bisa di-build di laptop (langkah 3.4).

## 2. Isi `.env` production

Salin `.env.example` menjadi `.env` di server, lalu ubah nilai berikut. File `.env` tidak boleh
di-commit dan jangan dibagikan di grup.

| Variabel                   | Nilai production                                            |
| -------------------------- | ----------------------------------------------------------- |
| `APP_NAME`                 | `TandaRasa` (muncul di judul halaman dan pengirim email)    |
| `APP_ENV`                  | `production`                                                |
| `APP_DEBUG`                | `false` (wajib: `true` bisa membocorkan data dan konfigurasi) |
| `APP_URL`                  | `https://domain-tandarasa` (harus `https`)                  |
| `APP_KEY`                  | dibuat sekali dengan `php artisan key:generate`             |
| `APP_LOCALE`               | `id` (teks dan pesan error berbahasa Indonesia)             |
| `LOG_STACK` / `LOG_LEVEL`  | `daily` / `info`                                            |
| `DB_CONNECTION`            | `mysql` (atau `mariadb` bila server MariaDB)                |
| `DB_HOST`, `DB_PORT`       | dari panel, biasanya `localhost` dan `3306`                 |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | database dan user yang dibuat di panel     |
| `SESSION_DRIVER`           | `database`                                                  |
| `SESSION_SECURE_COOKIE`    | `true` (cookie sesi hanya dikirim lewat HTTPS)              |
| `QUEUE_CONNECTION`         | `database`                                                  |
| `QUEUE_WORK_VIA_SCHEDULER` | `true` (shared hosting tanpa supervisor)                    |
| `CACHE_STORE`              | `database`                                                  |
| `MAIL_MAILER`              | `smtp`                                                      |
| `MAIL_SCHEME`              | `smtps` untuk port 465, kosongkan untuk port 587            |
| `MAIL_HOST`, `MAIL_PORT`   | dari panel email hosting, misalnya `mail.domain` dan `465`  |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | akun email pengirim, misalnya `noreply@domain`        |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | sama dengan akun pengirim, dan `"${APP_NAME}"`   |
| `TRUSTED_PROXIES`          | kosongkan, kecuali memakai proxy seperti Cloudflare (bagian 5) |
| `BACKUP_KEEP_DAYS`         | `14` (berapa hari backup disimpan di server)                |
| `AI_PROVIDER`, `AI_MODEL`  | `gemini` dan kosong (otomatis `gemini-3.1-flash-lite`), lihat `docs/ai-contract.md` bagian 6 |
| `GEMINI_API_KEY`           | kunci dari Google AI Studio; hanya di `.env` server, jangan di-commit |

Biarkan variabel Redis, Memcached, dan AWS seperti bawaan; TandaRasa tidak memakainya.

## 3. Deploy pertama kali

Contoh di bawah memakai folder `~/tandarasa`. Ganti `php` dengan path PHP 8.3+ bila perlu (bagian 1).

### 3.1 Ambil kode

```bash
cd ~
git clone https://github.com/aryaigede/TandaRasa-App.git tandarasa
cd tandarasa
```

Bila `git` tidak tersedia di hosting, unggah isi repo (tanpa `vendor/`, `node_modules/`, dan `.env`)
lewat File Manager atau SFTP.

### 3.2 Pasang dependensi PHP

```bash
composer install --no-dev --optimize-autoloader
```

### 3.3 Siapkan `.env` dan database

Buat database dan user MySQL di panel hosting, beri user itu semua hak pada database tersebut, lalu:

```bash
cp .env.example .env
# isi .env sesuai bagian 2
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=SupportContactSeeder --force
```

Jangan jalankan `php artisan db:seed` tanpa `--class`: seeder utama membuat akun uji
`test@example.com` dan butuh dependensi pengembangan. `SupportContactSeeder` mengisi kontak Pusat Dukungan
dari halaman resmi (Helpdesk DITMAWA UNAIR dan layanan 119 Kemenkes) dan menghapus placeholder lama.
Bila kontak berubah, perbarui seeder beserta sumber dan tanggal ceknya, jangan dikarang.

### 3.4 Build aset (CSS dan JavaScript)

Bila server punya Node.js 22:

```bash
npm ci && npm run build
```

Bila tidak, jalankan `npm ci && npm run build` di laptop dari commit yang sama, lalu unggah folder
`public/build` ke `~/tandarasa/public/build` di server.

### 3.5 Arahkan domain ke folder `public/`

Hanya folder `public/` yang boleh bisa diakses dari web. File lain (`.env`, `storage/` berisi backup
dan log) tidak boleh terjangkau.

- **Subdomain atau addon domain (disarankan):** di panel, atur document root ke `tandarasa/public`.
- **Domain utama yang terkunci di `public_html`:** pindahkan dulu isi lama `public_html`, lalu ganti
  `public_html` dengan symlink ke folder `public`:

  ```bash
  mv ~/public_html ~/public_html.lama
  ln -s ~/tandarasa/public ~/public_html
  ```

Jangan menyalin seluruh proyek ke dalam `public_html`.

### 3.6 Optimasi dan izin folder

```bash
php artisan optimize
chmod -R u+rwX storage bootstrap/cache
```

`php artisan optimize` menyimpan cache config, rute, dan view. Setiap kali `.env` diubah, jalankan
`php artisan optimize` lagi supaya perubahan terbaca.

### 3.7 Pasang cron

Di menu Cron Jobs panel hosting, tambahkan satu cron **tiap menit** (`* * * * *`):

```bash
cd ~/tandarasa && php artisan schedule:run >> /dev/null 2>&1
```

Cron ini menjalankan semua jadwal di `routes/console.php`:

- `tandarasa:send-reminders` tiap menit (pengingat check-in, FR-22);
- `tandarasa:backup-database` tiap hari pukul 02.00 WIB (bagian 4);
- `queue:work database --stop-when-empty --max-time=50 --tries=3` tiap menit, hanya bila
  `QUEUE_WORK_VIA_SCHEDULER=true`. Worker ini berhenti sendiri saat antrean kosong atau setelah 50 detik,
  jadi aman untuk batas proses di shared hosting.

Cek jadwal yang terdaftar dengan `php artisan schedule:list`.

## 4. Backup database

- Jadwal: tiap hari pukul 02.00 WIB lewat `php artisan tandarasa:backup-database`.
- Isi: dump lengkap database dengan `mysqldump --single-transaction` (konsisten tanpa mengunci tabel).
  Sandi database diberikan lewat file sementara yang langsung dihapus, bukan lewat argumen perintah.
- Lokasi: `storage/app/private/backups/tandarasa-YYYY-MM-DD-HHMMSS.sql`, hanya bisa dibaca pemilik akun.
- Masa simpan: backup yang lebih lama dari `BACKUP_KEEP_DAYS` hari (bawaan 14) dihapus setelah backup baru
  berhasil. Bila backup baru gagal, backup lama tidak dihapus.
- Log: berhasil atau gagal tercatat di `storage/logs`, tanpa sandi dan tanpa isi database. Untuk melihat
  pesan error lengkap, jalankan perintahnya manual lewat SSH.

Backup memuat **isi jurnal pengguna**. Perlakukan seperti data pribadi (Aturan Wajib privasi jurnal):

- Backup di server yang sama tidak melindungi dari server rusak. Minimal seminggu sekali, unduh backup
  terbaru lewat SFTP ke penyimpanan pribadi yang tidak dibagikan, atau aktifkan juga fitur backup dari
  panel hosting.
- Jangan mengunggah backup ke grup chat, drive bersama, atau repo.

### Memulihkan dari backup

```bash
cd ~/tandarasa
php artisan down
mysql -h DB_HOST -u DB_USERNAME -p DB_DATABASE < storage/app/private/backups/tandarasa-YYYY-MM-DD-HHMMSS.sql
php artisan up
```

`mysql` akan meminta sandi database; ketik langsung, jangan ditulis di perintah. Uji pemulihan sekali
ke database kosong sebelum hari presentasi.

## 5. HTTPS

- Pasang sertifikat SSL untuk domain di panel hosting (AutoSSL/Let's Encrypt), lalu aktifkan opsi
  **Force HTTPS** di panel supaya akses `http://` dialihkan ke `https://`.
- Dengan `APP_ENV=production`, semua link yang dibuat aplikasi, termasuk tombol di email pengingat,
  otomatis memakai `https` (`AppServiceProvider`).
- `SESSION_SECURE_COOKIE=true` memastikan cookie login hanya dikirim lewat HTTPS.
- `TRUSTED_PROXIES` dibiarkan kosong bila pengunjung langsung terhubung ke hosting. Isi hanya bila ada
  proxy di depan aplikasi (misalnya Cloudflare), dengan daftar IP/CIDR proxy itu dipisah koma. Jangan
  diisi `*` bila server juga bisa diakses langsung tanpa proxy: pengunjung bisa memalsukan IP-nya dan
  menghindari pembatasan percobaan login.

## 6. Bila memakai VPS

Langkahnya sama, dengan perbedaan berikut:

- Atur `QUEUE_WORK_VIA_SCHEDULER=false` dan jalankan worker terus-menerus dengan supervisor:

  ```ini
  [program:tandarasa-worker]
  command=php /var/www/tandarasa/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
  user=www-data
  numprocs=1
  autostart=true
  autorestart=true
  stopwaitsecs=60
  stdout_logfile=/var/www/tandarasa/storage/logs/worker.log
  ```

- Cron `schedule:run` tetap dibutuhkan untuk pengingat dan backup.
- Arahkan root web server (Nginx/Apache) ke `public/` dan pasang sertifikat dengan certbot.

## 7. Memperbarui aplikasi

```bash
cd ~/tandarasa
php artisan down
git pull
composer install --no-dev --optimize-autoloader
# build aset (langkah 3.4) bila ada perubahan tampilan
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Di production, `migrate:fresh` dan perintah sejenis yang menghapus seluruh data sengaja diblokir.

## 8. Checklist setelah deploy

- [ ] `https://domain/up` menampilkan status berhasil, dan `http://domain` dialihkan ke `https://`.
- [ ] Halaman error tidak menampilkan detail teknis (bukti `APP_DEBUG=false`).
- [ ] Registrasi akun baru, check-in, dan riwayat berjalan.
- [ ] `php artisan schedule:list` menampilkan pengingat, backup, dan worker antrean.
- [ ] Pengingat: set jam pengingat akun uji ke 2 menit dari sekarang, belum check-in, lalu pastikan
      email masuk. `php artisan queue:failed` kosong.
- [ ] `php artisan tandarasa:backup-database` berhasil dan file muncul di `storage/app/private/backups`.
- [ ] `https://domain/.env` dan `https://domain/storage/logs/laravel.log` tidak bisa dibuka (404).
- [ ] Pemulihan backup sudah dicoba sekali ke database kosong.

## 9. Yang masih perlu diputuskan tim

- Domain dan akun hosting final, serta siapa yang memegang aksesnya.
- Akun email pengirim (`noreply@domain`).
- Jam layanan Helpdesk DITMAWA, dan apakah Help Center Airlangga Peduli (layanan konseling UNAIR) ikut
  ditambahkan ke Pusat Dukungan.
- Kunci API penyedia AI untuk server. Penyedia sudah disepakati (Gemini tingkat gratis,
  `docs/ai-contract.md` bagian 6); isi `GEMINI_API_KEY` di `.env` server. Job analisis dijalankan worker
  antrean di atas, dan retry-nya ikut scheduler.
