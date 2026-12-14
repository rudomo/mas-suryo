<?php

namespace App\Services\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\BastFileLog;
use App\Models\Kondisi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Berkas BAST bertanda tangan (storage privat, nama acak di folder bast/).
 *
 * - Draft/terunggah: unggah menggantikan berkas lama, yang dihapus dari disk tanpa log.
 * - Selesai: hanya unggah ulang, dengan alasan; berkas lama tetap di disk dan dicatat di
 *   bast_file_logs (hanya admin yang boleh mengunduhnya).
 * - Berkas lama dihapus dari disk hanya sesudah transaksi berhasil (afterCommit).
 */
class BastFileService
{
    public const DISK = 'local';

    public const FOLDER = 'bast';

    public function __construct(
        private readonly SuratKehilanganService $kehilangan,
        private readonly PenarikanService $penarikan,
    ) {
    }

    /**
     * Mengunggah berkas. $selesai = true menyelesaikan BAST sekaligus (hanya dari draft/terunggah).
     * $nomorUrut (hanya surat kehilangan yang belum selesai) mengisi nomor surat dalam transaksi yang
     * sama; surat kehilangan tidak bisa diselesaikan selama belum bernomor.
     * Bila gagal (termasuk diblokir karena ada perangkat bukan Baik), tidak ada yang tersimpan.
     *
     * @throws DistribusiException
     */
    public function unggah(Bast $bast, User $oleh, UploadedFile $file, ?string $alasan = null, bool $selesai = false, mixed $nomorSurat = null): Bast
    {
        $pathBaru = null;

        try {
            return DB::transaction(function () use ($bast, $oleh, $file, $alasan, $selesai, $nomorSurat, &$pathBaru): Bast {
                $bast = $this->kunci($bast);
                $sudahSelesai = $bast->sudahSelesai();

                if ($sudahSelesai) {
                    if ($selesai) {
                        throw new DistribusiException('BAST ini sudah selesai.');
                    }

                    $alasan = $this->bersihkan($alasan);

                    if ($alasan === null) {
                        throw new DistribusiException('Alasan penggantian berkas wajib diisi.');
                    }
                } else {
                    $this->kehilangan->isiNomor($bast, $nomorSurat);

                    if ($selesai) {
                        $this->pastikanBisaSelesai($bast);
                        $this->kehilangan->tutup($bast);
                        $this->penarikan->tutup($bast);
                    }
                }

                $pathBaru = Storage::disk(self::DISK)->putFile(self::FOLDER, $file);

                if ($pathBaru === false) {
                    $pathBaru = null;

                    throw new DistribusiException('Berkas gagal disimpan. Coba lagi.');
                }

                if ($sudahSelesai) {
                    BastFileLog::create([
                        'bast_id' => $bast->id,
                        'user_id' => $oleh->id,
                        'alasan' => $alasan,
                        'file_path' => $bast->file_path,
                        'file_nama' => $bast->file_nama,
                        'file_mime' => $bast->file_mime,
                        'file_ukuran' => $bast->file_ukuran,
                    ]);
                } elseif ($bast->file_path !== null) {
                    $this->hapusDiskSetelahCommit($bast->file_path);
                }

                $bast->fill([
                    'file_path' => $pathBaru,
                    'file_nama' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'file_mime' => $file->getMimeType(),
                    'file_ukuran' => $file->getSize(),
                ]);

                if ($selesai) {
                    $this->kehilangan->tutup($bast);
                    $bast->forceFill(['closed_at' => now(), 'closed_by' => $oleh->id]);
                }

                $bast->save();

                return $bast;
            });
        } catch (Throwable $e) {
            if ($pathBaru !== null) {
                Storage::disk(self::DISK)->delete($pathBaru);
            }

            throw $e;
        }
    }

