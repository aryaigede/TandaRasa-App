<x-layouts::auth title="Verifikasi dua langkah">
    <div
        class="flex flex-col gap-6"
        x-cloak
        x-data="{
            showRecoveryInput: @js($errors->has('recovery_code')),
            code: '',
            recovery_code: '',
            focusOtp() {
                this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
            },
            init() {
                if (! this.showRecoveryInput) {
                    this.focusOtp();
                }
            },
            toggleInput() {
                this.showRecoveryInput = ! this.showRecoveryInput;

                this.code = '';
                this.recovery_code = '';

                this.$nextTick(() => {
                    this.showRecoveryInput
                        ? this.$refs.recovery_code?.focus()
                        : this.focusOtp();
                });
            },
        }"
    >
        <div x-show="! showRecoveryInput">
            <x-auth-header
                title="Masukkan kode"
                description="Buka aplikasi autentikatormu, lalu masukkan 6 digit kode TandaRasa yang tampil di sana."
            />
        </div>

        <div x-show="showRecoveryInput">
            <x-auth-header
                title="Pakai kode pemulihan"
                description="Masukkan salah satu kode pemulihan yang kamu simpan saat menyalakan verifikasi dua langkah."
            />
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
            @csrf

            <div x-show="! showRecoveryInput" class="flex justify-center" x-ref="otp">
                <flux:otp
                    x-model="code"
                    length="6"
                    name="code"
                    label="Kode autentikasi"
                    label:sr-only
                    class="mx-auto"
                />
            </div>

            <div x-show="showRecoveryInput">
                <x-auth-input
                    type="text"
                    name="recovery_code"
                    label="Kode pemulihan"
                    x-ref="recovery_code"
                    x-bind:required="showRecoveryInput"
                    autocomplete="one-time-code"
                    x-model="recovery_code"
                />
            </div>

            <x-action-button type="submit">Lanjut</x-action-button>
        </form>

        <p class="text-center text-[13px] font-semibold text-ink-muted">
            atau
            <button type="button" x-on:click="toggleInput()" class="inline-flex min-h-11 items-center text-brand-700 underline-offset-4 hover:underline">
                <span x-show="! showRecoveryInput">masuk dengan kode pemulihan</span>
                <span x-show="showRecoveryInput">masuk dengan kode autentikasi</span>
            </button>
        </p>
    </div>
</x-layouts::auth>
