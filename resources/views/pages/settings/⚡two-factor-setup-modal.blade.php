<?php

use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/*
 * Penyiapan verifikasi dua langkah (PB11): kode QR atau kunci manual, lalu kode 6 angka.
 */
new class extends Component {
    #[Locked]
    public bool $requiresConfirmation;

    #[Locked]
    public string $qrCodeSvg = '';

    #[Locked]
    public string $manualSetupKey = '';

    public bool $showVerificationStep = false;

    public bool $setupComplete = false;

    #[Validate('required|string|size:6', onUpdate: false)]
    public string $code = '';

    /**
     * Mount the component.
     */
    public function mount(bool $requiresConfirmation): void
    {
        $this->requiresConfirmation = $requiresConfirmation;
    }

    #[On('start-two-factor-setup')]
    public function startTwoFactorSetup(): void
    {
        if (auth()->user()->hasEnabledTwoFactorAuthentication()) {
            $this->dispatch('two-factor-enabled');

            return;
        }

        $enableTwoFactorAuthentication = app(EnableTwoFactorAuthentication::class);
        $enableTwoFactorAuthentication(auth()->user());

        $this->loadSetupData();
    }

    /**
     * Load the two-factor authentication setup data for the user.
     */
    private function loadSetupData(): void
    {
        $user = auth()->user()?->fresh();

        try {
            if (! $user || ! $user->two_factor_secret) {
                throw new Exception('Two-factor setup secret is not available.');
            }

            $this->qrCodeSvg = $user->twoFactorQrCodeSvg();
            $this->manualSetupKey = decrypt($user->two_factor_secret);
        } catch (Exception) {
            $this->addError('setupData', 'Kode QR belum bisa dimuat. Tutup lalu coba lagi, ya.');

            $this->reset('qrCodeSvg', 'manualSetupKey');
        }
    }

    /**
     * Show the two-factor verification step if necessary.
     */
    public function showVerificationIfNecessary(): void
    {
        if ($this->requiresConfirmation) {
            $this->showVerificationStep = true;

            $this->resetErrorBag();

            return;
        }

        $this->closeModal();
        $this->dispatch('two-factor-enabled');
    }

    /**
     * Confirm two-factor authentication for the user.
     */
    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
    {
        $this->validate();

        $confirmTwoFactorAuthentication(auth()->user(), $this->code);

        $this->setupComplete = true;

        $this->closeModal();

        $this->dispatch('two-factor-enabled');
    }

    /**
     * Reset two-factor verification state.
     */
    public function resetVerification(): void
    {
        $this->reset('code', 'showVerificationStep');

        $this->resetErrorBag();
    }

    /**
     * Close the two-factor authentication modal.
     */
    public function closeModal(): void
    {
        $this->reset(
            'code',
            'manualSetupKey',
            'qrCodeSvg',
            'showVerificationStep',
            'setupComplete',
        );

        $this->resetErrorBag();
    }

    /**
     * Get the current modal configuration state.
     */
    #[Computed]
    public function modalConfig(): array
    {
        if ($this->setupComplete) {
            return [
                'title' => 'Verifikasi dua langkah aktif',
                'description' => 'Mulai sekarang, saat masuk kamu juga diminta kode dari aplikasi autentikatormu.',
                'buttonText' => 'Tutup',
            ];
        }

        if ($this->showVerificationStep) {
            return [
                'title' => 'Masukkan kode verifikasi',
                'description' => 'Ketik 6 angka yang muncul di aplikasi autentikatormu.',
                'buttonText' => 'Lanjut',
            ];
        }

        return [
            'title' => 'Aktifkan verifikasi dua langkah',
            'description' => 'Pindai kode QR ini dengan aplikasi autentikator di HP-mu, atau ketik kuncinya secara manual.',
            'buttonText' => 'Lanjut',
        ];
    }
}; ?>