    /**
     * Menghapus berkas dari BAST terunggah (kembali menjadi draft). Berkasnya dihapus dari disk.
     *
     * @throws DistribusiException
     */
    public function hapusBerkas(Bast $bast): Bast
    {
        return DB::transaction(function () use ($bast): Bast {
            $bast = $this->kunci($bast);

            if ($bast->sudahSelesai()) {
                throw new DistribusiException('BAST yang sudah selesai hanya dapat diganti berkasnya, tidak dihapus.');
            }

            if ($bast->status() !== StatusBast::Terunggah) {
                throw new DistribusiException('BAST ini belum memiliki berkas.');
            }

            $this->hapusBerkasDraft($bast);

            return $bast;
        });
    }

    /**
     * Menyelesaikan BAST terunggah. Penyerahan diblokir selama ada perangkat yang bukan Baik.
     *
     * @throws DistribusiException
     */
    public function selesaikan(Bast $bast, User $oleh): Bast
    {
        return DB::transaction(function () use ($bast, $oleh): Bast {
            $bast = $this->kunci($bast);

            if ($bast->sudahSelesai()) {
                throw new DistribusiException('BAST ini sudah selesai.');
            }

            if ($bast->status() === StatusBast::Draft) {
                throw new DistribusiException('Unggah berkas bertanda tangan lebih dulu.');
            }

            $this->pastikanBisaSelesai($bast);
            $this->kehilangan->tutup($bast);
            $this->penarikan->tutup($bast);

            $bast->forceFill(['closed_at' => now(), 'closed_by' => $oleh->id])->save();

            return $bast;
        });
    }

    /**
     * Perangkat penyerahan yang kondisinya sekarang bukan Baik. Penarikan dikecualikan.
     *
     * @return list<array{barang_id: int, nama: string, serial: ?string, kode: ?string, kondisi: ?string}>
     */
    public function perangkatBukanBaik(Bast $bast): array
    {
        if ($bast->tipe !== TipeBast::Penyerahan) {
            return [];
        }

        return Barang::withTrashed()
            ->with('kondisi:id,kondisi')
            ->whereIn('id', $bast->distribusiSerah()->pluck('barang_id'))
            ->orderBy('nama')
            ->get()
            ->filter(fn (Barang $b): bool => $b->kondisi?->kondisi !== Kondisi::BAIK)
            ->map(fn (Barang $b): array => [
                'barang_id' => $b->id,
                'nama' => $b->nama,
                'serial' => $b->serial,
                'kode' => $b->kode,
                'kondisi' => $b->kondisi?->kondisi,
            ])
            ->values()
            ->all();
    }

    /**
     * Dipakai service lain di dalam transaksinya: data BAST draft/terunggah berubah, jadi
     * berkas yang sudah diunggah tidak lagi cocok dan dihapus (disk tanpa log).
     * $bast harus model yang baru dikunci.
     */
    public function hapusBerkasDraft(Bast $bast): void
    {
        if ($bast->file_path === null) {
            return;
        }

        $path = $bast->file_path;

        $bast->update([
            'file_path' => null,
            'file_nama' => null,
            'file_mime' => null,
            'file_ukuran' => null,
        ]);

        $this->hapusDiskSetelahCommit($path);
    }

    /** Menghapus berkas dari disk hanya setelah transaksi berhasil (rollback tidak kehilangan berkas). */
    public function hapusDiskSetelahCommit(?string $path): void
    {
        if ($path === null) {
            return;
        }

        DB::afterCommit(function () use ($path): void {
            Storage::disk(self::DISK)->delete($path);
        });
    }

    /**
     * @throws BastBelumBisaSelesaiException
     */
    private function pastikanBisaSelesai(Bast $bast): void
    {
        $bermasalah = $this->perangkatBukanBaik($bast);

        if ($bermasalah !== []) {
            throw new BastBelumBisaSelesaiException($bermasalah);
        }
    }

    /** @throws DistribusiException */
    private function kunci(Bast $bast): Bast
    {
        $segar = Bast::query()->lockForUpdate()->find($bast->id);

        if (! $segar) {
            throw new DistribusiException('BAST tidak ditemukan.');
        }

        return $segar;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
