<?php

/*
|--------------------------------------------------------------------------
| Pengaturan hosting TandaRasa
|--------------------------------------------------------------------------
|
| Dipakai saat aplikasi berjalan di hosting publik (NFR09). Langkah lengkapnya ada di
| docs/deployment.md.
|
*/

return [

    /*
     * Shared hosting biasanya tidak punya supervisor untuk menjalankan `queue:work` terus-menerus.
     * Bila true, scheduler (cron tiap menit) menjalankan worker antrean yang berhenti sendiri saat
     * antrean kosong. Biarkan false bila worker sudah dijalankan supervisor/systemd, atau di lokal
     * yang memakai `composer run dev`.
     */
    'queue_via_scheduler' => (bool) env('QUEUE_WORK_VIA_SCHEDULER', false),

    /*
     * Backup database harian lewat `php artisan tandarasa:backup-database`. Backup memuat isi jurnal,
     * jadi disimpan di storage privat (tidak bisa diakses lewat web) dan jangan dibagikan.
     */
    'backup' => [
        'path' => storage_path('app/private/backups'),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
    ],

];
