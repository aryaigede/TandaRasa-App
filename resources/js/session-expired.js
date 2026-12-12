/*
 * Dialog sesi kedaluwarsa (419) dalam bahasa Indonesia (NFR-02). Bawaan Livewire memakai teks
 * Inggris; perilakunya sama: tanya sekali, lalu muat ulang bila pengguna setuju.
 */
let alreadyAsked = false;

document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (response?.status !== 419) {
                return;
            }

            preventDefault();

            if (alreadyAsked) {
                return;
            }

            alreadyAsked = true;

            if (window.confirm('Halaman ini sudah terlalu lama terbuka.\nMuat ulang sekarang? Isian yang belum tersimpan perlu diisi lagi.')) {
                window.location.reload();
            }
        });
    });
});
