{{--
    Tambah passkey di halaman Kata sandi & keamanan (PB11). Pesan error dari browser diganti
    kalimat yang ramah karena isinya teknis dan berbahasa Inggris.
--}}
@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        showForm: false,
        name: '',
        loading: false,
        error: null,
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        getDefaultPasskeyName() {
            const ua = navigator.userAgent;

            const browser = [
                { pattern: /Edg|Edge/, name: 'Edge' },
                { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
                { pattern: /Firefox|FxiOS/, name: 'Firefox' },
                { pattern: /Chrome|CriOS/, name: 'Chrome' },
                { pattern: /Safari/, name: 'Safari' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            const os = [
                { pattern: /iPhone/, name: 'iPhone' },
                { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
                { pattern: /Android/, name: 'Android' },
                { pattern: /Mac/, name: 'Mac' },
                { pattern: /Windows/, name: 'Windows' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            return [browser, os].filter(Boolean).join(' di ') || '';
        },
        init() {
            this.name = this.getDefaultPasskeyName();
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async register() {
            if (!this.name.trim()) return;

            this.loading = true;
            this.error = null;

            try {
                await window.Passkeys.register({ name: this.name });
                this.name = '';
                this.showForm = false;
                await $wire.loadPasskeys();
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = 'Passkey belum berhasil didaftarkan. Coba lagi, ya.';
                }
            } finally {
                this.loading = false;
            }
        },
        cancel() {
            this.showForm = false;
            this.name = '';
            this.error = null;
        },
    }"
>
    <template x-if="!supported">
        <p class="rounded-item bg-white p-4 text-sm leading-5 text-ink-muted">
            Browser ini belum mendukung passkey. Kamu tetap bisa masuk dengan email dan kata sandi.
        </p>
    </template>

    <template x-if="supported && !showForm">
        <x-action-button variant="secondary" icon="plus" x-on:click="showForm = true">Tambah passkey</x-action-button>
    </template>

    <template x-if="supported && showForm">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-1.5">
                <x-auth-input
                    label="Nama passkey"
                    x-model="name"
                    placeholder="Misalnya HP pribadi"
                    x-on:keydown.enter.prevent="register()"
                    x-ref="passkeyNameInput"
                    x-init="$nextTick(() => $refs.passkeyNameInput?.focus())"
                />
                <p class="text-xs leading-4.5 text-ink-muted">Beri nama supaya mudah dikenali nanti.</p>
            </div>

            <p x-show="error" x-text="error" x-cloak role="alert" class="text-sm font-semibold text-tier-merah"></p>

            <div class="flex flex-col gap-3">
                <x-action-button x-on:click="register()" x-bind:disabled="loading || ! name.trim()">
                    <span x-show="! loading">Daftarkan passkey</span>
                    <span x-show="loading" x-cloak>Mendaftarkan…</span>
                </x-action-button>
                <x-action-button variant="secondary" x-on:click="cancel()">Batal</x-action-button>
            </div>
        </div>
    </template>
</div>
