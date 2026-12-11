{{--
    Satu kontak layanan dari tabel support_contacts (FR-18, FR-19, FR-24). Isinya hanya dari tabel.
    Kontak yang belum diverifikasi diberi label dan nomornya tidak dijadikan tautan telepon.
--}}
@props(['contact'])

@php
    $isVerified = $contact->verified_at !== null;
    $dialNumber = $contact->phone === null ? null : preg_replace('/[^\d+]/', '', $contact->phone);
    $isWebLink = $contact->url !== null && preg_match('#^https?://#i', $contact->url) === 1;
@endphp

<div {{ $attributes->class('flex flex-col gap-2 rounded-button bg-white p-4.5') }}>
    <p class="text-base font-bold text-ink">{{ $contact->name }}</p>

    @if ($contact->hours !== null)
        <p class="flex items-start gap-2 text-sm leading-5 text-ink">
            <flux:icon.clock variant="mini" class="mt-0.5 size-4 shrink-0 text-ink-muted" />
            <span>{{ $contact->hours }}</span>
        </p>
    @endif

    @if ($contact->phone !== null)
        @if ($isVerified && $dialNumber !== '')
            <a href="tel:{{ $dialNumber }}" class="inline-flex min-h-11 items-center gap-2 self-start text-sm font-bold text-brand-700 hover:underline">
                <flux:icon.phone variant="mini" class="size-4 shrink-0" />
                {{ $contact->phone }}
            </a>
        @else
            <p class="flex items-center gap-2 text-sm text-ink">
                <flux:icon.phone variant="mini" class="size-4 shrink-0 text-ink-muted" />
                {{ $contact->phone }}
            </p>
        @endif
    @endif

    @if ($contact->url !== null)
        @if ($isVerified && $isWebLink)
            <a href="{{ $contact->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 self-start text-sm font-bold text-brand-700 hover:underline">
                <flux:icon.globe-alt variant="mini" class="size-4 shrink-0" />
                Buka situs layanan
            </a>
        @else
            <p class="flex items-start gap-2 text-sm break-all text-ink">
                <flux:icon.globe-alt variant="mini" class="mt-0.5 size-4 shrink-0 text-ink-muted" />
                {{ $contact->url }}
            </p>
        @endif
    @endif

    @if ($isVerified)
        <p class="text-xs leading-4.5 text-ink-muted">
            Sumber: {{ $contact->source }} · dicek {{ $contact->verified_at->locale('id')->translatedFormat('j F Y') }}
        </p>
    @else
        <p class="flex items-center gap-1.5 text-xs font-bold text-tier-kuning">
            <flux:icon.exclamation-triangle variant="micro" class="size-4 shrink-0" />
            Data belum diverifikasi
        </p>
    @endif
</div>
