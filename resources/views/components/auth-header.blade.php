@props([
    'title',
    'description' => null,
])

{{-- Judul halaman auth tanpa latar atas (lupa sandi, atur ulang sandi, konfirmasi, kode 2FA). --}}
<div class="flex w-full flex-col items-center gap-2 text-center">
    <x-app-logo-icon class="mb-2 h-15 w-16" />
    <h1 class="font-display text-2xl leading-8 font-semibold text-ink">{{ $title }}</h1>

    @if ($description)
        <p class="text-sm leading-5 text-ink-muted">{{ $description }}</p>
    @endif
</div>
