<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Component;

/*
 * Kode pemulihan verifikasi dua langkah (PB11). Kode hanya dimuat saat diminta.
 */
new class extends Component {
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Load the recovery codes so the user can view them.
     */
    public function viewRecoveryCodes(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', 'Kode pemulihan belum bisa dimuat. Coba lagi, ya.');

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<section
    aria-labelledby="recovery-codes-title"
    class="flex flex-col gap-4 rounded-card bg-white p-5"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <flux:icon.lock-closed class="size-5 text-ink" aria-hidden="true" />
            <h3 id="recovery-codes-title" class="text-base font-bold text-ink">Kode pemulihan</h3>
        </div>
        <p class="text-sm leading-5 text-ink-muted">
            Kalau HP-mu hilang, kamu tetap bisa masuk pakai salah satu kode ini. Simpan di tempat aman, misalnya pengelola kata sandi.
        </p>
    </div>

    <div class="flex flex-col gap-3">
        <x-action-button
            variant="secondary"
            x-show="! showRecoveryCodes"
            wire:click="viewRecoveryCodes"
            x-on:click="showRecoveryCodes = true"
            aria-expanded="false"
            aria-controls="recovery-codes-section"
        >
            Lihat kode pemulihan
        </x-action-button>

        <x-action-button
            variant="secondary"
            x-show="showRecoveryCodes"
            x-on:click="showRecoveryCodes = false"
            aria-expanded="true"
            aria-controls="recovery-codes-section"
        >
            Sembunyikan kode
        </x-action-button>
    </div>

    <div
        x-show="showRecoveryCodes"
        x-transition
        id="recovery-codes-section"
        class="flex flex-col gap-3"
        x-bind:aria-hidden="! showRecoveryCodes"
    >
        @error('recoveryCodes')
            <p role="alert" class="rounded-item bg-tier-merah-soft p-3 text-sm font-semibold text-tier-merah">{{ $message }}</p>
        @enderror

        @if (filled($recoveryCodes))
            <ul
                aria-label="Kode pemulihan"
                class="grid grid-cols-1 gap-1.5 rounded-item bg-cream-soft p-4 font-mono text-sm font-semibold text-ink sm:grid-cols-2"
            >
                @foreach ($recoveryCodes as $code)
                    <li wire:key="recovery-code-{{ $loop->index }}" class="select-text" wire:loading.class="animate-pulse opacity-50">{{ $code }}</li>
                @endforeach
            </ul>

            <p class="text-xs leading-4.5 text-ink-muted">
                Setiap kode hanya bisa dipakai sekali. Kalau butuh kode lagi, buat kode baru; kode lama tidak berlaku lagi.
            </p>

            <x-action-button variant="secondary" wire:click="regenerateRecoveryCodes">Buat kode baru</x-action-button>
        @endif
    </div>
</section>
