<?php

/*
|--------------------------------------------------------------------------
| Analisis AI per entri
|--------------------------------------------------------------------------
|
| Dipakai App\Ai\Agents\EntryAnalyst dan perintah tandarasa:retry-analyses (docs/ai-contract.md).
| Kunci API penyedia diatur di .env sesuai nama yang dipakai laravel/ai, mis. GEMINI_API_KEY,
| dan tidak pernah dikirim ke browser.
|
*/

return [

    // Nama penyedia di config ai.providers (gemini, groq, openai, anthropic, ollama, ...).
    'provider' => env('AI_PROVIDER', 'gemini'),

    // Kosong (mis. `AI_MODEL=` di .env.example) berarti model bawaan. Untuk Gemini dipakai
    // gemini-3.1-flash-lite, karena model bawaan laravel/ai (gemini-4-hydrogen) langsung ditolak di tingkat
    // gratis (HTTP 429, diuji 12 Desember 2026). Penyedia lain memakai model bawaan laravel/ai.
    'model' => env('AI_MODEL') ?: (env('AI_PROVIDER', 'gemini') === 'gemini' ? 'gemini-3.1-flash-lite' : null),

    // Batas total panggilan AI per isi entri, termasuk percobaan ulang terjadwal, supaya entri yang
    // terus gagal tidak menghabiskan kuota penyedia. Satu putaran job = 3 percobaan.
    'max_attempts' => (int) env('AI_MAX_ATTEMPTS', 12),

];
