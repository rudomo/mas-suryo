<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Berkas BAST lama yang diganti setelah BAST selesai. Hanya ditambah, tidak pernah diubah
 * atau dihapus. file_path tidak pernah dikirim ke frontend; berkasnya hanya bisa diunduh admin.
 */
class BastFileLog extends Model
{
    protected $fillable = [
        'bast_id', 'user_id', 'alasan',
        'file_path', 'file_nama', 'file_mime', 'file_ukuran',
    ];

    protected function casts(): array
    {
        return [
            'file_ukuran' => 'integer',
        ];
    }

    public function bast(): BelongsTo
    {
        return $this->belongsTo(Bast::class);
    }

    /** Petugas yang mengganti berkas. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
