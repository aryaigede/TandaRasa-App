<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>Hapus akun</flux:heading>
        <flux:subheading>Akun beserta semua mood, jurnal, dan hasil analisismu dihapus permanen.</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" class="bg-tier-merah! hover:bg-tier-merah/90!" data-test="delete-user-button">
            Hapus akun
        </flux:button>
    </flux:modal.trigger>

    <livewire:pages::settings.delete-user-modal />
</section>
