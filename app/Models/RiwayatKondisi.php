<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log perubahan kondisi. Hanya ditambah, tidak pernah diubah atau dihapus. */
class RiwayatKondisi extends Model
{
    protected $fillable = [
        'barang_id', 'perangkat_daerah_id', 'user_id',
        'kondisi_sebelum_id', 'kondisi_sesudah_id',
        'tanggal_perubahan', 'distribusi_barang_id', 'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_perubahan' => 'datetime'];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    /** Lokasi saat perubahan; null berarti di gudang. */
    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kondisiSebelum(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_sebelum_id');
    }

    public function kondisiSesudah(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_sesudah_id');
    }

    public function distribusiBarang(): BelongsTo
    {
        return $this->belongsTo(DistribusiBarang::class);
    }
}
