{{--
    Latar atas layar daftar, masuk, dan halaman awal (Figma 01): nama aplikasi, hiasan lingkaran, dan
    maskot Rasa. Melebar sampai tepi kolom layout auth; judul halaman sengaja sedikit menumpuk di bawahnya.
--}}
<div {{ $attributes->class('relative -mx-6 h-[250px] shrink-0 overflow-hidden rounded-b-[3rem] bg-auth-hero') }}>
    <img src="{{ asset('images/hero-circle.svg') }}" alt="" class="absolute -top-10 -right-5 size-35">
    <p class="absolute top-7 left-6 font-display text-xl font-semibold text-ink">{{ config('app.name') }}</p>
    <x-app-logo-icon class="absolute top-15 left-1/2 h-[104.5px] w-28 -translate-x-1/2" />
</div>
