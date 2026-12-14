<?php

namespace Database\Seeders;

use App\Actions\TierCalculator;
use App\Enums\AnalysisSource;
use App\Enums\AnalysisStatus;
use App\Enums\RegistrationConsent;
use App\Enums\RiskSignal;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

/**
 * Akun demo untuk usability testing (persona fiktif "Raka").
 *
 * Tidak memakai factory/Faker, jadi bisa dijalankan di server yang dipasang dengan `composer install --no-dev`.
 * Jalankan: php artisan db:seed --class=UserTestingSeeder --force   (--force wajib di production)
 * Setelah tes selesai, hapus semua akun uji: php artisan db:seed --class=HapusAkunUjiSeeder --force
 * Aman dijalankan ulang: akun @uji.test dihapus dulu (entri ikut terhapus lewat cascade),
 * jadi jalankan lagi sebelum tiap sesi supaya hari ini selalu belum check-in.
 *
 * - raka1..raka6@uji.test  : riwayat 6 hari, kondisi terakhir hijau, hari ini belum check-in (T2-T5).
 *                            Mood terendah = 3 hari lalu (skor 1).
 * - merah1..merah6@uji.test: riwayat 6 hari dengan 3 hari sinyal tinggi, kondisi terakhir merah (T6).
 */
class UserTestingSeeder extends Seeder
{
    private const string PASSWORD = 'ujicoba123';

    private const int ACCOUNTS = 6;

    public function run(TierCalculator $calculator): void
    {
        User::query()->where('email', 'like', '%@uji.test')->get()->each->delete();

        for ($i = 1; $i <= self::ACCOUNTS; $i++) {
            $this->seedAccount("raka{$i}@uji.test", "Raka {$i}", $this->mainHistory(), $calculator);
            $this->seedAccount("merah{$i}@uji.test", "Raka M{$i}", $this->redHistory(), $calculator);
        }

        $this->command?->info('Akun uji siap. Kata sandi semua akun: '.self::PASSWORD);
    }

