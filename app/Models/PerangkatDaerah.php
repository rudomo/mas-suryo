<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PerangkatDaerah extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama',
        'alamat',
        'kode_perangkat_daerah',
        'kode_surat',
        'website',
        'email',
        'telepon',
    ];

    public function pics(): HasMany
    {
        return $this->hasMany(Pic::class);
    }

    /** Names are compared the same way everywhere: case and extra spaces are ignored. */
    public static function namesMatch(?string $a, ?string $b): bool
    {
        if ($a === null || $b === null) {
            return false;
        }

        return Str::upper(Str::squish($a)) === Str::upper(Str::squish($b));
    }

    /** Barang yang saat ini berada di PD ini. */
    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class);
    }

    public function basts(): HasMany
    {
        return $this->hasMany(Bast::class);
    }

    public function distribusiBarangs(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class);
    }
}
