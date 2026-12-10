@props([
    'sidebar' => false,
])

<a {{ $attributes->class('flex min-h-11 items-center gap-2.5 px-2') }}>
    <x-app-logo-icon class="h-8.5 w-9 shrink-0" />
    <span class="truncate font-display text-xl font-semibold text-ink">{{ config('app.name') }}</span>
</a>
