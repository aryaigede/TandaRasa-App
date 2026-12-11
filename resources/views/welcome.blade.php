{{-- Halaman awal: ajakan daftar atau masuk, atau kembali ke Beranda bila sudah masuk. --}}
<x-layouts::auth title="Selamat datang" :centered="false">
    <x-auth-hero />

    <div class="relative -mt-3.5 flex flex-1 flex-col gap-4">
        <h1 class="font-display text-[28px] leading-[34px] font-semibold text-ink">Kenali rasamu, sehari satu catatan</h1>
        <p class="text-sm leading-[21px] text-ink-muted">
            Catat mood dan jurnal singkat kurang dari 1 menit. Catatanmu hanya bisa dibuka dari akunmu.
        </p>

        <div class="flex items-start gap-2.5 rounded-2xl bg-cream-soft p-3.5">
            <flux:icon.information-circle class="size-4.5 shrink-0 text-ink-muted" />
            <p class="text-xs leading-4.5 text-ink-muted">
                TandaRasa alat bantu refleksi, bukan alat diagnosis.
            </p>
        </div>

        <div class="mt-auto flex flex-col gap-3 pt-6">
            @auth
                <x-action-button :href="route('dashboard')" wire:navigate>Buka Beranda</x-action-button>
            @else
                @if (Route::has('register'))
                    <x-action-button :href="route('register')" wire:navigate>Daftar</x-action-button>
                @endif

                <x-action-button variant="secondary" :href="route('login')" wire:navigate>Masuk</x-action-button>
            @endauth
        </div>
    </div>
</x-layouts::auth>
