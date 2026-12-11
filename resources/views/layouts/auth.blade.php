@props([
    'title' => null,
    'centered' => true,
])

<x-layouts::auth.simple :title="$title" :centered="$centered">
    {{ $slot }}
</x-layouts::auth.simple>
