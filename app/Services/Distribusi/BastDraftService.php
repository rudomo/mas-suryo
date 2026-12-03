<?php

namespace App\Services\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BastDraftService
{
    /** Kolom teks yang boleh diedit saat draft; nilainya nama tampil bila wajib diisi (null = boleh kosong). */
    private const KOLOM_TEKS = [
        'pihak_satu_nama' => 'Nama Pihak Kesatu',
        'pihak_satu_nip' => null,
        'pihak_satu_jabatan' => null,
        'pihak_dua_nama' => 'Nama Pihak Kedua',
        'pihak_dua_nip' => null,
        'pihak_dua_jabatan' => null,
        'perangkat_daerah_nama' => 'Nama perangkat daerah',
        'tempat' => null,
        'catatan' => null,
    ];

    /**
     * Mengubah BAST draft. Hanya kunci yang dikirim yang diubah. Kunci yang dikenal:
     * kolom teks di atas, tanggal, pic_id (PIC lain di PD yang sama; snapshot Pihak Kedua
     * diisi ulang dan pihak_dua_* pada panggilan yang sama diabaikan), serta untuk
     * penyerahan: lokasi_penempatan dan long_lat (berlaku untuk semua barang di BAST).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function perbarui(Bast $bast, array $data): Bast
    {
        return DB::transaction(function () use ($bast, $data): Bast {
            $bast = $this->kunciDraft($bast);
            $nilai = [];

            $gantiPic = isset($data['pic_id']) && (int) $data['pic_id'] !== (int) $bast->pic_id;

            if ($gantiPic) {
                $pic = Pic::query()->with('user')->find($data['pic_id']);

                if (! $pic || (int) $pic->perangkat_daerah_id !== (int) $bast->perangkat_daerah_id) {
                    throw new DistribusiException('PIC tidak aktif atau bukan PIC dari perangkat daerah BAST ini.');
                }

                $nilai['pic_id'] = $pic->id;
                $nilai['pihak_dua_nama'] = $pic->user->name;
                $nilai['pihak_dua_nip'] = $pic->nip ?: $pic->user->nip;
                $nilai['pihak_dua_jabatan'] = $pic->jabatan ?: $pic->user->jabatan;
            }

            foreach (self::KOLOM_TEKS as $kolom => $wajib) {
                if (! array_key_exists($kolom, $data) || ($gantiPic && str_starts_with($kolom, 'pihak_dua_'))) {
                    continue;
                }

                $nilai[$kolom] = $this->bersihkan($data[$kolom]);

                if ($wajib !== null && $nilai[$kolom] === null) {
                    throw new DistribusiException("{$wajib} wajib diisi.");
                }
            }

            if (array_key_exists('tanggal', $data)) {
                $nilai['tanggal'] = Carbon::parse($data['tanggal'])->toDateString();
            }

            $bast->update($nilai);

            // Data yang menempel pada baris barang di dokumen ini.
            $stay = [];

            if (isset($nilai['tanggal'])) {
                $stay[$bast->tipe === TipeBast::Penarikan ? 'tanggal_kembali' : 'tanggal_serah'] = $nilai['tanggal'];
            }

            if ($bast->tipe === TipeBast::Penyerahan) {
                if (array_key_exists('lokasi_penempatan', $data)) {
                    $stay['lokasi_penempatan'] = Str::limit($this->bersihkan($data['lokasi_penempatan']) ?? '-', 200, '');
                }

                if (array_key_exists('long_lat', $data)) {
                    $stay['long_lat'] = $this->bersihkan($data['long_lat']);
                }
            }

            if ($stay !== []) {
                $bast->lines()->update($stay);
            }

            return $bast;
        });
    }

    /**
     * Menghapus BAST draft penyerahan: baris barangnya dihapus dan barangnya kembali ke gudang.
     *
     * @throws DistribusiException
     */
    public function hapus(Bast $bast): void
    {
        DB::transaction(function () use ($bast): void {
            $bast = $this->kunciDraft($bast);

            if ($bast->tipe !== TipeBast::Penyerahan) {
                throw new DistribusiException('Penghapusan draft BAST penarikan belum tersedia.');
            }

            $stays = $bast->distribusiSerah()->lockForUpdate()->get();

            if ($stays->contains(fn (DistribusiBarang $stay): bool => $stay->bast_kembali_id !== null)) {
                throw new DistribusiException('BAST ini tidak dapat dihapus karena sebagian barangnya sudah ditarik lewat BAST penarikan.');
            }

            if (RiwayatKondisi::query()->whereIn('distribusi_barang_id', $stays->pluck('id'))->exists()) {
                throw new DistribusiException('BAST ini tidak dapat dihapus karena sudah ada riwayat kondisi yang tercatat pada barangnya.');
            }

            Barang::withTrashed()
                ->whereIn('id', $stays->pluck('barang_id'))
                ->update(['perangkat_daerah_id' => null]);

            $bast->distribusiSerah()->delete();
            $bast->delete();
        });
    }

    /**
     * Mengunci baris BAST dan membaca ulang statusnya, supaya unggah atau tutup yang terjadi
     * bersamaan tidak terlewat.
     *
     * @throws DistribusiException
     */
    private function kunciDraft(Bast $bast): Bast
    {
        $segar = Bast::query()->lockForUpdate()->find($bast->id);

        if (! $segar) {
            throw new DistribusiException('BAST tidak ditemukan.');
        }

        if ($segar->status() === StatusBast::Terunggah) {
            throw new DistribusiException('BAST sudah memiliki berkas bertanda tangan. Hapus berkas itu lebih dulu untuk mengubah atau menghapus BAST.');
        }

        if ($segar->status() === StatusBast::Ditutup) {
            throw new DistribusiException('BAST yang sudah ditutup tidak dapat diubah atau dihapus.');
        }

        return $segar;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
