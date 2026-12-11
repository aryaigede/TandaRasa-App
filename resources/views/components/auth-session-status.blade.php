@props([
    'status',
])

{{-- Pesan status dari Fortify, misalnya tautan atur ulang kata sandi sudah dikirim. --}}
@if ($status)
    <div role="status" {{ $attributes->class('flex items-start gap-2 rounded-item bg-tier-hijau-soft px-4 py-3 text-sm leading-5 font-semibold text-tier-hijau') }}>
        <flux:icon.check-circle variant="mini" class="mt-0.5 size-4 shrink-0" />
        <span>{{ $status }}</span>
    </div>
@endif
