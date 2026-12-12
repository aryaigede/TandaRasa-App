<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Ubah nama dan email (PB11, FR-05), dibuka dari halaman Profil. Hapus akun ada di halaman Profil.
 */
new #[Title('Nama dan email')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id), [
            'email.unique' => 'Email ini sudah dipakai akun lain. Pakai email lain, ya.',
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: 'Nama dan email tersimpan.');
    }
}; ?>

<x-pages::settings.layout
    title="Nama dan email"
    description="Nama panggilan dipakai untuk menyapamu. Email dipakai untuk masuk dan menerima pengingat check-in."
>
    <form wire:submit="updateProfileInformation" class="flex flex-col gap-4.5">
        <x-auth-input wire:model="name" label="Nama panggilan" type="text" required autocomplete="nickname" />

        <x-auth-input wire:model="email" label="Email" type="email" required autocomplete="email" />

        <x-action-button type="submit" class="mt-2" data-test="update-profile-button">Simpan</x-action-button>
    </form>
</x-pages::settings.layout>
