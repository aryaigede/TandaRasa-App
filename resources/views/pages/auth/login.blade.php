{{-- Halaman masuk, dengan gaya yang sama seperti layar registrasi (Figma 01). --}}
<x-layouts::auth title="Masuk" :centered="false">
    <x-auth-hero />

    <div class="relative -mt-3.5 flex flex-1 flex-col gap-4">
        <h1 class="font-display text-[28px] leading-[34px] font-semibold text-ink">Senang ketemu lagi!</h1>
        <p class="text-sm leading-[21px] text-ink-muted">Masuk untuk lanjut mencatat rasamu hari ini.</p>

        <x-auth-session-status :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-1 flex-col gap-3.5">
            @csrf

            <x-auth-input
                name="email"
                label="Email"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@mhs.kampus.ac.id"
            />

            <x-auth-input
                name="password"
                label="Kata sandi"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Kata sandimu"
                viewable
            />

            <div class="flex items-center justify-between gap-3">
                {{-- Label setinggi 44 px sebagai area ketuk; kotaknya digeser agar sejajar dengan teks. --}}
                <div data-large-checkbox class="[--color-accent-foreground:var(--color-white)] [--color-accent:var(--color-brand-500)] [&_[data-flux-checkbox]]:mt-2.25 [&_[data-flux-label]]:py-3">
                    <flux:checkbox name="remember" label="Ingat aku" :checked="old('remember')" />
                </div>

                @if (Route::has('password.request'))
                    <flux:link :href="route('password.request')" wire:navigate class="inline-flex min-h-11 items-center text-[13px] font-semibold">
                        Lupa kata sandi?
                    </flux:link>
                @endif
            </div>

            <div class="mt-auto flex flex-col items-center gap-2 pt-4">
                <x-action-button type="submit" data-test="login-button">Masuk</x-action-button>

                @if (Route::has('register'))
                    <p class="text-[13px] font-semibold text-ink-muted">
                        Belum punya akun?
                        <flux:link :href="route('register')" wire:navigate class="inline-flex min-h-11 min-w-11 items-center justify-center">Daftar</flux:link>
                    </p>
                @endif
            </div>
        </form>
    </div>
</x-layouts::auth>
