<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Simpan preferensi pengingat check-in pengguna (FR-05, FR-22, docs/api-mapping.md bagian 3.10).
 * Jam dibaca dalam zona Asia/Jakarta dan disimpan sebagai "HH:MM:00".
 */
class UpdateReminderSettings
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, bool $enabled, ?string $time): void
    {
        Validator::make(
            ['reminder_time' => $time],
            ['reminder_time' => [Rule::requiredIf($enabled), 'nullable', 'date_format:H:i']],
            [
                'reminder_time.required' => 'Pilih jam pengingat dulu, ya.',
                'reminder_time.date_format' => 'Format jam pengingat harus JJ:MM, misalnya 20:00.',
            ],
        )->validate();

        $user->forceFill([
            'reminder_enabled' => $enabled,
            // Detik selalu :00 supaya sama di semua basis data dan cocok dengan perintah pengingat.
            'reminder_time' => blank($time) ? null : $time.':00',
        ])->save();
    }
}
