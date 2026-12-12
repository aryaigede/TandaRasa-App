<?php

namespace Database\Seeders;

use App\Enums\SupportContactType;
use App\Models\SupportContact;
use Illuminate\Database\Seeder;

/**
 * Kontak Pusat Dukungan dari halaman resmi, dicek 13 Desember 2026. Jangan menambah nomor, jam
 * layanan, atau tautan tanpa sumber resmi; isi kolom yang tidak tercantum di sumber dengan null.
 */
class SupportContactSeeder extends Seeder
{
    public function run(): void
    {
        // Placeholder dari versi awal seeder diganti dengan data resmi di bawah.
        SupportContact::where('name', 'like', '[Placeholder]%')->delete();

        $contacts = [
            [
                // https://kemahasiswaan.unair.ac.id/help-center-airlangga-peduli/ : tautan "Helpdesk
                // Direktorat Kemahasiswaan" di menu Hubungi Kami dan footer situs.
                'type' => SupportContactType::CampusCounseling,
                'name' => 'Helpdesk Direktorat Kemahasiswaan (DITMAWA) Universitas Airlangga',
                'phone' => '+62 895-1642-6433',
                'hours' => null,
                'url' => 'https://wa.me/6289516426433',
                'source' => 'kemahasiswaan.unair.ac.id, menu Hubungi Kami',
            ],
            [
                // https://www.kemkes.go.id/id/kejadian-gawat-darurat-medik-laporkan-ke-119
                'type' => SupportContactType::Emergency,
                'name' => 'Layanan Gawat Darurat Medis 119 (Kemenkes)',
                'phone' => '119',
                'hours' => '24 jam',
                'url' => null,
                'source' => 'kemkes.go.id, Kejadian Gawat Darurat Medik Laporkan ke 119',
            ],
        ];

        foreach ($contacts as $contact) {
            SupportContact::updateOrCreate(
                ['type' => $contact['type'], 'name' => $contact['name']],
                [
                    'phone' => $contact['phone'],
                    'hours' => $contact['hours'],
                    'url' => $contact['url'],
                    'source' => $contact['source'],
                    'verified_at' => '2026-12-13',
                    'sort_order' => 0,
                ],
            );
        }
    }
}
