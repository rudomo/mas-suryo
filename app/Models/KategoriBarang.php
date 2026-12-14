<?php

namespace App\Models;

use App\Enums\TipeKategori;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBarang extends Model
{
    protected $fillable = ['tipe', 'nama', 'icon'];

    protected function casts(): array
    {
        return ['tipe' => TipeKategori::class];
    }

    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class);
    }

    public function barangHabisPakais(): HasMany
    {
        return $this->hasMany(BarangHabisPakai::class);
    }

    public function scopeConsumable(Builder $query): void
    {
        $query->where('tipe', TipeKategori::Consumable);
    }

    public function scopeNonConsumable(Builder $query): void
    {
        $query->where('tipe', TipeKategori::NonConsumable);
    }
}
