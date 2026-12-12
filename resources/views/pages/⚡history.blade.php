<?php

use App\Actions\GetEntryHistory;
use App\Data\HistoryItem;
use App\Enums\AnalysisStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/*
 * Riwayat entri (PB06, FR-13). Semua entri milik pengguna, dari yang terbaru, 10 per halaman.
 * Detail tiap entri dibuka di halaman hasil (GetEntryResult). Status analisis mengikuti tabel di
 * docs/api-mapping.md bagian 2, dipendekkan untuk baris daftar.
 */
new #[Title('Riwayat')] class extends Component {
    use WithPagination;

    /** Lama menunggu sebelum entri yang belum selesai dinyatakan tertunda (FR-11). */
    private const int WAIT_SECONDS = 10;

    /** Waktu halaman dibuka (detik Unix), dasar hitungan ±10 detik. */
    #[Locked]
    public int $waitingSince;

    public function mount(): void
    {
        $this->waitingSince = now()->getTimestamp();
    }

    /**
     * @return LengthAwarePaginator<int, HistoryItem>
     */
    #[Computed]
    public function history(): LengthAwarePaginator
    {
        return app(GetEntryHistory::class)->handle(Auth::user());
    }

    /**
     * Entri di halaman ini dikelompokkan per bulan, misalnya "Desember 2026".
     *
     * @return Collection<string, Collection<int, HistoryItem>>
     */
    #[Computed]
    public function months(): Collection
    {
        return collect($this->history->items())
            ->groupBy(fn (HistoryItem $item): string => $item->entryDate->locale('id')->translatedFormat('F Y'));
    }

    /**
     * Ada entri di halaman ini yang masih dianalisis, jadi riwayat perlu dipantau.
     */
    #[Computed]
    public function hasWaitingItems(): bool
    {
        return collect($this->history->items())->contains(
            fn (HistoryItem $item): bool => in_array($item->status, [AnalysisStatus::Pending, AnalysisStatus::Processing], true),
        );
    }

    /**
     * Sudah lewat ±10 detik sejak halaman dibuka.
     */
    #[Computed]
    public function isWaitTooLong(): bool
    {
        return now()->getTimestamp() - $this->waitingSince >= self::WAIT_SECONDS;
    }
}; ?>

{{-- Dipantau tiap 3 detik hanya selama ada entri yang masih dianalisis di halaman ini. --}}
<div class="mx-auto flex w-full max-w-3xl flex-col gap-4" @if ($this->hasWaitingItems) wire:poll.3s @endif>
    <header class="flex flex-col gap-1.5">
        <h1 class="font-display text-3xl font-semibold text-ink">Riwayat</h1>
        <p class="text-sm leading-5 text-ink-muted">Semua catatanmu, dari yang terbaru.</p>
    </header>

    @if ($this->history->total() === 0)
        <section class="flex flex-col items-center gap-3 rounded-card bg-white p-6 text-center">
            <x-mood-mascot :score="3" class="h-16 w-17.5" />
            <h2 class="font-display text-xl font-semibold text-ink">Belum ada catatan</h2>
            <p class="text-sm leading-5 text-ink-muted">Riwayatmu muncul di sini setelah <span class="whitespace-nowrap">check-in</span> pertama.</p>
            <div class="w-full max-w-xs pt-1">
                <x-action-button :href="route('check-in')" wire:navigate>Check-in hari ini</x-action-button>
            </div>
        </section>
    @else
        <div class="flex flex-col gap-5 transition-opacity" wire:loading.class="opacity-60" wire:target="nextPage, previousPage">
            @foreach ($this->months as $month => $items)
                <section aria-labelledby="month-{{ $loop->index }}" class="flex flex-col gap-2.5" wire:key="month-{{ $month }}">
                    <h2 id="month-{{ $loop->index }}" class="font-sans text-sm font-bold text-ink-muted">{{ $month }}</h2>

                    <ul class="flex flex-col gap-2.5">
                        @foreach ($items as $item)
                            @php($date = $item->entryDate->locale('id'))

                            <li wire:key="entry-{{ $item->entryId }}">
                                <a
                                    href="{{ route('entry-result', ['entryId' => $item->entryId]) }}"
                                    wire:navigate
                                    class="flex min-h-18 items-center gap-3 rounded-button bg-white p-3 pe-3.5 transition hover:bg-white/70"
                                >
                                    <span aria-hidden="true" class="flex w-12 shrink-0 flex-col items-center rounded-item bg-cream-soft py-1.5">
                                        <span class="text-xs font-semibold text-ink-muted">{{ $date->translatedFormat('D') }}</span>
                                        <span class="font-display text-xl leading-6 font-semibold text-ink">{{ $date->format('j') }}</span>
                                    </span>

                                    <x-mood-mascot :score="$item->moodScore" class="size-10 shrink-0" />

                                    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                        <span class="sr-only">{{ $date->translatedFormat('l, j F Y') }}:</span>
                                        <span class="truncate text-base leading-5 font-bold text-ink"><x-mood-label :score="$item->moodScore" /> · {{ $item->moodScore }}</span>
                                        @if ($item->journalExcerpt !== null)
                                            <span class="truncate text-xs leading-4.5 text-ink-muted">{{ $item->journalExcerpt }}</span>
                                        @else
                                            <span class="text-xs leading-4.5 text-ink-muted">Tanpa jurnal</span>
                                        @endif
                                        @if ($item->status === AnalysisStatus::Done && $item->tier !== null)
                                            <span class="flex items-center gap-1 pt-0.5 text-xs font-semibold text-ink">
                                                <x-tier-icon :tier="$item->tier" class="size-4" />
                                                {{ $item->tier->label() }}
                                            </span>
                                        @elseif (in_array($item->status, [AnalysisStatus::Pending, AnalysisStatus::Processing], true) && ! $this->isWaitTooLong)
                                            <span class="flex items-center gap-1 pt-0.5 text-xs font-semibold text-ink-muted">
                                                <flux:icon.loading variant="micro" class="size-4 shrink-0" aria-hidden="true" />
                                                Sedang dibaca…
                                            </span>
                                        @else
                                            <span class="flex items-center gap-1 pt-0.5 text-xs font-semibold text-ink-muted">
                                                <flux:icon.clock variant="micro" class="size-4 shrink-0" aria-hidden="true" />
                                                Analisis tertunda
                                            </span>
                                        @endif
                                    </span>

                                    <flux:icon.chevron-right variant="mini" class="size-5 shrink-0 text-ink-muted" aria-hidden="true" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        @if ($this->history->hasPages())
            <nav aria-label="Halaman riwayat" class="flex items-center justify-between gap-2">
                <flux:button
                    wire:click="previousPage"
                    x-on:click="window.scrollTo({ top: 0 })"
                    :disabled="$this->history->onFirstPage()"
                    icon="chevron-left"
                    class="h-11!"
                >
                    Sebelumnya
                </flux:button>

                <p class="text-center text-sm text-ink-muted" aria-live="polite">
                    Halaman {{ $this->history->currentPage() }} dari {{ $this->history->lastPage() }}
                </p>

                <flux:button
                    wire:click="nextPage"
                    x-on:click="window.scrollTo({ top: 0 })"
                    :disabled="! $this->history->hasMorePages()"
                    icon:trailing="chevron-right"
                    class="h-11!"
                >
                    Berikutnya
                </flux:button>
            </nav>
        @endif
    @endif
</div>
