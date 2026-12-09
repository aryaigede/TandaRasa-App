<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\RegistrationConsent;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    private const string CONSENT_MESSAGE = 'Kamu perlu menyetujui pernyataan ini untuk melanjutkan.';

    /**
     * Validate and create a newly registered user.
     *
     * Registrasi ditolak di server bila salah satu persetujuan FR-03 tidak dicentang, bukan hanya
     * lewat tombol yang dinonaktifkan di form.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            ...$this->consentRules(),
        ], $this->consentMessages())->validate();

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        // Versi dan waktu ditentukan server, tidak pernah diambil dari input (FR-03).
        $user->forceFill([
            'consent_version' => RegistrationConsent::VERSION,
            'consented_at' => now(),
        ])->save();

        return $user;
    }

    /**
     * @return array<string, list<string>>
     */
    private function consentRules(): array
    {
        $rules = [];

        foreach (RegistrationConsent::cases() as $consent) {
            $rules[$consent->value] = ['required', 'accepted'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function consentMessages(): array
    {
        $messages = [];

        foreach (RegistrationConsent::cases() as $consent) {
            $messages[$consent->value.'.required'] = self::CONSENT_MESSAGE;
            $messages[$consent->value.'.accepted'] = self::CONSENT_MESSAGE;
        }

        return $messages;
    }
}
