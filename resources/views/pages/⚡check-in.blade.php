<?php

use App\Actions\GetTodayEntry;
use App\Actions\SaveDailyEntry;
use App\Models\Entry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Check-in harian (PB02, FR-06, FR-07, FR-08, NFR-01). Satu halaman dengan tiga tahap mengikuti
 * prototipe: pilih mood (langsung tersimpan), tersimpan, dan tulis jurnal opsional.
 */
new #[Title('Check-in')] class extends Component {
    /** Tahap yang tampil: `mood`, `saved`, atau `journal`. */
    public string $step = 'mood';

    /** Skor yang tersimpan hari ini; null bila belum check-in. */
    #[Locked]
    public ?int $moodScore = null;

    /** Jam entri terakhir disimpan, format "08.12". */
    #[Locked]
    public ?string $savedAt = null;

    #[Locked]
    public bool $hasJournal = false;

    public string $journal = '';

    public function mount(GetTodayEntry $getTodayEntry): void
    {
        $entry = $getTodayEntry->handle(Auth::user());

        if ($entry !== null) {
            $this->showSaved($entry);
        }
    }

    /**
     * Satu ketukan langsung menyimpan skor (FR-06, NFR-01). Jurnal yang ikut dikirim adalah jurnal
     * yang sudah tersimpan, supaya draf di textarea tidak ikut tersimpan tanpa disadari.
     */
    public function chooseMood(int $score): void
    {
        $savedJournal = app(GetTodayEntry::class)->handle(Auth::user())?->journal;

        $this->save($score, $savedJournal);
    }

    public function changeMood(): void
    {
        $this->resetErrorBag();
        $this->step = 'mood';
    }

    public function openJournal(): void
    {
        $this->resetErrorBag();
        $this->step = 'journal';
    }

    /**
     * Kembali ke tahap tersimpan tanpa menyimpan draf.
     */
    public function backToSaved(): void
    {
        $this->resetErrorBag();
        $this->step = $this->moodScore === null ? 'mood' : 'saved';
    }

    /**
     * Simpan jurnal lalu buka halaman hasil entri (FR-11, FR-12).
     */
    public function saveJournal(): void
    {
        if ($this->moodScore === null) {
            $this->step = 'mood';

            return;
        }

        $entry = $this->save($this->moodScore, $this->journal);

        if ($entry !== null) {
            $this->redirectRoute('entry-result', ['entryId' => $entry->id], navigate: true);
        }
    }

    /**
     * Entri disimpan lewat Action. Error validasi diteruskan ke Livewire supaya tampil di @error;
     * kegagalan lain dilaporkan tanpa konteks tambahan (isi jurnal tidak pernah ikut ke log).
     */
    private function save(int $score, ?string $journal): ?Entry
    {
        $this->resetErrorBag();

        try {
            $entry = app(SaveDailyEntry::class)->handle(Auth::user(), $score, $journal);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('save', 'Entrimu belum tersimpan. Coba lagi sebentar, ya.');

            return null;
        }

        $this->showSaved($entry);

        return $entry;
    }

    private function showSaved(Entry $entry): void
    {
        $this->moodScore = $entry->mood_score;
        $this->journal = $entry->journal ?? '';
        $this->hasJournal = $entry->journal !== null;
        $this->savedAt = $entry->updated_at->timezone(config('app.timezone'))->format('H.i');
        $this->step = 'saved';
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-4">
    @error('save')
        <div role="alert" class="flex items-start gap-2 rounded-2xl bg-tier-merah-soft p-4 text-sm font-semibold text-tier-merah">
            <flux:icon.exclamation-circle class="size-5 shrink-0" />
            <p>{{ $message }}</p>
        </div>
    @enderror

    @if ($step === 'mood')
        @if ($moodScore === null)
            <x-back-header title="Check-in hari ini" :href="route('dashboard')" wire:navigate />
        @else
            <x-back-header title="Check-in hari ini" wire:click="backToSaved" />
        @endif

        <h2 id="mood-question" class="mt-2 font-display text-2xl leading-8 font-semibold text-ink">
            Gimana perasaanmu hari ini, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}?
        </h2>
        <p class="text-sm leading-5 text-ink-muted">Pilih yang paling dekat. Nggak ada jawaban salah.</p>

        <div
            role="group"
            aria-labelledby="mood-question"
            class="flex flex-col gap-2.5"
            wire:loading.class="pointer-events-none opacity-70"
            wire:target="chooseMood"
        >
            @foreach ([5, 4, 3, 2, 1] as $score)
                @php($isSelected = $moodScore === $score)

                <button
                    type="button"
                    wire:key="mood-{{ $score }}"
                    wire:click="chooseMood({{ $score }})"
                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                    @class([
                        'flex min-h-16 w-full items-center gap-3.5 rounded-button border-2 py-2.5 ps-2.5 pe-4.5 text-start transition',
                        'border-brand-500 bg-brand-50' => $isSelected,
                        'border-white bg-white hover:border-brand-50' => ! $isSelected,
                    ])
                >
                    <x-mood-mascot :score="$score" class="h-11 w-12 shrink-0" />

                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="text-base font-bold text-ink"><x-mood-label :score="$score" /></span>
                        <span class="text-xs font-semibold text-ink-muted">Nilai {{ $score }}</span>
                    </span>

                    @if ($isSelected)
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-500 text-white">
                            <flux:icon.check variant="micro" class="size-4" />
                        </span>
                    @else
                        <span class="size-6 shrink-0 rounded-full border-2 border-line-strong"></span>
                    @endif
                </button>
            @endforeach
        </div>

        @error('mood_score')
            <p role="alert" class="text-sm font-semibold text-tier-merah">{{ $message }}</p>
        @enderror

        <p class="text-center text-xs text-ink-muted">Jurnal opsional, bisa ditulis setelah ini.</p>
    @elseif ($step === 'saved')
        <div class="flex flex-col items-center gap-4 pt-6 text-center">
            <div class="relative size-37.5">
                <div class="absolute inset-0 rounded-full bg-white"></div>
                <x-mood-mascot :score="$moodScore" class="absolute top-5.5 left-5 h-25.5 w-27.5" />
                <span class="absolute top-26 left-27 flex size-10 items-center justify-center rounded-full bg-tier-hijau text-white">
                    <flux:icon.check class="size-5.5" />
                </span>
            </div>

            <h1 class="font-display text-2xl leading-8 font-semibold text-ink">Tersimpan! Makasih udah check-in.</h1>

            <p class="text-sm leading-5.5 text-ink-muted">
                Mood {{ $moodScore }} · <x-mood-label :score="$moodScore" /> · {{ $savedAt }}<br>
                Masih bisa kamu ubah sampai akhir hari.
            </p>

            <button type="button" wire:click="changeMood" class="min-h-11 px-3 text-sm font-bold text-brand-700 hover:underline">
                Ubah mood
            </button>
        </div>

        <div class="rounded-3xl bg-white p-5">
            @if ($hasJournal)
                <p class="text-base font-bold text-ink">Jurnalmu hari ini sudah tersimpan.</p>
                <p class="mt-2 text-sm leading-5 text-ink-muted">Kamu masih bisa mengubahnya sampai akhir hari.</p>
            @else
                <p class="text-base font-bold text-ink">Mau tulis jurnal singkat?</p>
                <p class="mt-2 text-sm leading-5 text-ink-muted">Cerita 2–3 kalimat bikin hasil analisisnya lebih pas. Opsional kok.</p>
            @endif
        </div>

        <div class="mt-4 flex flex-col gap-3">
            <x-action-button wire:click="openJournal">{{ $hasJournal ? 'Ubah jurnal' : 'Tulis jurnal' }}</x-action-button>
            <x-action-button variant="secondary" :href="route('dashboard')" wire:navigate>Nanti aja</x-action-button>
        </div>
    @else
        <x-back-header title="Jurnal hari ini" wire:click="backToSaved" />

        <span class="inline-flex items-center gap-2 self-start rounded-full bg-brand-50 py-1.5 ps-2.5 pe-3">
            <x-mood-mascot :score="$moodScore" class="h-6 w-6.5" />
            <span class="text-sm font-bold text-brand-700">Mood hari ini: {{ $moodScore }} · <x-mood-label :score="$moodScore" /></span>
        </span>

        <label for="journal" class="font-display text-2xl leading-7.5 font-semibold text-ink">
            Apa yang paling kepikiran hari ini?
        </label>

        <div class="flex flex-col gap-2">
            <flux:textarea
                id="journal"
                wire:model="journal"
                rows="9"
                resize="none"
                placeholder="Tulis bebas aja, nggak ada yang menilai…"
                aria-describedby="journal-counter journal-privacy"
                class="rounded-3xl! border-[1.5px]! border-brand-500! bg-white! p-4.5! text-base! leading-6! text-ink! placeholder-ink-muted! data-invalid:border-tier-merah!"
            />

            <p
                id="journal-counter"
                class="text-end text-xs font-semibold text-ink-muted"
                x-data
                :class="($wire.journal ?? '').length > {{ \App\Actions\SaveDailyEntry::JOURNAL_MAX_LENGTH }} && 'text-tier-merah!'"
            >
                <span x-text="($wire.journal ?? '').length">{{ mb_strlen($journal) }}</span>/{{ \App\Actions\SaveDailyEntry::JOURNAL_MAX_LENGTH }}
            </p>

            @error('journal')
                <p role="alert" class="text-sm font-semibold text-tier-merah">{{ $message }}</p>
            @enderror
        </div>

        <div id="journal-privacy" class="flex items-start gap-2.5 rounded-2xl bg-cream-soft p-3.5">
            <flux:icon.lock-closed class="size-4.5 shrink-0 text-ink-muted" />
            <p class="text-xs leading-4.5 text-ink-muted">Jurnal cuma bisa dibaca kamu. Teksnya dianalisis AI tanpa nama atau emailmu.</p>
        </div>

        <div class="mt-4">
            <x-action-button wire:click="saveJournal">Simpan &amp; lihat hasil</x-action-button>
        </div>
    @endif
</div>
