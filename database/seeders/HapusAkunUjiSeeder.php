<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Menghapus semua akun uji (@uji.test) beserta entri dan hasil analisisnya (cascade).
 * Jalankan setelah user testing selesai: php artisan db:seed --class=HapusAkunUjiSeeder --force
 */
class HapusAkunUjiSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->where('email', 'like', '%@uji.test')->get();
        $users->each->delete();

        $this->command?->info('Akun uji terhapus: '.$users->count());
    }
}
