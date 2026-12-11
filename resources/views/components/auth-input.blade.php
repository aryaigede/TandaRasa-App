{{--
    Kolom isian gaya Figma ("Kolom Isian"): label kecil abu-abu dan kotak putih 54 px bergaris lembut.
    Semua atribut (name, type, label, value, required, viewable, autocomplete, dst.) diteruskan ke flux:input,
    termasuk pesan error otomatis untuk field dengan nama yang sama.
--}}
<flux:input
    :attributes="$attributes->merge([
        'label:class' => 'text-[13px]! font-semibold! text-ink-muted',
        'input:class' => 'h-13.5! rounded-2xl! border-[1.5px]! border-line! ps-4.5! text-[15px]! font-semibold! text-ink! placeholder:font-normal placeholder:text-ink-muted/70',
    ])"
/>
