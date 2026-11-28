<?php

namespace App\Models;

use App\Enums\TipeStok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokMutasi extends Model
{
    protected $fillable = [
        'barang_habis_pakai_id', 'tipe', 'jumlah', 'tanggal',
        'user_id', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeStok::class,
            'jumlah' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function barangHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BarangHabisPakai::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
