<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kondisi extends Model
{
    public const BAIK = 'Baik';
    public const RUSAK = 'Rusak';
    public const RUSAK_TOTAL = 'Rusak Total';
    public const HILANG = 'Hilang';

    protected $fillable = ['kondisi'];

    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class);
    }
}
