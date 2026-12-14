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
 * Pola terdiri dari token saja; pemisah (kolom pemisah, bawaan titik) disisipkan
 * otomatis di antara token:
 *   {t:teks}  teks tetap (huruf, angka, titik, garis miring, strip, garis bawah)
 *   {n}       nomor urut tanpa nol di depan            7 -> 7
 *   {n:5}     nomor urut, nol di depan sampai 5 digit (1..12)   7 -> 00007
 *   {Y}       tahun 4 digit saat kode diterbitkan
 *   {s}       kode_surat Perangkat Daerah (hanya untuk format nomor surat kehilangan)
 * Contoh: {t:405.18}{n:5}{Y} -> 405.18.00001.2026
 *
 * Format aset (label) aktif = 1 dan nomornya dicatat di tabel kodes.
 * Format BAST aktif = NULL, dicari lewat nama, dan nomor_awal-nya adalah penghitung
 * langsung (nomor berikutnya); tahun mencatat tahun penghitung itu berlaku dan dipakai
 * untuk mengulang dari 1 setiap pergantian tahun.
 */
class KodeFormat extends Model
{
    /** Panjang maksimum kode (sama dengan kolom barangs.kode). */
    public const MAX_PANJANG = 50;
    /** Nama baris format nomor BAST (aktif = NULL; dicari lewat nama, bukan id). */
    public const NAMA_BAST = 'Kode Format Bast';
    /**
     * Nama baris format nomor surat kehilangan (aktif = NULL). Tidak ada penghitung: nomor urut
     * diketik orang pada surat. Token {s} = kode_surat Perangkat Daerah; hanya sah di format ini.
     * Contoh: {t:000.1.7.3}{t:KH}{n}{s}{Y} -> 000.1.7.3/KH/12/408.52/2026
     */
    public const NAMA_KEHILANGAN = 'Kode Format Kehilangan';

    protected $fillable = ['nama', 'pola', 'pemisah', 'nomor_awal', 'tahun', 'aktif'];

    protected function casts(): array
    {
        return [
            'nomor_awal' => 'integer',
            'tahun' => 'integer',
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

    /** Ubah pola menjadi kode untuk nomor dan tanggal tertentu ($kodeSurat untuk token {s}). */
    public function render(int $nomor, ?\DateTimeInterface $tanggal = null, ?string $kodeSurat = null): string
    {
        return static::renderPola($this->pola, $nomor, $tanggal, $this->pemisah ?? '.', $kodeSurat);
    }

    public static function renderPola(
        string $pola,
        int $nomor,
        ?\DateTimeInterface $tanggal = null,
        string $pemisah = '.',
        ?string $kodeSurat = null,
    ): string {
        $tanggal ??= new \DateTimeImmutable();

        preg_match_all('/\{([^{}]+)\}/', $pola, $cocok);

        $bagian = array_map(fn (string $isi): string => match (true) {
            $isi === 'Y' => $tanggal->format('Y'),
            $isi === 's' => (string) $kodeSurat,
            $isi === 'n' => (string) $nomor,
            str_starts_with($isi, 'n:') => str_pad((string) $nomor, (int) substr($isi, 2), '0', STR_PAD_LEFT),
            str_starts_with($isi, 't:') => substr($isi, 2),
            default => '',
        }, $cocok[1]);

        return implode($pemisah, $bagian);
    }

    /**
     * Validasi pola. Mengembalikan daftar pesan kesalahan (kosong = valid).
     * Pakai saat menyimpan format (mis. di Form Request).
     *
     * $denganKodeSurat = true untuk format nomor surat: token {s} wajib ada tepat satu kali.
     * Untuk format lain (label) token {s} ditolak.
     *
     * @return list<string>
     */
    public static function polaErrors(string $pola, bool $denganKodeSurat = false): array
    {
        if (! preg_match('/^(?:\{[^{}]+\})+$/', $pola)) {
            return ['Pola hanya boleh berisi token, misalnya {t:405.18}{n:5}{Y}.'];
        }

        preg_match_all('/\{([^{}]+)\}/', $pola, $cocok);

        $errors = [];
        $jumlahNomor = 0;
        $jumlahSurat = 0;

        foreach ($cocok[1] as $isi) {
            if (preg_match('/^n(?::(\d{1,2}))?$/', $isi, $n)) {
                $jumlahNomor++;

                if (isset($n[1]) && ((int) $n[1] < 1 || (int) $n[1] > 12)) {
                    $errors[] = 'Lebar {n:angka} harus antara 1 dan 12 digit.';
                }
            } elseif (preg_match('/^t:(.+)$/', $isi, $t)) {
                if (! preg_match('/^[A-Za-z0-9._\/-]+$/', $t[1])) {
                    $errors[] = 'Teks tetap {t:...} hanya boleh berisi huruf, angka, titik, garis miring, strip, dan garis bawah.';
                }
            } elseif ($isi === 's') {
                if ($denganKodeSurat) {
                    $jumlahSurat++;
                } else {
                    $errors[] = 'Token {s} hanya untuk format nomor surat.';
                }
            } elseif ($isi !== 'Y') {
                $errors[] = 'Token tidak dikenal. Gunakan {t:teks}, {n}, {n:5}, atau {Y}.';
            }
        }

        if ($jumlahNomor !== 1) {
            $errors[] = 'Pola harus memuat tepat satu token nomor urut {n} atau {n:5}.';
        }

        if ($denganKodeSurat && $jumlahSurat !== 1) {
            $errors[] = 'Pola nomor surat harus memuat tepat satu token {s}.';
        }

        if ($errors === [] && ! $denganKodeSurat && strlen(static::renderPola($pola, 4294967295)) > self::MAX_PANJANG) {
            $errors[] = 'Kode terlalu panjang (maksimum '.self::MAX_PANJANG.' karakter).';
        }

        return array_values(array_unique($errors));
    }
}
