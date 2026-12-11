<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/*
 * Konfirmasi hapus akun (FR-05, PB14, Figma X3). Dipakai halaman Profil dan halaman pengaturan.
 * Kata sandi tetap diminta supaya akun tidak terhapus oleh orang lain yang memegang perangkat.
 */
new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate(
            ['password' => $this->currentPasswordRules()],
            [
                'password.required' => 'Isi kata sandimu dulu, ya.',
                'password.current_password' => 'Kata sandinya belum cocok. Coba lagi, ya.',
            ],
        );

        tap(Auth::user(), $logout(...))->delete();

        $this->redirectRoute('account-deleted', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" :closable="false" focusable class="w-full max-w-md">
    <form method="POST" wire:submit="deleteUser" class="flex flex-col gap-5">
        <div class="flex flex-col items-center gap-3 pt-2 text-center">
            <x-mood-mascot :score="3" class="h-16 w-17.5" />
            <flux:heading size="lg" class="font-display text-2xl! leading-8! text-ink!">Yakin mau hapus akun dan semua datamu?</flux:heading>
            <p class="text-sm leading-5 text-ink-muted">Ini nggak bisa dibatalkan. Yang akan dihapus:</p>
        </div>

        <ul class="flex flex-col gap-2.5 rounded-button bg-cream-soft p-4">
            @foreach (['Semua mood check-in', 'Semua jurnal', 'Semua hasil analisis dan riwayat tier', 'Akun dan data persetujuan'] as $item)
                <li class="flex items-center gap-2.5 text-sm font-semibold text-ink">
                    <flux:icon.trash variant="micro" class="size-4 shrink-0 text-tier-merah" aria-hidden="true" />
                    {{ $item }}
                </li>
            @endforeach
        </ul>

        <flux:input
            wire:model="password"
            label="Kata sandi"
            description="Masukkan kata sandimu untuk memastikan ini benar-benar kamu."
            type="password"
            autocomplete="current-password"
            input:class="h-11!"
            viewable
        />

        <div class="flex flex-col gap-3">
            <flux:button variant="danger" type="submit" class="h-12! w-full bg-tier-merah! hover:bg-tier-merah/90!" data-test="confirm-delete-user-button">
                Ya, hapus permanen
            </flux:button>

            <flux:modal.close>
                <flux:button class="h-12! w-full">Batal</flux:button>
            </flux:modal.close>
        </div>
    </form>
</flux:modal>
