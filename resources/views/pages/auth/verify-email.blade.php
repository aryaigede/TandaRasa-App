<x-layouts::auth title="Verifikasi email">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Cek emailmu, ya"
            description="Klik tautan yang baru kami kirim untuk memastikan email ini milikmu."
        />

        @if (session('status') == 'verification-link-sent')
            <x-auth-session-status status="Tautan verifikasi baru sudah dikirim ke emailmu." />
        @endif

        <div class="flex flex-col items-center gap-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <x-action-button type="submit">Kirim ulang email verifikasi</x-action-button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="min-h-11 text-sm" data-test="logout-button">
                    Keluar
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
