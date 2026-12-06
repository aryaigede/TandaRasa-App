<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email pengingat check-in harian (FR-22). Tidak memuat isi jurnal maupun hasil analisis.
 */
class CheckInReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $date  Tanggal (Y-m-d, Asia/Jakarta) yang diingatkan.
     */
    public function __construct(public string $date)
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
}
