<x-layouts::app.sidebar :title="$title ?? null">
    {{-- Jarak bawah di mobile supaya konten tidak tertutup navigasi bawah. --}}
    <flux:main class="max-lg:pb-32">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
