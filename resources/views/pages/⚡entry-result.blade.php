<?php

use App\Actions\GetEntryResult;
use App\Actions\GetSupportContacts;
use App\Data\EntryResult;
use App\Enums\AnalysisStatus;
use App\Enums\SupportContactType;
use App\Enums\Tier;
use App\Models\SupportContact;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Hasil satu entri (PB05, FR-11, FR-12, FR-16, FR-17, FR-18, FR-24). Selama analisis belum selesai,
 * halaman memeriksa statusnya tiap 3 detik. Begitu `done`, polling berhenti dan hasilnya tampil.
 */
new #[Title('Hasil entri')] class extends Component {
    /** Lama menunggu sebelum status tunggu berganti menjadi "Analisis tertunda" (FR-11). */
    private const int WAIT_SECONDS = 10;

    #[Locked]
    public int $entryId;

    /** Saat halaman mulai menunggu hasil, dalam detik Unix. */
    #[Locked]
    public int $waitingSince;

    public function mount(int $entryId): void
    {
        $this->entryId = $entryId;
        $this->waitingSince = now()->getTimestamp();

        // Dibaca di sini, bukan saat render, supaya entri akun lain langsung berakhir 404 (FR-21).
        $this->result;
    }

    #[Computed]
    public function result(): EntryResult
    {
        return app(GetEntryResult::class)->handle(Auth::user(), $this->entryId);
    }

    #[Computed]
    public function isDone(): bool
    {
        return $this->result->status === AnalysisStatus::Done && $this->result->tier !== null;
    }

    /**
     * Analisis gagal, atau belum selesai setelah ±10 detik menunggu (FR-11).
     */
    #[Computed]
    public function isDelayed(): bool
    {
        return $this->result->status === AnalysisStatus::Failed
            || now()->getTimestamp() - $this->waitingSince >= self::WAIT_SECONDS;
    }

    /**
     * Entri hari ini kembali ke Beranda; entri tanggal sebelumnya dibuka dari Riwayat.
     *
     * @return array{route: string, label: string}
     */
    #[Computed]
    public function back(): array
    {
        return $this->result->isEditable
            ? ['route' => 'dashboard', 'label' => 'Kembali ke Beranda']
            : ['route' => 'history', 'label' => 'Kembali ke Riwayat'];
    }

    #[Computed]
    public function pageTitle(): string
    {
        return $this->result->isEditable
            ? 'Hasil hari ini'
            : 'Hasil '.$this->result->entryDate->locale('id')->translatedFormat('j F');
    }

    /**
     * Judul kartu hasil per tier, dari prototipe Figma.
     */
    #[Computed]
    public function headline(): ?string
    {
        return match ($this->result->tier) {
            Tier::Hijau => 'Kamu lagi di jalur yang stabil',
            Tier::Kuning => 'Kayaknya kamu lagi butuh jeda sebentar',
            Tier::Merah => 'Beberapa hari ini kelihatannya berat banget buatmu',
            null => null,
        };
    }

    /**
     * @return Collection<int, SupportContact>
     */
    #[Computed]
    public function counselingContacts(): Collection
    {
        return $this->contactsOfType(SupportContactType::CampusCounseling);
    }

    /**
     * @return Collection<int, SupportContact>
     */
    #[Computed]
    public function emergencyContacts(): Collection
    {
        return $this->contactsOfType(SupportContactType::Emergency);
    }

    /**
     * @return Collection<int, SupportContact>
     */
    #[Computed]
    public function supportContacts(): Collection
    {
        return app(GetSupportContacts::class)->handle();
    }

    /**
     * @return Collection<int, SupportContact>
     */
    private function contactsOfType(SupportContactType $type): Collection
    {
        return $this->supportContacts
            ->filter(fn (SupportContact $contact): bool => $contact->type === $type)
            ->values();
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-4" @unless ($this->isDone) wire:poll.3s @endunless>
    @php($result = $this->result)

    <x-back-header :title="$this->pageTitle" :href="route($this->back['route'])" wire:navigate />

    @unless ($result->isEditable)
        {{-- Detail entri tanggal sebelumnya (dibuka dari Riwayat): mood dan jurnal hari itu. --}}
        <section aria-labelledby="mood-title" class="flex items-center gap-4 rounded-card bg-white p-4.5">
            <x-mood-mascot :score="$result->moodScore" class="h-15 w-16 shrink-0" />
            <div class="flex flex-col gap-0.5">
                <h2 id="mood-title" class="font-sans text-xs font-bold text-ink-muted">Mood hari itu</h2>
                <p class="font-display text-2xl leading-7.5 font-semibold text-ink"><x-mood-label :score="$result->moodScore" /> · {{ $result->moodScore }}</p>
                <p class="text-xs leading-4.5 text-ink-muted">Catatan hari sebelumnya tidak bisa diubah.</p>
            </div>
        </section>

        @if ($result->journal !== null)
            <section aria-labelledby="journal-title" class="flex flex-col gap-2 rounded-card bg-white p-4.5">
                <h2 id="journal-title" class="flex items-center gap-1.5 font-sans text-xs font-bold text-ink-muted">
                    <flux:icon.pencil variant="micro" class="size-4" aria-hidden="true" />
                    Jurnal
                </h2>
                <p class="text-base leading-6 break-words whitespace-pre-line text-ink">{{ $result->journal }}</p>
            </section>
        @endif
    @endunless

    @unless ($this->isDone)
        <div role="status" @class(['flex flex-col items-center gap-4 text-center', 'pt-10 lg:pt-16' => $result->isEditable, 'pt-2' => ! $result->isEditable])>
            @if ($result->isEditable)
                <div class="flex size-45 items-center justify-center rounded-full bg-brand-50">
                    <div class="flex size-35 items-center justify-center rounded-full bg-white">
                        <x-mood-mascot :score="$result->moodScore" class="h-19.5 w-21" />
                    </div>
                </div>
            @endif

            @if ($this->isDelayed)
                <h2 class="font-display text-2xl leading-8 font-semibold text-ink">Analisis tertunda. Entrimu sudah tersimpan.</h2>
                <p class="text-sm leading-5 text-ink-muted">Hasilnya muncul di sini begitu siap. Kamu boleh menunggu atau kembali nanti.</p>
            @else
                <h2 class="font-display text-2xl leading-8 font-semibold text-ink">Sedang membaca entrimu…</h2>
                <p class="text-sm leading-5 text-ink-muted">Biasanya cuma beberapa detik.</p>
                <div class="flex gap-2" aria-hidden="true">
                    <span class="size-2.5 rounded-full bg-brand-500 motion-safe:animate-pulse"></span>
                    <span class="size-2.5 rounded-full bg-brand-500/60 motion-safe:animate-pulse motion-safe:[animation-delay:200ms]"></span>
                    <span class="size-2.5 rounded-full bg-brand-500/30 motion-safe:animate-pulse motion-safe:[animation-delay:400ms]"></span>
                </div>
            @endif
        </div>

        <p class="mt-6 text-center text-xs leading-4.5 text-ink-muted">Kalau analisisnya tertunda, entrimu tetap aman tersimpan dan hasilnya menyusul.</p>
        <x-not-diagnosis />

        @if ($this->isDelayed)
            <div class="mt-2">
                <x-action-button variant="secondary" :href="route($this->back['route'])" wire:navigate>{{ $this->back['label'] }}</x-action-button>
            </div>
        @endif
    @else
        @if ($result->safetyFlag)
            <section aria-labelledby="safety-title" class="flex flex-col gap-3 rounded-card bg-result-safety p-5.5">
                <span class="flex size-12 items-center justify-center rounded-full bg-white text-brand-500">
                    <flux:icon.heart class="size-6" />
                </span>
                <h2 id="safety-title" class="font-display text-2xl font-semibold text-ink">Kamu nggak sendirian</h2>
                <p class="text-base leading-6 text-ink">{{ $result->responseMessage }}</p>
            </section>

            <section aria-labelledby="emergency-title" class="flex flex-col gap-3 rounded-3xl bg-tier-merah-soft p-4.5">
                <h2 id="emergency-title" class="font-sans text-base font-bold text-tier-merah">Kalau kamu merasa nggak aman sekarang</h2>
                <p class="text-sm leading-5 text-ink">Hubungi layanan di bawah ini, atau minta orang terdekat menemanimu.</p>

                @forelse ($this->emergencyContacts as $contact)
                    <x-support-contact :contact="$contact" wire:key="emergency-{{ $contact->id }}" />
                @empty
                    <p class="text-sm leading-5 text-ink">Kontak layanan sedang disiapkan tim.</p>
                @endforelse
            </section>

            <p class="text-xs leading-4.5 text-ink-muted">Pesan ini tidak mengubah hasilmu, dan TandaRasa tidak memberi tahu siapa pun.</p>
        @endif

        <section
            aria-labelledby="result-title"
            @class([
                'flex flex-col gap-3 rounded-card p-5 lg:p-7',
                'bg-result-hijau' => $result->tier->value === 'hijau',
                'bg-result-kuning' => $result->tier->value === 'kuning',
                'bg-result-merah' => $result->tier->value === 'merah',
            ])
        >
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col items-start gap-3">
                    <x-tier-badge :tier="$result->tier" />
                    <h2 id="result-title" class="font-display text-2xl leading-7.5 font-semibold text-ink lg:text-3xl">{{ $this->headline }}</h2>
                </div>
                @if ($result->isEditable)
                    <x-mood-mascot :score="$result->moodScore" class="h-19.5 w-21 shrink-0 lg:h-22 lg:w-23.5" />
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2 sm:gap-6">
                @if ($result->reason !== null)
                    <div class="flex flex-col gap-1">
                        <h3 class="font-sans text-xs font-bold text-ink/75">Kenapa hasilnya begini?</h3>
                        <p class="text-sm leading-5.5 text-ink">{{ $result->reason }}</p>
                    </div>
                @endif

                @if ($result->summary !== null)
                    <div class="flex flex-col gap-1">
                        <h3 class="font-sans text-xs font-bold text-ink/75">Ringkasan</h3>
                        <p class="text-sm leading-5.5 text-ink">{{ $result->summary }}</p>
                    </div>
                @endif
            </div>
        </section>

        <x-not-diagnosis />

        @if (! $result->safetyFlag && $result->responseMessage !== null)
            <div class="flex flex-col gap-1.5 rounded-button bg-white p-4.5">
                @if ($result->tier->value === 'merah')
                    <h2 class="font-sans text-base font-bold text-ink">Keputusan tetap di kamu</h2>
                @endif
                <p class="text-sm leading-5.5 text-ink">{{ $result->responseMessage }}</p>
            </div>
        @endif

        @if ($result->interventions !== [])
            <section aria-labelledby="interventions-title" class="flex flex-col gap-3">
                <h2 id="interventions-title" class="font-display text-lg font-semibold text-ink">Coba salah satu, kurang dari 15 menit</h2>

                <ul class="grid gap-3 lg:grid-cols-3">
                    @foreach ($result->interventions as $intervention)
                        <li wire:key="intervention-{{ $loop->index }}" class="flex items-center gap-3.5 rounded-button bg-white p-3.5 lg:flex-col lg:items-start lg:p-4.5">
                            <span @class([
                                'flex size-11 shrink-0 items-center justify-center rounded-item',
                                'bg-brand-50 text-brand-500' => $loop->index % 3 === 0,
                                'bg-warm-100 text-warm-500' => $loop->index % 3 === 1,
                                'bg-tier-hijau-soft text-tier-hijau' => $loop->index % 3 === 2,
                            ])>
                                <flux:icon.sparkles class="size-5.5" />
                            </span>
                            <p class="text-sm leading-5 font-semibold text-ink">{{ $intervention }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($result->showSupport)
            <section aria-labelledby="support-title" class="flex flex-col gap-3">
                <h2 id="support-title" class="font-display text-lg font-semibold text-ink">Layanan konseling kampus</h2>

                @forelse ($this->counselingContacts as $contact)
                    <x-support-contact :contact="$contact" wire:key="counseling-{{ $contact->id }}" />
                @empty
                    <p class="rounded-button bg-white p-4.5 text-sm leading-5 text-ink-muted">Kontak layanan sedang disiapkan tim.</p>
                @endforelse

                <x-action-button :href="route('support')" wire:navigate>Buka Pusat Dukungan</x-action-button>
            </section>
        @endif

        <div class="mt-2 flex flex-col gap-3">
            @if ($result->isEditable)
                <a href="{{ route('check-in') }}" wire:navigate class="inline-flex min-h-11 items-center self-center px-3 text-sm font-bold text-brand-700 hover:underline">
                    Ubah entri
                </a>
            @endif

            <x-action-button variant="secondary" :href="route($this->back['route'])" wire:navigate>{{ $this->back['label'] }}</x-action-button>
        </div>
    @endunless
</div>
