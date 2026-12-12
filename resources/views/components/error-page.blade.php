@props([
    'title',
    'message',
    'score' => 3,
    'checksLogin' => true,
])

{{--
    Kerangka halaman error (NFR-02): maskot, judul, satu kalimat, dan satu tombol pulang, mengikuti
    gaya layar "Akun dihapus" (Figma X4). Halaman 500 dan 503 memakai :checks-login="false" supaya
    tidak menyentuh sesi atau basis data yang mungkin sedang bermasalah.
--}}
<x-layouts::auth :title="$title">
    <div class="flex flex-col items-center gap-4 text-center">
        <x-mood-mascot :score="$score" class="h-24 w-26" />
        <h1 class="font-display text-2xl leading-8 font-semibold text-ink">{{ $title }}</h1>
        <p class="text-sm leading-5 text-ink-muted">{{ $message }}</p>
        <div class="mt-4 w-full">
            @if ($checksLogin && auth()->check())
                <x-action-button variant="secondary" :href="route('dashboard')">Kembali ke Beranda</x-action-button>
            @else
                <x-action-button variant="secondary" :href="route('home')">Kembali ke halaman awal</x-action-button>
            @endif
        </div>
    </div>
</x-layouts::auth>
