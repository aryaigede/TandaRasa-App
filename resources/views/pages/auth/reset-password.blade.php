@php($passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString())

<x-layouts::auth title="Atur ulang kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Buat kata sandi baru" description="Pilih kata sandi baru untuk akunmu, lalu masuk seperti biasa." />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-3.5">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <x-auth-input
                name="email"
                :value="old('email', request('email'))"
                label="Email"
                type="email"
                required
                autocomplete="email"
            />

            <x-auth-input
                name="password"
                label="Kata sandi baru"
                type="password"
                required
                autofocus
                autocomplete="new-password"
                placeholder="Buat kata sandi"
                :passwordrules="$passwordRules"
                aria-describedby="password-requirements"
                viewable
            />

            <x-password-requirements />

            <x-auth-input
                name="password_confirmation"
                label="Ulangi kata sandi baru"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Ketik ulang kata sandi"
                :passwordrules="$passwordRules"
                aria-describedby="password-requirements"
                viewable
            />

            <x-action-button type="submit" class="mt-2.5" data-test="reset-password-button">Simpan kata sandi baru</x-action-button>
        </form>
    </div>
</x-layouts::auth>