<flux:modal
    name="two-factor-setup-modal"
    :closable="false"
    class="w-full max-w-md"
    @close="closeModal"
>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col items-center gap-3 pt-2 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                <flux:icon.qr-code class="size-7" aria-hidden="true" />
            </span>
            <flux:heading size="lg" class="font-display text-2xl! leading-8! text-ink!">{{ $this->modalConfig['title'] }}</flux:heading>
            <p class="text-sm leading-5 text-ink-muted">{{ $this->modalConfig['description'] }}</p>
        </div>

        @if ($showVerificationStep)
            <div class="flex flex-col items-center" x-data x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                <flux:otp name="code" wire:model="code" length="6" label="Kode verifikasi" label:sr-only class="mx-auto" />
            </div>

            <div class="flex flex-col gap-3">
                <x-action-button wire:click="confirmTwoFactor" x-bind:disabled="$wire.code.length < 6">Konfirmasi</x-action-button>
                <x-action-button variant="secondary" wire:click="resetVerification">Kembali</x-action-button>
            </div>
        @else
            @error('setupData')
                <p role="alert" class="rounded-item bg-tier-merah-soft p-3 text-center text-sm font-semibold text-tier-merah">{{ $message }}</p>
            @enderror

            <div class="mx-auto flex size-56 items-center justify-center overflow-hidden rounded-item border-[1.5px] border-line bg-white p-3">
                @empty($qrCodeSvg)
                    <flux:icon.loading class="text-ink-muted" aria-label="Memuat kode QR" />
                @else
                    <div class="[&_svg]:h-auto [&_svg]:max-w-full" role="img" aria-label="Kode QR untuk aplikasi autentikator">
                        {!! $qrCodeSvg !!}
                    </div>
                @endempty
            </div>

            <div class="flex flex-col gap-3">
                <div class="flex items-center gap-3 text-xs font-semibold text-ink-muted">
                    <span class="h-px flex-1 bg-line"></span>
                    atau ketik kuncinya manual
                    <span class="h-px flex-1 bg-line"></span>
                </div>

                <div
                    class="flex h-13.5 items-stretch overflow-hidden rounded-2xl border-[1.5px] border-line bg-white"
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1500);
                            } catch (e) {
                                console.warn('Could not copy to clipboard');
                            }
                        }
                    }"
                >
                    @empty($manualSetupKey)
                        <div class="flex w-full items-center justify-center bg-cream-soft">
                            <flux:icon.loading variant="mini" class="text-ink-muted" aria-label="Memuat kunci" />
                        </div>
                    @else
                        <input
                            type="text"
                            readonly
                            value="{{ $manualSetupKey }}"
                            aria-label="Kunci manual"
                            class="w-full min-w-0 bg-transparent ps-4 font-mono text-sm font-semibold tracking-wide text-ink outline-none"
                        />

                        <button
                            type="button"
                            x-on:click="copy()"
                            class="flex w-12 shrink-0 cursor-pointer items-center justify-center border-s-[1.5px] border-line text-ink transition hover:bg-cream-soft"
                            aria-label="Salin kunci"
                        >
                            <flux:icon.document-duplicate x-show="! copied" variant="outline" class="size-5" aria-hidden="true" />
                            <flux:icon.check x-show="copied" x-cloak class="size-5 text-tier-hijau" aria-hidden="true" />
                        </button>

                        <span class="sr-only" aria-live="polite" x-text="copied ? 'Kunci tersalin' : ''"></span>
                    @endempty
                </div>
            </div>

            <div class="flex flex-col gap-3">
                <x-action-button wire:click="showVerificationIfNecessary" :disabled="$errors->has('setupData')">
                    {{ $this->modalConfig['buttonText'] }}
                </x-action-button>

                <flux:modal.close>
                    <x-action-button variant="secondary">Batal</x-action-button>
                </flux:modal.close>
            </div>
        @endif
    </div>
</flux:modal>
