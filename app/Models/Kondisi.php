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

    public const SISTEM = [
        self::BAIK,
        self::RUSAK,
        self::RUSAK_TOTAL,
        self::HILANG,
    ];

    protected $fillable = ['kondisi'];

    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class);
    }

    public function riwayatSebelum(): HasMany
    {
        return $this->hasMany(RiwayatKondisi::class, 'kondisi_sebelum_id');
    }

    public function riwayatSesudah(): HasMany
    {
        return $this->hasMany(RiwayatKondisi::class, 'kondisi_sesudah_id');
    }

    public function distribusiSerah(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'kondisi_serah_id');
    }

    public function distribusiKembali(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'kondisi_kembali_id');
    }

    public function isSistem(): bool
    {
        return in_array($this->kondisi, self::SISTEM, true);
    }

    /** True when any of the five foreign keys points at this row (soft-deleted barang included). */
    public function isInUse(): bool
    {
        return $this->barangs()->withTrashed()->exists()
            || $this->riwayatSebelum()->exists()
            || $this->riwayatSesudah()->exists()
            || $this->distribusiSerah()->exists()
            || $this->distribusiKembali()->exists();
    }
}
