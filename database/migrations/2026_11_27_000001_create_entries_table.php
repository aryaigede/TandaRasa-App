<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entri harian: satu skor mood dan paling banyak satu jurnal per pengguna per tanggal (FSD 2.9.3).
     */
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->unsignedTinyInteger('mood_score');
            $table->text('journal')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'entry_date']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER entries_mood_score_range_insert
                BEFORE INSERT ON entries
                FOR EACH ROW
                WHEN NEW.mood_score NOT BETWEEN 1 AND 5
                BEGIN
                    SELECT RAISE(ABORT, 'entries.mood_score must be between 1 and 5');
                END
                SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER entries_mood_score_range_update
                BEFORE UPDATE OF mood_score ON entries
                FOR EACH ROW
                WHEN NEW.mood_score NOT BETWEEN 1 AND 5
                BEGIN
                    SELECT RAISE(ABORT, 'entries.mood_score must be between 1 and 5');
                END
                SQL);
        } else {
            DB::statement('ALTER TABLE entries ADD CONSTRAINT entries_mood_score_range CHECK (mood_score BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
