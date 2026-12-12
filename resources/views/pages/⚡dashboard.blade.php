<?php

use App\Actions\GetDashboardSummary;
use App\Actions\GetMoodChart;
use App\Data\ChartDay;
use App\Data\DashboardSummary;
use App\Data\MoodChart;
use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Dashboard (PB07, FR-14, FR-15): ajakan check-in atau status hari ini, kondisi dari entri
 * terbaru, dan grafik mood 7 hari. Semua data dari GetDashboardSummary dan GetMoodChart.
 */
new #[Title('Beranda')] class extends Component {
    /** Lama menunggu sebelum "Sedang membaca entrimu…" berganti menjadi "Analisis tertunda" (FR-11). */
    private const int WAIT_SECONDS = 10;

    /** Saat halaman mulai menunggu hasil, dalam detik Unix. */
    #[Locked]
    public int $waitingSince;

    public function mount(): void
    {
        $this->waitingSince = now()->getTimestamp();
    }

    #[Computed]
    public function summary(): DashboardSummary
    {
        return app(GetDashboardSummary::class)->handle(Auth::user());
    }

    #[Computed]
    public function chart(): MoodChart
    {
        return app(GetMoodChart::class)->handle(Auth::user());
    }

    #[Computed]
    public function firstName(): string
    {
        return Str::before(Auth::user()->name, ' ');
    }

    /**
     * Hari ini, mis. "Jumat, 11 Desember".
     */
    #[Computed]
    public function todayLabel(): string
    {
        return now()->locale('id')->translatedFormat('l, j F');
    }

    #[Computed]
    public function isLatestDone(): bool
    {
        $latest = $this->summary->latest;

        return $latest?->status === AnalysisStatus::Done && $latest->tier !== null;
    }

    /**
     * Analisis entri terbaru gagal, atau belum selesai setelah ±10 detik menunggu (docs/api-mapping.md bagian 3).
     */
    #[Computed]
    public function isLatestDelayed(): bool
    {
        return $this->summary->latest?->status === AnalysisStatus::Failed
            || now()->getTimestamp() - $this->waitingSince >= self::WAIT_SECONDS;
    }

    /**
     * "Kondisi 7 hari terakhir" bila entri terbaru dari hari ini, selain itu tanggal entrinya.
     */
    #[Computed]
    public function conditionTitle(): string
    {
        $date = $this->summary->latest->entryDate;

        if ($date->isToday()) {
            return 'Kondisi 7 hari terakhir';
        }

        if ($date->isYesterday()) {
            return 'Kondisi terakhir (kemarin)';
        }

        return 'Kondisi terakhir ('.$date->locale('id')->translatedFormat('j M').')';
    }

    /**
     * Rentang grafik, mis. "5–11 Des" atau "29 Nov – 5 Des".
     */
    #[Computed]
    public function chartRange(): string
    {
        $days = $this->chart->days;
        $first = CarbonImmutable::parse($days[0]->date)->locale('id');
        $last = CarbonImmutable::parse($days[count($days) - 1]->date)->locale('id');

        if ($first->month === $last->month) {
            return $first->format('j').'–'.$last->translatedFormat('j M');
        }

        return $first->translatedFormat('j M').' – '.$last->translatedFormat('j M');
    }

    /**
     * Baris per hari di bawah grafik, juga teks alternatif grafik untuk pembaca layar.
     *
     * @return list<array{date: string, label: string, fullDate: string, isToday: bool, moodScore: int|null, tier: Tier|null}>
     */
    #[Computed]
    public function chartRows(): array
    {
        return array_map(function (ChartDay $day): array {
            $date = CarbonImmutable::parse($day->date)->locale('id');

            return [
                'date' => $day->date,
                'label' => $day->label,
                'fullDate' => $date->translatedFormat('l, j F'),
                'isToday' => $date->isToday(),
                'moodScore' => $day->moodScore,
                'tier' => $day->tier,
            ];
        }, $this->chart->days);
    }

    /**
     * Data untuk Chart.js (resources/js/mood-chart.js). Hari tanpa entri tetap null.
     *
     * @return list<array{label: string, date: string, moodScore: int|null}>
     */
    #[Computed]
    public function chartPoints(): array
    {
        return array_map(fn (array $row): array => [
            'label' => $row['label'],
            'date' => $row['fullDate'],
            'moodScore' => $row['moodScore'],
        ], $this->chartRows);
    }

    #[Computed]
    public function averageText(): ?string
    {
        $average = $this->chart->average;

        return $average === null ? null : number_format($average, 1, ',', '.');
    }
}; ?>

