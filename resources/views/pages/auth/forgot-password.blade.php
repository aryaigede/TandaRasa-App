<x-layouts::auth title="Lupa kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Lupa kata sandi?"
            description="Tulis email akunmu. Kami kirim tautan untuk membuat kata sandi baru."
        />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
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

            <x-action-button type="submit" data-test="email-password-reset-link-button">Kirim tautan</x-action-button>
        </form>

        <p class="text-center text-[13px] font-semibold">
            <flux:link :href="route('login')" wire:navigate class="inline-flex min-h-11 items-center">Kembali ke halaman masuk</flux:link>
        </p>
    </div>
</x-layouts::auth>
