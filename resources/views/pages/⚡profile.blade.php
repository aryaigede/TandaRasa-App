<?php

use App\Actions\UpdateReminderSettings;
use App\Enums\RegistrationConsent;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Profil & pengaturan (PB11, PB14, FR-03, FR-05, FR-22). Pengingat check-in disimpan lewat
 * UpdateReminderSettings begitu diubah; hapus akun memakai modal pengaturan yang sudah ada.
 */
new #[Title('Profil')] class extends Component {
    /** Jam yang dipakai saat pengingat dinyalakan tetapi jamnya belum pernah diisi (contoh di Figma). */
    private const string DEFAULT_REMINDER_TIME = '20:00';

    public bool $reminderEnabled = false;

    /** Jam pengingat "HH:MM", kosong bila belum pernah diisi. */
    public string $reminderTime = '';

    /** Menampilkan "Tersimpan" setelah pengaturan pengingat berhasil disimpan. */
    public bool $reminderSaved = false;

    public function mount(): void
    {
        $user = Auth::user();

        $this->reminderEnabled = (bool) $user->reminder_enabled;
        $this->reminderTime = $user->reminder_time === null ? '' : substr($user->reminder_time, 0, 5);
    }

    public function updatedReminderEnabled(): void
    {
        if ($this->reminderEnabled && $this->reminderTime === '') {
            $this->reminderTime = self::DEFAULT_REMINDER_TIME;
        }

        $this->saveReminder();
    }

    public function updatedReminderTime(): void
    {
        $this->saveReminder();
    }

    /**
     * Ringkasan pengingat yang sudah tersimpan, misalnya "Setiap hari, 20.00".
     */
    #[Computed]
    public function reminderSummary(): string
    {
        $user = Auth::user();

        if (! $user->reminder_enabled || $user->reminder_time === null) {
            return 'Mati';
        }

        return 'Setiap hari, '.str_replace(':', '.', substr($user->reminder_time, 0, 5));
    }

    /**
     * Versi dan tanggal persetujuan registrasi (FR-03), null untuk akun tanpa catatan persetujuan.
     */
    #[Computed]
    public function consentSummary(): ?string
    {
        $user = Auth::user();

        if ($user->consent_version === null || $user->consented_at === null) {
            return null;
        }

        return 'Versi '.$user->consent_version.' · disetujui '.$user->consented_at->locale('id')->translatedFormat('j M Y');
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function consentStatements(): array
    {
        return array_map(fn (RegistrationConsent $consent): string => $consent->label(), RegistrationConsent::cases());
    }

    private function saveReminder(): void
    {
        $this->reminderSaved = false;

        app(UpdateReminderSettings::class)->handle(
            Auth::user(),
            $this->reminderEnabled,
            $this->reminderTime === '' ? null : $this->reminderTime,
        );

        $this->reminderSaved = true;
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-4">
    @php($user = auth()->user())

    <h1 class="font-display text-3xl font-semibold text-ink">Profil</h1>

    <a href="{{ route('profile.edit') }}" wire:navigate class="flex items-center gap-4 rounded-card bg-white p-4.5 transition hover:bg-white/70">
        <span aria-hidden="true" class="flex size-14 shrink-0 items-center justify-center rounded-full bg-hero font-display text-xl font-semibold text-ink">
            {{ $user->initials() }}
        </span>
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="truncate font-display text-xl font-semibold text-ink">{{ $user->name }}</span>
            <span class="truncate text-sm text-ink-muted">{{ $user->email }}</span>
            <span class="sr-only">Ubah nama dan email</span>
        </span>
        <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-ink-muted" aria-hidden="true" />
    </a>

    <div class="flex flex-col divide-y divide-cream-soft rounded-card bg-white">
        <section aria-labelledby="reminder-title" class="flex flex-col gap-3 p-4.5">
            <div class="flex items-center gap-3.5">
                <flux:icon.clock class="size-5.5 shrink-0 text-ink" aria-hidden="true" />
                <div class="flex min-w-0 flex-1 flex-col">
                    <h2 id="reminder-title" class="font-sans text-base font-bold text-ink">Pengingat check-in</h2>
                    <p class="text-xs leading-4.5 text-ink-muted">{{ $this->reminderSummary }}</p>
                </div>
                {{-- Area ketuk diperluas 12 px ke tiap sisi (56 × 44 px) tanpa mengubah ukuran sakelarnya. --}}
                <flux:switch wire:model.live="reminderEnabled" aria-labelledby="reminder-title" class="relative after:absolute after:-inset-3" data-test="reminder-switch" />
            </div>

            @if ($reminderEnabled)
                <div class="flex flex-col gap-1.5 ps-9">
                    <flux:input type="time" wire:model.live.change="reminderTime" label="Jam pengingat" class="max-w-40" input:class="h-11!" />
                    <flux:error name="reminder_time" />
                </div>
            @endif

            <div class="flex flex-col gap-1 ps-9">
                <p class="text-xs leading-4.5 text-ink-muted">Dikirim lewat email, dan tidak dikirim kalau kamu sudah check-in hari itu.</p>
                <p aria-live="polite" class="text-xs font-bold text-tier-hijau">
                    @if ($reminderSaved)
                        Tersimpan
                    @endif
                </p>
            </div>
        </section>

        <a href="{{ route('security.edit') }}" wire:navigate class="flex min-h-15 items-center gap-3.5 px-4.5 py-3.5 transition hover:bg-cream/60">
            <flux:icon.lock-closed class="size-5.5 shrink-0 text-ink" aria-hidden="true" />
            <span class="flex-1 text-base font-bold text-ink">Ubah kata sandi</span>
            <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-ink-muted" aria-hidden="true" />
        </a>

        <flux:modal.trigger name="consent-details">
            <button type="button" class="flex min-h-15 w-full items-center gap-3.5 px-4.5 py-3.5 text-start transition hover:bg-cream/60">
                <flux:icon.information-circle class="size-5.5 shrink-0 text-ink" aria-hidden="true" />
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-base font-bold text-ink">Persetujuan data</span>
                    <span class="text-xs leading-4.5 text-ink-muted">{{ $this->consentSummary ?? 'Belum ada catatan persetujuan' }}</span>
                </span>
                <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-ink-muted" aria-hidden="true" />
            </button>
        </flux:modal.trigger>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex min-h-15 w-full items-center gap-3.5 px-4.5 py-3.5 text-start transition hover:bg-cream/60" data-test="profile-logout-button">
                <flux:icon.arrow-left-start-on-rectangle class="size-5.5 shrink-0 text-ink" aria-hidden="true" />
                <span class="flex-1 text-base font-bold text-ink">Keluar</span>
                <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-ink-muted" aria-hidden="true" />
            </button>
        </form>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <button type="button" class="flex w-full items-center gap-3.5 rounded-card bg-tier-merah-soft p-4.5 text-start transition hover:bg-tier-merah-soft/70" data-test="delete-user-button">
            <flux:icon.trash class="size-5.5 shrink-0 text-tier-merah" aria-hidden="true" />
            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                <span class="text-base font-bold text-tier-merah">Hapus akun &amp; semua data</span>
                <span class="text-xs leading-4.5 text-ink">Mood, jurnal, dan hasil analisis dihapus permanen.</span>
            </span>
            <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-tier-merah" aria-hidden="true" />
        </button>
    </flux:modal.trigger>

    <livewire:pages::settings.delete-user-modal />

    <flux:modal name="consent-details" :closable="false" class="w-full max-w-md">
        <div class="flex flex-col gap-4">
            <flux:heading size="lg" class="font-display text-xl! text-ink!">Persetujuan data</flux:heading>
            <p class="text-sm leading-5 text-ink-muted">{{ $this->consentSummary ?? 'Belum ada catatan persetujuan untuk akun ini.' }}</p>

            <div class="flex flex-col gap-2.5 rounded-button bg-cream-soft p-4">
                <h3 class="font-sans text-xs font-bold text-ink-muted">Isi persetujuan saat mendaftar</h3>
                <ul class="flex flex-col gap-2.5">
                    @foreach ($this->consentStatements as $statement)
                        <li class="flex items-start gap-2.5 text-sm leading-5 text-ink">
                            <flux:icon.check-circle variant="mini" class="mt-0.5 size-4 shrink-0 text-brand-700" aria-hidden="true" />
                            <span>{{ $statement }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-xs leading-4.5 text-ink-muted">Kalau kamu tidak lagi setuju, kamu bisa menghapus akun beserta semua datanya.</p>

            <flux:modal.close>
                <flux:button class="h-12! w-full">Tutup</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>
</div>
