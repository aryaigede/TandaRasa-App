/*
 * Syarat kata sandi yang dicentang sambil diketik (FR-01, NFR-02): x-data="passwordRequirements(options)".
 *
 * - options: { min: 12, checks: ['length', 'mixedCase', 'numbers', 'symbols', 'confirmed'],
 *   field: 'password', confirmation: 'password_confirmation' }, dari komponen password-requirements.
 * - Pola cek meniru Illuminate\Validation\Rules\Password: panjang dihitung per karakter Unicode, simbol
 *   mencakup tanda baca, simbol, dan spasi. Server tetap memvalidasi ulang.
 * - Nilai dibaca dari kolom dengan name yang sama di form terdekat, jadi jalan di form biasa maupun
 *   Livewire (Flux memberi name dari wire:model). Livewire mengosongkan kolom setelah simpan tanpa event
 *   input, jadi daftar juga disegarkan setelah morph.
 * - Event password-requirements { met } dikirim ke atas supaya form bisa menahan tombol lanjut.
 */
const PATTERNS = {
    mixedCase: (password) => /\p{Ll}/u.test(password) && /\p{Lu}/u.test(password),
    letters: (password) => /\p{L}/u.test(password),
    numbers: (password) => /\p{N}/u.test(password),
    symbols: (password) => /[\p{Z}\p{S}\p{P}]/u.test(password),
};

/**
 * @param {string} password
 * @param {string} confirmation
 * @param {{ min: number, checks: string[] }} options
 * @returns {Record<string, boolean>}
 */
export function checkPassword(password, confirmation, { min, checks }) {
    return Object.fromEntries(checks.map((check) => {
        if (check === 'length') {
            return [check, [...password].length >= min];
        }

        if (check === 'confirmed') {
            return [check, confirmation !== '' && confirmation === password];
        }

        return [check, PATTERNS[check](password)];
    }));
}

if (typeof document !== 'undefined') {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('passwordRequirements', (options) => {
            let cleanups = [];

            return {
                met: checkPassword('', '', options),

                init() {
                    const form = this.$el.closest('form');
                    const valueOf = (name) => form?.querySelector(`input[name="${name}"]`)?.value ?? '';

                    const sync = () => {
                        this.met = checkPassword(valueOf(options.field), valueOf(options.confirmation), options);
                        this.$dispatch('password-requirements', { met: Object.values(this.met).every(Boolean) });
                    };

                    form?.addEventListener('input', sync);
                    cleanups.push(() => form?.removeEventListener('input', sync));

                    const unhook = window.Livewire?.hook('morphed', () => requestAnimationFrame(sync));

                    if (typeof unhook === 'function') {
                        cleanups.push(unhook);
                    }

                    sync();
                },

                destroy() {
                    cleanups.forEach((cleanup) => cleanup());
                    cleanups = [];
                },
            };
        });
    });
}
