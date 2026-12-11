{{--
    Ikon dan warna per tier. Satu-satunya tempat pemetaan ikon tier; dipakai badge tier dan grafik.
    Hanya hiasan: label teks selalu ditulis di sebelahnya atau di teks untuk pembaca layar.
--}}
@props(['tier', 'variant' => 'micro'])

@php
    $tier = $tier instanceof \App\Enums\Tier ? $tier : \App\Enums\Tier::from($tier);

    [$icon, $colorClass] = match ($tier) {
        \App\Enums\Tier::Hijau => ['check-circle', 'text-tier-hijau'],
        \App\Enums\Tier::Kuning => ['pause-circle', 'text-tier-kuning'],
        \App\Enums\Tier::Merah => ['heart', 'text-tier-merah'],
    };
@endphp

<flux:icon :icon="$icon" :variant="$variant" :attributes="$attributes->class(['shrink-0', $colorClass])" aria-hidden="true" />
