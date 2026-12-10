@props(['score'])
{{-- Ekspresi maskot Rasa untuk skor 1–5. Dekoratif: label mood selalu ditulis di sebelahnya. --}}
<img src="{{ asset('images/maskot/mood-'.(int) $score.'.svg') }}" alt="" {{ $attributes->class('object-contain') }}>
