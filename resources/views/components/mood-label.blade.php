@props(['score'])
{{-- Label skor mood dari prototipe Figma; satu sumber untuk check-in, hasil, dan dashboard. Tanpa spasi di luar teks karena dipakai sebaris. --}}{{ match ((int) $score) {
    1 => 'Berat banget',
    2 => 'Kurang baik',
    3 => 'Biasa aja',
    4 => 'Cukup baik',
    5 => 'Senang banget',
    default => '',
} }}