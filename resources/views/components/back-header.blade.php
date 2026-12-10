{{--
    Judul halaman dengan tombol kembali bulat (komponen "Header Kembali" di Figma).
    Atribut lain (href + wire:navigate, atau wire:click) diteruskan ke tombolnya.
--}}
@props(['title'])

@php
    $buttonClasses = 'flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-ink shadow-soft transition hover:bg-cream-soft';
@endphp

<div class="flex items-center gap-3.5">
    @if ($attributes->has('href'))
        <a {{ $attributes->class($buttonClasses) }} aria-label="Kembali">
            <flux:icon.chevron-left class="size-5" />
        </a>
    @else
        <button type="button" {{ $attributes->class($buttonClasses) }} aria-label="Kembali">
            <flux:icon.chevron-left class="size-5" />
        </button>
    @endif

    <h1 class="font-display text-xl font-semibold text-ink">{{ $title }}</h1>
</div>
