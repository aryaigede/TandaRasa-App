@props([
    'title' => null,
    'centered' => true,
])

{{--
    Layout halaman tamu (masuk, daftar, halaman awal, dan halaman akun lain): latar krem dan satu
    kolom selebar layar HP. Halaman dengan latar atas (x-auth-hero) memakai :centered="false".
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-cream font-sans text-ink antialiased">
        {{-- Pesan error memakai merah tier (5,4:1 di latar krem); merah bawaan Flux hanya 3,5:1. --}}
        <main @class([
            'mx-auto flex min-h-svh w-full max-w-md flex-col px-6 pb-8 [&_[data-flux-error]]:text-tier-merah',
            'justify-center pt-8' => $centered,
        ])>
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
