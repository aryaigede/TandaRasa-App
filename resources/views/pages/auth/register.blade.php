@use('App\Enums\RegistrationConsent')

@php
    /*
     * Judul dan penjelasan tiap poin dari Figma 02. Teks di samping checkbox tetap
     * RegistrationConsent::label(), karena teks itulah yang versinya disimpan (FR-03).
     */
    $consentPoints = [
        RegistrationConsent::Data->value => [
            'title' => 'Mood & jurnalmu dipakai untuk fitur aplikasi',
            'body' => 'Buat nampilin riwayat, grafik, dan hasil analisis. Hanya akunmu yang bisa membukanya.',
            'badge' => 'bg-brand-50 text-brand-700',
        ],
        RegistrationConsent::AiProcessing->value => [
            'title' => 'Isi jurnal dianalisis oleh layanan AI pihak ketiga',
            'body' => 'Yang dikirim cuma teks jurnal, tanpa nama, email, atau identitas akunmu.',
            'badge' => 'bg-brand-50 text-brand-700',
        ],
        RegistrationConsent::NotDiagnosis->value => [
            'title' => 'Hasil analisis bukan diagnosis',
            'body' => 'TandaRasa alat bantu refleksi, bukan pengganti psikolog atau konselor.',
            'badge' => 'bg-warm-100 text-warm-700',
        ],
    ];

    $passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString();
@endphp

