<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Email pengingat check-in harian (FR-22). Tidak memuat isi jurnal maupun hasil analisis.
 */
class CheckInReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  int  $userId  ID penerima, hanya untuk log saat pengiriman gagal (failed() tidak menerima notifiable).
     * @param  string  $date  Tanggal (Y-m-d, Asia/Jakarta) yang diingatkan.
     */
    public function __construct(public int $userId, public string $date)
    {
        // Teks bawaan template email Laravel diterjemahkan lewat lang/id.json.
        $this->locale('id');
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Dicek lagi saat email benar-benar dikirim dari antrean: batal bila pengguna sudah check-in
     * atau mematikan pengingat sejak pengingat dijadwalkan.
     */
    public function shouldSend(User $notifiable, string $channel): bool
    {
        return $notifiable->reminder_enabled
            && ! $notifiable->entries()->whereDate('entry_date', $this->date)->exists();
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat check-in TandaRasa')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Sudah sempat check-in hari ini? Cukup pilih skor mood, satu ketukan saja. Jurnal boleh dilewati kalau sedang tidak ingin menulis.')
            ->action('Check-in sekarang', route('dashboard'))
            ->line('Kamu bisa mematikan atau mengubah jam pengingat ini kapan saja di pengaturan akun.')
            ->salutation('Salam hangat, Tim TandaRasa');
    }

    /**
     * Dipanggil antrean saat email gagal terkirim (kriteria PB11). Yang dicatat hanya ID pengguna,
     * tanggal, dan jenis error: pesan error tidak ikut dicatat karena bisa memuat alamat email.
     */
    public function failed(Throwable $exception): void
    {
        Log::warning('Pengingat check-in gagal dikirim.', [
            'user_id' => $this->userId,
            'date' => $this->date,
            'error' => $exception::class,
        ]);
    }
}
