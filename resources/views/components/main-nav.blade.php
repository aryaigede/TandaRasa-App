{{--
    Navigasi utama (FR-19). Satu daftar untuk sidebar desktop dan navigasi bawah mobile.
    Menu hanya tampil bila route-nya sudah terdaftar, jadi tiap halaman baru memunculkan menunya
    sendiri cukup dengan mendaftarkan route bernama sama.
--}}
@props([
    'variant' => 'sidebar',
])

@php
    $items = collect([
        ['route' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home'],
        ['route' => 'check-in', 'label' => 'Check-in', 'icon' => 'pencil-square'],
        ['route' => 'history', 'label' => 'Riwayat', 'icon' => 'calendar'],
        ['route' => 'support', 'label' => 'Dukungan', 'icon' => 'heart'],
    ])->filter(fn (array $item): bool => Route::has($item['route']));
@endphp

@if ($variant === 'sidebar')
    <flux:sidebar.nav {{ $attributes }}>
        @foreach ($items as $item)
            <flux:sidebar.item
                :icon="$item['icon']"
                :href="route($item['route'])"
                :current="request()->routeIs($item['route'])"
                data-test="nav-{{ $item['route'] }}"
                class="h-11! rounded-item! not-data-current:text-ink-muted data-current:border-transparent! data-current:bg-brand-50!"
                wire:navigate
            >
                {{ $item['label'] }}
            </flux:sidebar.item>
        @endforeach
    </flux:sidebar.nav>
@else
    <nav aria-label="Navigasi utama" {{ $attributes->class('fixed inset-x-0 bottom-0 z-20 flex justify-around rounded-t-card bg-white px-3 pt-2.5 pb-5 shadow-nav lg:hidden') }}>
        @foreach ($items as $item)
            @php($isCurrent = request()->routeIs($item['route']))

            <a
                href="{{ route($item['route']) }}"
                data-test="nav-{{ $item['route'] }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'flex min-h-11 min-w-18 flex-col items-center justify-center gap-1 text-xs',
                    'font-bold text-brand-700' => $isCurrent,
                    'font-semibold text-ink-muted' => ! $isCurrent,
                ])
                wire:navigate
            >
                <span @class(['flex h-7.5 w-13 items-center justify-center rounded-full', 'bg-brand-50' => $isCurrent])>
                    <flux:icon :icon="$item['icon']" variant="outline" class="size-5.5" />
                </span>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
@endif
