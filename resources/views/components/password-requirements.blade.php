@props([
    'id' => 'password-requirements',
    'field' => 'password',
    'confirmation' => 'password_confirmation',
])

@php
    /*
     * Syarat dibaca dari aturan yang sama dengan validasi server (Password::default()), jadi daftar ini
     * otomatis ikut bila aturan di AppServiceProvider berubah: minimal 8 karakter saat lokal, lebih ketat
     * di production. Huruf besar-kecil sudah mencakup syarat huruf, jadi syarat huruf hanya tampil sendiri.
     */
    $rules = \Illuminate\Validation\Rules\Password::default()->appliedRules();

    $checks = array_filter([
        'length' => 'Minimal '.$rules['min'].' karakter',
        'mixedCase' => $rules['mixedCase'] ? 'Ada huruf besar dan huruf kecil' : null,
        'letters' => $rules['letters'] && ! $rules['mixedCase'] ? 'Ada huruf' : null,
        'numbers' => $rules['numbers'] ? 'Ada angka' : null,
        'symbols' => $rules['symbols'] ? 'Ada simbol, misalnya ! atau #' : null,
        'confirmed' => 'Kedua kata sandi sudah sama',
    ]);
@endphp

{{--
    Syarat kata sandi yang dicentang sambil diketik (FR-01, NFR-02), tanpa request ke server.
    Server tetap memvalidasi ulang; cek "belum pernah bocor" hanya bisa dilakukan server.
    Status tiap syarat = ikon + teks, bukan warna saja.
--}}
<div
    id="{{ $id }}"
    x-data="passwordRequirements(@js(['min' => $rules['min'], 'checks' => array_keys($checks), 'field' => $field, 'confirmation' => $confirmation]))"
    {{ $attributes->class('flex flex-col gap-2 rounded-2xl bg-white/70 px-4 py-3') }}
>
    <p class="text-[13px] leading-5 font-semibold text-ink-muted">Kata sandimu perlu:</p>

    <ul class="flex flex-col gap-1.5">
        @foreach ($checks as $key => $label)
            <li
                class="flex items-center gap-2 text-[13px] leading-5 font-semibold text-ink-muted"
                x-bind:class="{ 'text-tier-hijau!': met.{{ $key }} }"
            >
                <flux:icon.check-circle variant="mini" class="size-5 shrink-0" x-show="met.{{ $key }}" x-cloak aria-hidden="true" />
                <flux:icon.minus-circle variant="mini" class="size-5 shrink-0" x-show="! met.{{ $key }}" aria-hidden="true" />
                <span>{{ $label }}</span>
                <span class="sr-only" x-text="met.{{ $key }} ? '(sudah)' : '(belum)'">(belum)</span>
            </li>
        @endforeach
    </ul>

    @if ($rules['uncompromised'])
        <p class="text-xs leading-4 text-ink-muted">Kami juga memastikan kata sandi ini belum pernah bocor di internet.</p>
    @endif
</div>
