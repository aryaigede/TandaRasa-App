{{--
    Kerangka halaman pengaturan akun (PB11): judul dengan tombol kembali ke Profil, keterangan
    singkat, lalu isi halaman. Lebarnya sama dengan halaman Profil. Pesan error memakai merah
    tier (5,4:1 di atas krem) karena merah bawaan Flux hanya 3,5:1.
--}}
@props(['title', 'description' => null])

<div class="mx-auto flex w-full max-w-xl flex-col gap-8 [&_[data-flux-error]]:text-tier-merah">
    <div class="flex flex-col gap-2">
        <x-back-header :title="$title" :href="route('profile')" wire:navigate />

        @if ($description)
            <p class="text-sm leading-5 text-ink-muted">{{ $description }}</p>
        @endif
    </div>

    {{ $slot }}
</div>