{{--
    Registrasi dua langkah dalam satu form Fortify (FR-01, FR-03): kenalan (Figma 01), lalu persetujuan
    data (Figma 02). Server tetap memvalidasi semuanya; bila ada error, form dibuka lagi dari langkah 1.
--}}
<x-layouts::auth title="Daftar" :centered="false">
    <form
        method="POST"
        action="{{ route('register.store') }}"
        class="flex flex-1 flex-col"
        x-data="{
            step: 1,
            filled: false,
            passwordMet: false,
            agreed: false,
            syncFilled() {
                this.filled = [...this.$refs.profile.querySelectorAll('input')].every((field) => field.value.trim() !== '');
            },
            syncAgreed() {
                this.agreed = [...this.$refs.consents.querySelectorAll('ui-checkbox')].every((box) => box.hasAttribute('data-checked'));
            },
            // x-show baru menampilkan elemen di frame berikutnya, jadi fokus menunggu elemennya terlihat.
            focusWhenShown(element) {
                const attempt = () => element.getClientRects().length > 0 ? element.focus() : requestAnimationFrame(attempt);

                window.scrollTo({ top: 0 });
                attempt();
            },
            next() {
                const fields = [...this.$refs.profile.querySelectorAll('input')];

                if (! fields.every((field) => field.reportValidity())) {
                    return;
                }

                // Syarat kata sandi dicek di sini dulu supaya tidak baru ketahuan setelah persetujuan dikirim.
                if (! this.passwordMet) {
                    this.$refs.profile.querySelector('input[name=password]').focus();

                    return;
                }

                this.step = 2;
                this.focusWhenShown(this.$refs.back);
            },
            back() {
                this.step = 1;
                this.focusWhenShown(this.$refs.title);
            },
            init() {
                this.$nextTick(() => {
                    this.syncFilled();
                    this.syncAgreed();
                });

                new MutationObserver(() => this.syncAgreed())
                    .observe(this.$refs.consents, { attributes: true, subtree: true, attributeFilter: ['data-checked'] });
            },
        }"
        x-on:submit="if (step === 1) { $event.preventDefault(); next(); }"
        x-on:password-requirements="passwordMet = $event.detail.met"
    >
        @csrf

        {{-- Langkah 1: kenalan (Figma 01). --}}
        <div x-show="step === 1" class="flex flex-1 flex-col">
            <x-auth-hero />

            <div class="relative -mt-3.5 flex flex-1 flex-col gap-4">
                <h1 x-ref="title" tabindex="-1" class="font-display text-[28px] leading-[34px] font-semibold text-ink outline-none">
                    Halo, kenalan dulu yuk!
                </h1>
                <p class="text-sm leading-[21px] text-ink-muted">
                    Catat rasa harianmu kurang dari 1 menit. Catatanmu hanya bisa dibuka dari akunmu.
                </p>

                <x-auth-session-status :status="session('status')" />

                {{-- Enter di kolom isian = Lanjut, bukan kirim form yang persetujuannya belum dibaca. --}}
                <div x-ref="profile" x-on:input="syncFilled()" x-on:keydown.enter.prevent="next()" class="flex flex-col gap-3.5">
                    <x-auth-input
                        name="name"
                        label="Nama panggilan"
                        :value="old('name')"
                        type="text"
                        required
                        autofocus
                        autocomplete="nickname"
                        placeholder="Contoh: Raka"
                    />

                    <x-auth-input
                        name="email"
                        label="Email"
                        :value="old('email')"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="nama@mhs.kampus.ac.id"
                    />

                    <x-auth-input
                        name="password"
                        label="Kata sandi"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Buat kata sandi"
                        :passwordrules="$passwordRules"
                        aria-describedby="password-requirements"
                        viewable
                    />

                    <x-password-requirements />

                    <x-auth-input
                        name="password_confirmation"
                        label="Ulangi kata sandi"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Ketik ulang kata sandi"
                        :passwordrules="$passwordRules"
                        aria-describedby="password-requirements"
                        viewable
                    />

                    @if ($errors->any())
                        {{-- Kata sandi tidak pernah dikirim balik oleh server, jadi kolomnya kosong lagi. --}}
                        <p class="text-xs leading-4 font-semibold text-ink-muted">Demi keamanan, isi lagi kata sandimu, ya.</p>
                    @endif
                </div>

                <div class="mt-auto flex flex-col items-center gap-2 pt-4">
                    <x-action-button type="button" x-on:click="next()" x-bind:disabled="! filled || ! passwordMet" data-test="register-next-button">
                        Lanjut
                    </x-action-button>

                    <p class="text-[13px] font-semibold text-ink-muted">
                        Sudah punya akun?
                        <flux:link :href="route('login')" wire:navigate class="inline-flex min-h-11 min-w-11 items-center justify-center">Masuk</flux:link>
                    </p>
                </div>
            </div>
        </div>

        {{-- Langkah 2: persetujuan data (Figma 02). --}}
        <div x-show="step === 2" x-cloak class="flex flex-1 flex-col gap-4 pt-7">
            <x-back-header title="Sebelum mulai" x-ref="back" x-on:click="back()" />

            <div class="flex items-center gap-3.5 rounded-3xl bg-white p-4">
                <x-mood-mascot :score="4" class="h-[52px] w-14 shrink-0" />
                <p class="text-sm leading-5 font-semibold text-ink">
                    Kita jujur-jujuran soal datamu dulu, ya. Baca tiga poin ini sebelum lanjut.
                </p>
            </div>

            <div x-ref="consents" class="flex flex-col gap-4">
                @foreach (RegistrationConsent::cases() as $consent)
                    @php($point = $consentPoints[$consent->value])

                    {{-- Seluruh kartu bisa diketuk untuk mencentang; kotaknya tetap checkbox Flux. --}}
                    <div
                        data-large-checkbox
                        x-on:click="if (! $event.target.closest('ui-checkbox, ui-label')) $el.querySelector('ui-checkbox').click()"
                        class="group flex cursor-pointer flex-col gap-3 rounded-[1.25rem] border-[1.5px] border-transparent bg-white p-4 transition [--color-accent-foreground:var(--color-white)] [--color-accent:var(--color-brand-500)] has-data-checked:border-brand-500 has-data-checked:bg-brand-50"
                    >
                        <div class="flex items-start gap-3.5">
                            <span aria-hidden="true" class="flex size-7.5 shrink-0 items-center justify-center rounded-full font-display text-[15px] font-semibold group-has-data-checked:bg-white {{ $point['badge'] }}">
                                {{ $loop->iteration }}
                            </span>

                            <div class="flex flex-col gap-1">
                                <h2 class="font-sans text-[15px] leading-5 font-bold text-ink">{{ $point['title'] }}</h2>
                                <p class="text-[13px] leading-[19px] text-ink-muted">{{ $point['body'] }}</p>
                            </div>
                        </div>

                        <div class="border-t border-line pt-3">
                            <flux:checkbox
                                :name="$consent->value"
                                :label="$consent->label()"
                                :checked="old($consent->value)"
                            />

                            {{-- Error bawaan flux:checkbox tidak menerima :name dinamis, jadi ditampilkan sendiri. --}}
                            <flux:error :name="$consent->value" />
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-auto flex flex-col gap-3 pt-2">
                {{-- Nonaktif karena persetujuan belum lengkap, bukan karena memuat; jadi tanpa spinner Flux. --}}
                <x-action-button type="submit" :loading="false" x-bind:disabled="! agreed" data-test="register-user-button">
                    Setuju &amp; buat akun
                </x-action-button>

                <p class="text-center text-[11px] leading-4 text-ink-muted">
                    Versi persetujuan {{ RegistrationConsent::VERSION }} · kamu bisa hapus akun dan data kapan saja di Profil
                </p>
            </div>
        </div>
    </form>
</x-layouts::auth>
