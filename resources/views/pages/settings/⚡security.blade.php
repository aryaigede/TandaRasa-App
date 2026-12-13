<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Title;
use Livewire\Component;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/*
 * Kata sandi & keamanan (PB11, FR-05): ubah kata sandi, verifikasi dua langkah, dan passkey.
 * Dibuka dari halaman Profil ("Ubah kata sandi").
 */
new #[Title('Kata sandi & keamanan')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: 'Kata sandi baru tersimpan.');
    }

    /**
     * Load the user's passkeys.
     */
    public function loadPasskeys(): void
    {
        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Show the delete confirmation modal.
     */
    public function confirmDelete(int $passkeyId): void
    {
        $this->resetErrorBag();

        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    /**
     * Delete the passkey.
     */
    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        $this->resetErrorBag();

        if (! $this->deletingPasskeyId) {
            return;
        }

        $passkey = auth()->user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(auth()->user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->resetErrorBag();

        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->resetErrorBag();

        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; ?>

<x-pages::settings.layout title="Kata sandi & keamanan">
    <section aria-labelledby="password-title" class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <h2 id="password-title" class="font-display text-lg font-semibold text-ink">Ubah kata sandi</h2>
            <p class="text-sm leading-5 text-ink-muted">Pakai kata sandi yang panjang dan tidak kamu pakai di tempat lain.</p>
        </div>

        <form method="POST" wire:submit="updatePassword" class="flex flex-col gap-4.5">
            <x-auth-input
                wire:model="current_password"
                label="Kata sandi saat ini"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <x-auth-input
                wire:model="password"
                label="Kata sandi baru"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                aria-describedby="password-requirements"
                viewable
            />

            <x-password-requirements />
            <x-auth-input
                wire:model="password_confirmation"
                label="Ulangi kata sandi baru"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                aria-describedby="password-requirements"
                viewable
            />

            <x-action-button type="submit" class="mt-2" data-test="update-password-button">Simpan kata sandi</x-action-button>
        </form>
    </section>

    @if ($canManageTwoFactor)
        <section aria-labelledby="two-factor-title" class="flex flex-col gap-4" wire:cloak>
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="two-factor-title" class="font-display text-lg font-semibold text-ink">Verifikasi dua langkah</h2>

                    @if ($twoFactorEnabled)
                        <span class="inline-flex items-center gap-1 rounded-full bg-tier-hijau-soft px-2.5 py-0.5 text-xs font-bold text-tier-hijau">
                            <flux:icon.check-circle variant="micro" class="size-4" aria-hidden="true" />
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-ink-muted">
                            <flux:icon.minus-circle variant="micro" class="size-4" aria-hidden="true" />
                            Belum aktif
                        </span>
                    @endif
                </div>

                <p class="text-sm leading-5 text-ink-muted">
                    @if ($twoFactorEnabled)
                        Setiap kali masuk, kamu juga diminta kode 6 angka dari aplikasi autentikator di HP-mu.
                    @else
                        Pengaman tambahan: selain kata sandi, kamu juga diminta kode 6 angka dari aplikasi autentikator di HP-mu saat masuk.
                    @endif
                </p>
            </div>

            @if ($twoFactorEnabled)
                <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />

                <flux:button
                    variant="outline"
                    wire:click="disable"
                    class="h-14! w-full rounded-button! border-[1.5px]! border-line! bg-white! font-display text-lg! font-semibold! text-tier-merah! shadow-none!"
                >
                    Matikan verifikasi dua langkah
                </flux:button>
            @else
                <flux:modal.trigger name="two-factor-setup-modal">
                    <x-action-button variant="secondary" wire:click="$dispatch('start-two-factor-setup')">
                        Aktifkan verifikasi dua langkah
                    </x-action-button>
                </flux:modal.trigger>

                {{-- Modal tidak ikut dihitung sebagai jarak antarbaris. --}}
                <div class="absolute">
                    <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                </div>
            @endif
        </section>
    @endif

    @if ($canManagePasskeys)
        <section aria-labelledby="passkey-title" class="flex flex-col gap-4" wire:cloak>
            <div class="flex flex-col gap-1">
                <h2 id="passkey-title" class="font-display text-lg font-semibold text-ink">Passkey</h2>
                <p class="text-sm leading-5 text-ink-muted">Masuk tanpa mengetik kata sandi, cukup pakai sidik jari, wajah, atau PIN perangkatmu.</p>
            </div>

            @if ($passkeys === [])
                <div class="flex flex-col items-center gap-2 rounded-card bg-white px-5 py-6 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                        <flux:icon.key class="size-6" aria-hidden="true" />
                    </span>
                    <p class="font-bold text-ink">Belum ada passkey</p>
                    <p class="text-sm leading-5 text-ink-muted">Tambahkan passkey supaya kamu bisa masuk lebih cepat di perangkat ini.</p>
                </div>
            @else
                <ul aria-label="Daftar passkey" class="flex flex-col divide-y divide-cream-soft rounded-card bg-white">
                    @foreach ($passkeys as $passkey)
                        <li wire:key="passkey-{{ $passkey['id'] }}" class="flex items-center gap-3.5 py-3 ps-4.5 pe-2">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                                <flux:icon.key class="size-5" aria-hidden="true" />
                            </span>

                            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="min-w-0 font-bold break-words text-ink">{{ $passkey['name'] }}</p>
                                    @if ($passkey['authenticator'])
                                        <span class="rounded-full bg-cream px-2 py-0.5 text-xs font-semibold text-ink">{{ $passkey['authenticator'] }}</span>
                                    @endif
                                </div>
                                <p class="text-xs leading-4.5 text-ink-muted">
                                    Ditambahkan {{ $passkey['created_at_diff'] }}
                                    @if ($passkey['last_used_at_diff'])
                                        · terakhir dipakai {{ $passkey['last_used_at_diff'] }}
                                    @endif
                                </p>
                            </div>

                            <button
                                type="button"
                                wire:click="confirmDelete({{ $passkey['id'] }})"
                                class="flex size-11 shrink-0 items-center justify-center rounded-full text-tier-merah transition hover:bg-tier-merah-soft"
                                aria-label="Hapus passkey {{ $passkey['name'] }}"
                            >
                                <flux:icon.trash class="size-5" aria-hidden="true" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-passkey-registration />
        </section>
    @endif

    <div class="absolute">
        <flux:modal
            name="delete-passkey-modal"
            :closable="false"
            class="w-full max-w-md"
            @close="closeDeleteModal"
            wire:model="showDeleteModal"
        >
            <div class="flex flex-col gap-5">
                <div class="flex flex-col gap-2 text-center">
                    <flux:heading size="lg" class="font-display text-2xl! leading-8! text-ink!">Hapus passkey ini?</flux:heading>
                    <p class="text-sm leading-5 text-ink-muted">
                        Passkey "{{ $deletingPasskeyName }}" tidak bisa dipakai untuk masuk lagi. Kamu tetap bisa masuk dengan email dan kata sandi.
                    </p>
                </div>

                <div class="flex flex-col gap-3">
                    <flux:button variant="danger" wire:click="deletePasskey" class="h-12! w-full bg-tier-merah! hover:bg-tier-merah/90!">
                        Ya, hapus passkey
                    </flux:button>
                    <flux:button wire:click="closeDeleteModal" class="h-12! w-full">Batal</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</x-pages::settings.layout>
