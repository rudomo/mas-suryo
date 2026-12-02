<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PicInvite extends Model
{
    public const DEFAULT_DAYS = 3;

    protected $fillable = [
        'key_hash', 'perangkat_daerah_id', 'valid_until', 'used_at',
        'result', 'revoked_at', 'pic_id', 'created_by',
    ];

    protected $hidden = ['key_hash'];

    protected function casts(): array
    {
        return [
            'valid_until' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function makeKey(): string
    {
        return Str::random(48);
    }

    public static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }

    public static function findByKey(string $key): ?self
    {
        return static::where('key_hash', static::hashKey($key))->first();
    }

    /** aktif | kedaluwarsa | disetujui | ditolak | dicabut */
    public function status(): string
    {
        if ($this->revoked_at) {
            return 'dicabut';
        }
        if ($this->used_at) {
            return $this->result === 'accepted' ? 'disetujui' : 'ditolak';
        }
        if ($this->valid_until->isPast()) {
            return 'kedaluwarsa';
        }

        return 'aktif';
    }

    public function isUsable(): bool
    {
        return $this->status() === 'aktif';
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(Pic::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
