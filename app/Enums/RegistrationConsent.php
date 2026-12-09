<?php

namespace App\Enums;

/**
 * Tiga pernyataan yang wajib disetujui saat registrasi (FR-03, docs/api-mapping.md bagian 3.8).
 * Nilai case adalah nama field checkbox di form registrasi.
 *
 * Bila teks pernyataan berubah, naikkan VERSION supaya persetujuan lama tetap tercatat untuk
 * teks yang benar-benar disetujui pengguna saat itu.
 */
enum RegistrationConsent: string
{
    public const string VERSION = 'v1';

    case Data = 'consent_data';
    case AiProcessing = 'consent_ai_processing';
    case NotDiagnosis = 'consent_not_diagnosis';

    /**
     * Teks pernyataan di samping checkbox.
     */
    public function label(): string
    {
        return match ($this) {
            self::Data => 'Saya setuju data mood dan jurnal saya dipakai untuk fitur TandaRasa.',
            self::AiProcessing => 'Saya setuju isi jurnal saya diproses penyedia layanan AI pihak ketiga untuk analisis.',
            self::NotDiagnosis => 'Saya paham hasil analisis TandaRasa adalah indikasi awal, bukan diagnosis.',
        };
    }
}
