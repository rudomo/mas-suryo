<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PerangkatDaerah extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama', 'alamat', 'kode_perangkat_daerah'];

    public function pics(): HasMany
    {
        return $this->hasMany(Pic::class);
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