{{-- Dipantau tiap 3 detik selama hasil entri terbaru belum selesai, lalu berhenti. --}}
<div class="mx-auto flex w-full max-w-5xl flex-col gap-4" @if ($this->summary->latest !== null && ! $this->isLatestDone) wire:poll.3s @endif>
    @php
        $summary = $this->summary;
        $latest = $summary->latest;
        $today = $summary->hasCheckedInToday ? $latest : null;
        $heroButtonClasses = 'border-transparent! lg:w-auto! lg:self-start lg:px-8!';
    @endphp

    <header class="flex flex-col gap-0.5">
        <p class="text-sm font-medium text-ink-muted">{{ $this->todayLabel }}</p>
        <h1 class="font-display text-2xl font-semibold text-ink lg:text-3xl">Hai, {{ $this->firstName }}</h1>
    </header>

    {{-- grid-cols-1 = minmax(0, 1fr): canvas grafik (lebar bawaan 300 px) tidak boleh melebarkan kolom di layar 360 px. --}}
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
        <div class="flex min-w-0 flex-col gap-4">
            {{-- Teks memakai warna tinta: teks putih di gradasi ini hanya 2,0–2,9:1. --}}
            <section aria-labelledby="hero-title" class="flex flex-col gap-5 rounded-hero bg-hero p-5 lg:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-col gap-2">
                        @if ($today === null)
                            <h2 id="hero-title" class="font-display text-2xl leading-7.5 font-semibold text-ink lg:text-3xl">Gimana rasanya hari ini?</h2>
                            <p class="text-sm leading-5 font-medium text-ink">Cukup 1 ketukan. Jurnal boleh nyusul.</p>
                        @else
                            <h2 id="hero-title" class="font-display text-2xl leading-7.5 font-semibold text-ink lg:text-3xl">Hari ini: <x-mood-label :score="$today->moodScore" /></h2>
                            <p class="text-sm leading-5 font-medium text-ink">
                                {{ $today->journal === null ? 'Sudah tercatat hari ini. Mau cerita sedikit? Jurnal bikin hasilnya lebih pas.' : 'Mood dan jurnal hari ini sudah tersimpan.' }}
                            </p>
                        @endif
                    </div>

                    <x-mood-mascot
                        :score="$today?->moodScore ?? 3"
                        class="h-19.5 w-21 shrink-0 lg:h-23.5 lg:w-25 {{ $today === null ? 'opacity-60' : '' }}"
                    />
                </div>

                @if ($today === null)
                    <x-action-button variant="secondary" :href="route('check-in')" wire:navigate :class="$heroButtonClasses">Check-in hari ini</x-action-button>
                @elseif ($today->journal === null)
                    <x-action-button variant="secondary" :href="route('check-in')" wire:navigate :class="$heroButtonClasses">Tulis jurnal</x-action-button>
                @else
                    <div class="flex flex-col gap-1 lg:flex-row lg:items-center lg:gap-4">
                        <x-action-button variant="secondary" :href="route('entry-result', ['entryId' => $today->entryId])" wire:navigate :class="$heroButtonClasses">Lihat hasil hari ini</x-action-button>
                        <a href="{{ route('check-in') }}" wire:navigate class="inline-flex min-h-11 items-center self-center px-3 text-sm font-bold text-ink underline underline-offset-4">Ubah entri</a>
                    </div>
                @endif
            </section>

            <section aria-labelledby="condition-title" class="flex flex-col gap-3 rounded-card bg-white p-4.5 lg:p-5.5">
                @if ($latest === null)
                    <h2 id="condition-title" class="font-sans text-sm font-bold text-ink-muted">Kondisi terakhir</h2>
                    <p class="text-sm leading-5.5 text-ink">Belum ada catatan. Hasil pertamamu muncul di sini setelah check-in.</p>
                @else
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="condition-title" class="font-sans text-sm font-bold text-ink-muted">{{ $this->conditionTitle }}</h2>
                        <a href="{{ route('entry-result', ['entryId' => $latest->entryId]) }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center text-sm font-bold text-brand-700 hover:underline">
                            Lihat detail
                        </a>
                    </div>

                    @if ($this->isLatestDone)
                        <x-tier-badge :tier="$latest->tier" class="self-start" />

                        @if ($latest->reason !== null)
                            <p class="text-sm leading-5.5 text-ink">{{ $latest->reason }}</p>
                        @endif

                        @if ($latest->showSupport)
                            <a href="{{ route('support') }}" wire:navigate class="flex min-h-12 items-center gap-2.5 rounded-2xl bg-tier-merah-soft px-4 text-sm font-bold text-tier-merah hover:underline">
                                <flux:icon.heart variant="mini" class="size-5 shrink-0" />
                                Buka Pusat Dukungan
                            </a>
                        @endif

                        <x-not-diagnosis />
                    @else
                        <p role="status" class="flex items-start gap-2 text-sm leading-5.5 text-ink">
                            @if ($this->isLatestDelayed)
                                <flux:icon.clock variant="mini" class="mt-0.5 size-4 shrink-0 text-ink-muted" />
                                <span>Analisis tertunda. Entrimu sudah tersimpan.</span>
                            @else
                                <flux:icon.loading variant="mini" class="mt-0.5 size-4 shrink-0 text-ink-muted" />
                                <span>Sedang membaca entrimu…</span>
                            @endif
                        </p>
                    @endif
                @endif
            </section>
        </div>

        <section aria-labelledby="chart-title" class="flex min-w-0 flex-col gap-3 rounded-card bg-white p-4.5 lg:p-6">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="chart-title" class="font-sans text-base font-bold text-ink">Mood 7 hari terakhir</h2>
                <p class="shrink-0 text-xs font-medium text-ink-muted">{{ $this->chartRange }}</p>
            </div>

            @if ($this->averageText === null)
                <div class="flex h-40 flex-col items-center justify-center gap-2 rounded-2xl bg-cream-soft px-6 text-center">
                    <flux:icon.presentation-chart-line class="size-6 text-ink-muted" />
                    <p class="text-sm leading-5 text-ink-muted">Grafik muncul setelah kamu <span class="whitespace-nowrap">check-in</span>.</p>
                </div>
            @else
                <div class="relative h-44 w-full min-w-0 lg:h-52" wire:ignore x-data="moodChart(@js($this->chartPoints))">
                    <canvas x-ref="canvas" role="img" aria-label="Grafik garis mood 7 hari terakhir. Rinciannya ada di daftar di bawah grafik."></canvas>
                    <div x-show="! ready && ! failed" class="absolute inset-0 rounded-2xl bg-cream-soft motion-safe:animate-pulse" aria-hidden="true"></div>
                    <p x-show="failed" x-cloak class="absolute inset-0 flex items-center justify-center rounded-2xl bg-cream-soft p-4 text-center text-sm text-ink-muted">
                        Grafik belum bisa dimuat. Rinciannya tetap ada di bawah.
                    </p>
                </div>

                <ol class="grid grid-cols-7 ps-6 text-center">
                    @foreach ($this->chartRows as $row)
                        <li wire:key="chart-day-{{ $row['date'] }}" class="flex flex-col items-center gap-1">
                            {{-- Satu baris tanpa spasi tambahan, supaya kalimatnya dibaca utuh. --}}
                            <span class="sr-only">{{ $row['fullDate'] }}: {{ $row['moodScore'] === null ? 'tidak ada entri' : 'mood '.$row['moodScore'].' (' }}@if ($row['moodScore'] !== null)<x-mood-label :score="$row['moodScore']" />{{ '), '.($row['tier']?->label() ?? 'hasil belum ada') }}@endif</span>
                            <span aria-hidden="true" class="text-sm font-bold text-ink">{{ $row['moodScore'] ?? '–' }}</span>
                            <span aria-hidden="true" @class(['text-xs', 'font-bold text-ink' => $row['isToday'], 'text-ink-muted' => ! $row['isToday']])>{{ $row['label'] }}</span>
                            <span aria-hidden="true" class="flex h-4 items-center">
                                @if ($row['tier'] !== null)
                                    <x-tier-icon :tier="$row['tier']" class="size-4" />
                                @else
                                    <span class="size-1.5 rounded-full bg-line-strong"></span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>

                <ul aria-label="Keterangan ikon" class="flex flex-wrap gap-x-4 gap-y-1 ps-6 text-xs text-ink-muted">
                    @foreach (\App\Enums\Tier::cases() as $tier)
                        <li class="flex items-center gap-1.5"><x-tier-icon :tier="$tier" class="size-4" />{{ $tier->label() }}</li>
                    @endforeach
                </ul>

                <p class="ps-6 text-xs text-ink-muted">Rata-rata mood {{ $this->averageText }} dari {{ $summary->entriesThisWeek }} hari check-in</p>
            @endif
        </section>
    </div>
</div>
