<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Pola kode yang bisa diubah. Mengubah pola hanya berpengaruh ke kode berikutnya;
 * kode yang sudah dicetak tetap tersimpan apa adanya di tabel kodes.
 *
 * Token pola:
 *   {SEQ}    nomor urut tanpa nol di depan      7    -> 7
 *   {SEQ:n}  nomor urut, nol di depan sampai n digit (n = 1..12)   {SEQ:3} -> 007
 *   {YYYY}   tahun 4 digit   {YY} tahun 2 digit   {MM} bulan 2 digit
 * Teks lain boleh: huruf, angka, titik, garis miring, strip, garis bawah.
 */
class KodeFormat extends Model
{
    /** Panjang maksimum kode (sama dengan kolom barangs.kode). */
    public const MAX_PANJANG = 50;

    protected $fillable = ['nama', 'pola', 'nomor_awal', 'aktif'];

    protected function casts(): array
    {
        return [
            'nomor_awal' => 'integer',
            'aktif' => 'integer',
        ];
    }

    public function kodes(): HasMany
    {
        return $this->hasMany(Kode::class);
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', 1);
    }

    /** Format yang sedang dipakai untuk cetak (null jika belum ada). */
    public static function yangAktif(): ?self
    {
        return static::query()->aktif()->first();
    }

    /** Jadikan format ini satu-satunya yang aktif. */
    public function jadikanAktif(): void
    {
        DB::transaction(function () {
            static::query()->where('aktif', 1)->update(['aktif' => null]);
            $this->forceFill(['aktif' => 1])->save();
        });
    }

    /** Nomor terakhir yang sudah terbit untuk format ini (null jika belum ada). */
    public function nomorTerakhir(): ?int
    {
        $terakhir = $this->kodes()->max('nomor');

        return $terakhir === null ? null : (int) $terakhir;
    }

    /**
     * Nomor berikutnya, hanya untuk PRATINJAU. Saat benar-benar menerbitkan kode,
     * hitung ulang di dalam transaksi setelah mengunci baris format ini (lockForUpdate).
     */
    public function nomorBerikutnya(): int
    {
        $terakhir = $this->nomorTerakhir();

        return max($this->nomor_awal, $terakhir === null ? $this->nomor_awal : $terakhir + 1);
    }

    /** Contoh kode yang akan terbit berikutnya. */
    public function contoh(): string
    {
        return $this->render($this->nomorBerikutnya());
    }

    /** Ubah pola menjadi kode untuk nomor dan tanggal tertentu. */
    public function render(int $nomor, ?\DateTimeInterface $tanggal = null): string
    {
        return static::renderPola($this->pola, $nomor, $tanggal);
    }

    public static function renderPola(string $pola, int $nomor, ?\DateTimeInterface $tanggal = null): string
    {
        $tanggal ??= new \DateTimeImmutable();

        return (string) preg_replace_callback(
            '/\{(SEQ(?::(\d{1,2}))?|YYYY|YY|MM)\}/',
            function (array $m) use ($nomor, $tanggal): string {
                return match (true) {
                    str_starts_with($m[1], 'SEQ') => isset($m[2])
                        ? str_pad((string) $nomor, (int) $m[2], '0', STR_PAD_LEFT)
                        : (string) $nomor,
                    $m[1] === 'YYYY' => $tanggal->format('Y'),
                    $m[1] === 'YY' => $tanggal->format('y'),
                    default => $tanggal->format('m'),
                };
            },
            $pola,
        );
    }

    /**
     * Validasi pola. Mengembalikan daftar pesan kesalahan (kosong = valid).
     * Pakai saat menyimpan format (mis. di Form Request).
     *
     * @return list<string>
     */
    public static function polaErrors(string $pola): array
    {
        $errors = [];
        $token = '/\{(?:SEQ(?::(\d{1,2}))?|YYYY|YY|MM)\}/';

        $jumlahSeq = preg_match_all('/\{SEQ(?::\d{1,2})?\}/', $pola, $seq);
        if ($jumlahSeq !== 1) {
            $errors[] = 'Pola harus memuat tepat satu token {SEQ} atau {SEQ:n}.';
        }

        foreach ($seq[0] as $s) {
            if (preg_match('/:(\d+)/', $s, $n) && ((int) $n[1] < 1 || (int) $n[1] > 12)) {
                $errors[] = 'Lebar {SEQ:n} harus antara 1 dan 12 digit.';
            }
        }

        $sisa = preg_replace($token, '', $pola);
        if (preg_match('/[{}]/', $sisa)) {
            $errors[] = 'Token tidak dikenal. Gunakan {SEQ}, {SEQ:n}, {YYYY}, {YY}, atau {MM}.';
        } elseif (! preg_match('/^[A-Za-z0-9._\/-]*$/', $sisa)) {
            $errors[] = 'Teks tetap hanya boleh berisi huruf, angka, titik, garis miring, strip, dan garis bawah.';
        }

        if ($errors === [] && strlen(static::renderPola($pola, 4294967295)) > self::MAX_PANJANG) {
            $errors[] = 'Kode terlalu panjang (maksimum '.self::MAX_PANJANG.' karakter).';
        }

        return $errors;
    }
}
