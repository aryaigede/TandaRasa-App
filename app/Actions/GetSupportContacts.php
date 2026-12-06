<?php

namespace App\Actions;

use App\Models\SupportContact;
use Illuminate\Database\Eloquent\Collection;

/**
 * Kontak Pusat Dukungan untuk halaman Pusat Dukungan dan kartu dukungan di halaman hasil
 * (FR-18, FR-19, FR-24). Konseling kampus lebih dulu, lalu menurut urutan tampil.
 *
 * Kontak dengan `verified_at` kosong belum terverifikasi: frontend menampilkan label
 * "Data belum diverifikasi" dan tidak menjadikan nomornya tautan telepon.
 */
class GetSupportContacts
{
    /**
     * @return Collection<int, SupportContact>
     */
    public function handle(): Collection
    {
        return SupportContact::query()->ordered()->get();
    }
}
