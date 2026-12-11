<x-layouts::auth title="Konfirmasi kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Pastikan ini kamu"
            description="Bagian ini berisi pengaturan penting. Masukkan kata sandimu dulu untuk lanjut."
        />

        <x-auth-session-status :status="session('status')" />

        <x-passkey-verify
            options-route="passkey.confirm-options"
            submit-route="passkey.confirm"
            label="Konfirmasi dengan passkey"
            loading-label="Memeriksa passkey…"
            separator="atau pakai kata sandi"
        />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <x-auth-input
                name="password"
                label="Kata sandi"
                type="password"
                required
                autofocus
                autocomplete="current-password"
                placeholder="Kata sandimu"
                viewable
            />

            <x-action-button type="submit" data-test="confirm-password-button">Lanjut</x-action-button>
        </form>
    </div>
</x-layouts::auth>
