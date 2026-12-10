{{--
    Badge tier ("Badge Tier" di Figma). Selalu ikon + label dari Tier::label(), tidak pernah warna saja.
    Nama warna internal (hijau/kuning/merah) tidak ditampilkan ke pengguna.
--}}
@props(['tier'])

@php
    $tier = $tier instanceof \App\Enums\Tier ? $tier : \App\Enums\Tier::from($tier);

    $colorClasses = match ($tier) {
        \App\Enums\Tier::Hijau => 'bg-tier-hijau-soft text-tier-hijau',
        \App\Enums\Tier::Kuning => 'bg-tier-kuning-soft text-tier-kuning',
        \App\Enums\Tier::Merah => 'bg-tier-merah-soft text-tier-merah',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full py-1.5 ps-2.5 pe-3.5 text-sm font-bold', $colorClasses]) }}>
    <x-tier-icon :tier="$tier" class="size-4" />
    {{ $tier->label() }}
</span>