    /**
     * @param  array<int, array{mood: int, signal: RiskSignal, journal: ?string, summary?: string, suggestions?: list<string>}>  $history  kunci = berapa hari lalu
     */
    private function seedAccount(string $email, string $name, array $history, TierCalculator $calculator): void
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
        ]);
        $user->forceFill([
            'email_verified_at' => now(),
            'consent_version' => RegistrationConsent::VERSION,
            'consented_at' => now()->subDays(8),
        ])->save();

        $signals = [];
        krsort($history); // dari hari paling lama ke kemarin

        foreach ($history as $daysAgo => $day) {
            $date = now()->subDays($daysAgo);
            $dateKey = $date->toDateString();
            $signals[$dateKey] = $day['signal'];

            $entry = new Entry([
                'entry_date' => $dateKey,
                'mood_score' => $day['mood'],
                'journal' => $day['journal'],
            ]);
            $entry->user_id = $user->id;
            $entry->created_at = Carbon::instance($date->setTime(21, 0));
            $entry->updated_at = Carbon::instance($date->setTime(21, 0));
            $entry->save();

            $fromAi = $day['journal'] !== null;

            $analysis = new AnalysisResult([
                'status' => AnalysisStatus::Done,
                'attempts' => 1,
                'risk_signal' => $day['signal'],
                'tier' => $calculator->calculate($signals, $dateKey),
                'safety_flag' => false,
                'reason' => $fromAi
                    ? $this->aiReason($day['signal'])
                    : Config::string("tandarasa.mood_rule.reasons.{$day['signal']->value}"),
                'summary' => $day['summary'] ?? Config::string('tandarasa.mood_rule.summary'),
                'suggestions' => $day['suggestions'] ?? null,
                'source' => $fromAi ? AnalysisSource::Ai : AnalysisSource::MoodRule,
                'prompt_version' => $fromAi ? 'seed' : null,
                'model' => $fromAi ? 'seed' : null,
                'entry_updated_at' => $entry->updated_at,
                'analyzed_at' => $date->copy()->setTime(21, 1),
            ]);
            $analysis->entry_id = $entry->id;
            $analysis->save();
        }
    }

    private function aiReason(RiskSignal $signal): string
    {
        return match ($signal) {
            RiskSignal::Tinggi => 'Jurnalmu menceritakan lelah yang berat dan tidur yang sangat kurang.',
            RiskSignal::Sedang => 'Jurnalmu menunjukkan tekanan tugas yang mulai terasa.',
            RiskSignal::Rendah => 'Jurnalmu menunjukkan hari yang cukup tenang.',
        };
    }

    /**
     * Hijau di akhir; skor terendah (1) tiga hari lalu.
     *
     * @return array<int, array{mood: int, signal: RiskSignal, journal: ?string, summary?: string, suggestions?: list<string>}>
     */
    private function mainHistory(): array
    {
        return [
            6 => ['mood' => 4, 'signal' => RiskSignal::Rendah, 'journal' => null],
            5 => ['mood' => 3, 'signal' => RiskSignal::Rendah, 'journal' => 'Kuliah biasa, sore main futsal sama teman. Lumayan seger.', 'summary' => 'Harimu cukup seimbang antara kuliah dan istirahat.'],
            4 => ['mood' => 2, 'signal' => RiskSignal::Sedang, 'journal' => null],
            3 => ['mood' => 1, 'signal' => RiskSignal::Tinggi, 'journal' => null],
            2 => ['mood' => 3, 'signal' => RiskSignal::Rendah, 'journal' => null],
            1 => ['mood' => 4, 'signal' => RiskSignal::Rendah, 'journal' => 'Satu tugas akhirnya kelar. Lega, malamnya bisa tidur cepat.', 'summary' => 'Ada rasa lega setelah satu tugas selesai.'],
        ];
    }

    /**
     * Tiga hari sinyal tinggi dalam 7 hari, jadi kemarin bertier merah. Tanpa konten menyakiti diri.
     *
     * @return array<int, array{mood: int, signal: RiskSignal, journal: ?string, summary?: string, suggestions?: list<string>}>
     */
    private function redHistory(): array
    {
        $tips = [
            'Tarik napas pelan 4 hitungan, tahan 4, buang 6. Ulangi 5 kali.',
            'Tulis tiga tugas, lalu pilih satu bagian kecil yang bisa selesai dalam 15 menit.',
            'Kabari satu teman yang kamu percaya kalau hari ini terasa berat.',
        ];

        return [
            6 => ['mood' => 3, 'signal' => RiskSignal::Rendah, 'journal' => null],
            5 => ['mood' => 2, 'signal' => RiskSignal::Sedang, 'journal' => 'Tiga deadline jatuh minggu ini. Mulai kepikiran terus.', 'summary' => 'Tekanan tugas mulai terasa.', 'suggestions' => $tips],
            4 => ['mood' => 1, 'signal' => RiskSignal::Tinggi, 'journal' => 'Begadang sampai jam 3, tetap belum selesai. Capek banget dan nggak fokus.', 'summary' => 'Kurang tidur dan lelah membuat harimu berat.', 'suggestions' => $tips],
            3 => ['mood' => 1, 'signal' => RiskSignal::Tinggi, 'journal' => 'Nggak semangat ngapa-ngapain. Lebih banyak di kamar, males ketemu orang.', 'summary' => 'Kamu cenderung menarik diri dan kehilangan semangat.', 'suggestions' => $tips],
            2 => ['mood' => 2, 'signal' => RiskSignal::Sedang, 'journal' => null],
            1 => ['mood' => 1, 'signal' => RiskSignal::Tinggi, 'journal' => 'Masih capek, tidur cuma 4 jam lagi. Rasanya semua numpuk.', 'summary' => 'Beberapa hari ini lelah dan kurang tidur terus berulang.', 'suggestions' => $tips],
        ];
    }
}
