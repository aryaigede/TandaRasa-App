{{--
    Tombol aksi utama gaya Figma ("Tombol"): primary = gradasi oranye, secondary = putih bergaris.
    Semua atribut (wire:click, href, wire:navigate, type) diteruskan ke flux:button.
--}}
@props(['variant' => 'primary'])

<flux:button
    :variant="$variant === 'primary' ? 'primary' : 'outline'"
    :attributes="$attributes->class([
        'h-14! w-full rounded-button! font-display text-lg! font-semibold! text-ink!',
        'bg-cta shadow-cta!' => $variant === 'primary',
        'border-[1.5px]! border-line! bg-white! shadow-none!' => $variant !== 'primary',
    ])"
>
    {{ $slot }}
</flux:button>
