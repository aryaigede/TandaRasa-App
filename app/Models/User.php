<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $consent_version
 * @property Carbon|null $consented_at
 * @property bool $reminder_enabled
 * @property string|null $reminder_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Entry> $entries
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Hapus akun beserta datanya (FR-05, docs/api-mapping.md bagian 3.9). Entri, hasil analisis, dan
     * passkey ikut terhapus lewat cascadeOnDelete. Sesi login dan token reset sandi tidak memakai
     * foreign key, jadi dihapus di sini, termasuk sesi di perangkat lain.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $sessionConnection = config('session.connection');

            DB::connection(is_string($sessionConnection) ? $sessionConnection : null)
                ->table(config()->string('session.table'))
                ->where('user_id', $user->id)
                ->delete();

            DB::table(config()->string('auth.passwords.users.table'))
                ->where('email', $user->email)
                ->delete();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'consented_at' => 'datetime',
            'reminder_enabled' => 'boolean',
        ];
    }

    /**
     * Entri harian milik pengguna. Query entri selalu lewat relasi ini (FR-21).
     *
     * @return HasMany<Entry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
