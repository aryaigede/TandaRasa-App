{{-- Penutup setelah akun dan semua datanya dihapus (FR-05, Figma X4). --}}
<x-layouts::auth title="Akun dihapus">
    <div class="flex flex-col items-center gap-4 text-center">
        <x-mood-mascot :score="4" class="h-24 w-26" />
        <h1 class="font-display text-2xl leading-8 font-semibold text-ink">Akun dan datamu sudah dihapus</h1>
        <p class="text-sm leading-5 text-ink-muted">Makasih sudah pernah mencoba TandaRasa. Kamu bisa daftar lagi kapan saja.</p>
        <div class="mt-4 w-full">
            <x-action-button variant="secondary" :href="route('home')">Kembali ke halaman awal</x-action-button>
        </div>
    </div>
</x-layouts::auth>
