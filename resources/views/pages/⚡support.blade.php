<?php

use App\Actions\GetSupportContacts;
use App\Enums\SupportContactType;
use App\Models\SupportContact;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Pusat Dukungan (PB09, FR-18, FR-19, FR-24). Bisa dibuka dari navigasi kapan saja. Semua kontak
 * berasal dari tabel yang dikelola tim; halaman ini tidak menulis nomor atau jam layanan sendiri.
 */
new #[Title('Pusat Dukungan')] class extends Component {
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

<div class="mx-auto flex w-full max-w-5xl flex-col gap-4">
    <header class="flex flex-col gap-1.5">
        <h1 class="font-display text-3xl font-semibold text-ink">Pusat Dukungan</h1>
        <p class="text-sm leading-5 text-ink-muted">Bisa dibuka kapan aja. Kamu yang memutuskan mau menghubungi atau nggak.</p>
    </header>

    {{--
        Urutan HTML mengikuti HP: bantuan segera paling atas, lalu konseling dan catatan privasi.
        Di desktop konseling pindah ke kolom kiri; kolom kanan berisi catatan privasi dan bantuan segera.
    --}}
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:grid-rows-[auto_1fr]">
        <section aria-labelledby="emergency-title" class="flex min-w-0 flex-col gap-3 rounded-3xl bg-tier-merah-soft p-4.5 lg:col-start-2 lg:row-start-2 lg:p-5.5">
            <h2 id="emergency-title" class="font-sans text-base font-bold text-tier-merah">Butuh bantuan segera?</h2>
            <p class="text-sm leading-5 text-ink">Kalau kamu atau orang di dekatmu sedang dalam bahaya, hubungi layanan darurat di bawah ini.</p>

            @forelse ($this->emergencyContacts as $contact)
                <x-support-contact :contact="$contact" wire:key="emergency-{{ $contact->id }}" />
            @empty
                <p class="text-sm leading-5 text-ink">Kontak layanan sedang disiapkan tim.</p>
            @endforelse
        </section>

        <section aria-labelledby="counseling-title" class="flex min-w-0 flex-col gap-3.5 rounded-card bg-result-safety p-5 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:p-7">
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <h2 id="counseling-title" class="font-display text-xl leading-6.5 font-semibold text-ink lg:text-2xl">Layanan konseling kampus</h2>
                    <p class="text-sm leading-5 text-ink">Kalau kamu ingin cerita ke konselor, ini kontak yang bisa dihubungi.</p>
                </div>
                <x-mood-mascot :score="4" class="h-16 w-17.5 shrink-0" />
            </div>

            @forelse ($this->counselingContacts as $contact)
                <x-support-contact :contact="$contact" wire:key="counseling-{{ $contact->id }}" />
            @empty
                <p class="rounded-button bg-white p-4.5 text-sm leading-5 text-ink-muted">Kontak layanan sedang disiapkan tim.</p>
            @endforelse
        </section>

        <div class="flex min-w-0 items-start gap-2.5 rounded-2xl bg-cream-soft p-3.5 lg:col-start-2 lg:row-start-1">
            <flux:icon.lock-closed variant="mini" class="size-4.5 shrink-0 text-ink-muted" />
            <p class="text-xs leading-4.5 text-ink-muted">TandaRasa tidak mengirim jurnal atau hasilmu ke konselor. Kamu yang memilih mau cerita apa.</p>
        </div>
    </div>
</div>
