<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
// #[Fillable(['name', 'email', 'password', 'nip', 'jabatan', 'keycloak_id'])]
#[Fillable(['name', 'email', 'password', 'nip', 'jabatan', 'keycloak_id', 'keycloak_skpd'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'keycloak_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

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
        ];
    }

    public function basts(): HasMany
    {
        return $this->hasMany(Bast::class);
    }

    public function riwayatKondisis(): HasMany
    {
        return $this->hasMany(RiwayatKondisi::class);
    }

    public function stokMutasis(): HasMany
    {
        return $this->hasMany(StokMutasi::class);
    }

    public function pics(): HasMany
    {
        return $this->hasMany(Pic::class);
    }

    /** Match an account to Keycloak claims: keycloak_id, then a verified email, then the NIP. */
    public static function matchKeycloak(array $claims): ?self
    {
        return static::where('keycloak_id', $claims['sub'])->first()
            ?? ($claims['email_verified'] ? static::where('email', $claims['email'])->first() : null)
            ?? ($claims['nip'] ? static::where('nip', $claims['nip'])->first() : null);
    }
}
