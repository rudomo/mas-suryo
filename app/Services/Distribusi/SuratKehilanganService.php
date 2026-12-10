<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\PerubahanPerangkat;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Siklus hidup surat kehilangan (BAST tipe kehilangan) selain pembuatannya (lihat HilangService):
 * mengubah draft, menghapus draft, mengisi nomor surat, dan menutup stay saat surat selesai.
 *
 * Semua method dipanggil DI DALAM transaksi service lain (BastDraftService, BastFileService) dengan
 * $bast yang sudah dikunci, jadi tidak membuka transaksi sendiri. Tidak ada ketergantungan ke
 * service lain selain NomorSuratKehilangan, supaya tidak melingkar. Penghapusan berkas diserahkan
 * ke pemanggil.
 *
 * Urutan kunci: BAST, lalu baris barang_hilangs, lalu stay, lalu barang.
 */
class SuratKehilanganService
{
    /** Catatan baris riwayat_kondisis penyeimbang saat surat kehilangan draft dihapus. */
    public const CATATAN_HAPUS_SURAT = 'Surat kehilangan dihapus';

    /** Kolom teks surat yang boleh diedit saat draft (null = boleh kosong). */
    private const KOLOM_TEKS = [
        'tempat' => null,
        'catatan' => null,
    ];

    public function __construct(private readonly NomorSuratKehilangan $nomorSurat)
    {
    }

    /**
     * Mengubah surat draft/terunggah. Tidak ada Pihak Kesatu. Stay perangkat tidak disentuh (tanggal
     * kembali baru terisi saat surat selesai).
     *
     * Kunci $data: tempat, catatan, tanggal (tanggal surat), pic_id, nomor_urut (kosong = kembali
     * "belum bernomor") dan tanggal_hilang (satu nilai untuk semua perangkat). Hanya kunci yang
     * dikirim yang diubah. Lokasi dan kronologi adalah data tiap perangkat (diisi saat dilaporkan)
     * dan tidak diubah lewat surat.
     *
     * @param  array<string, mixed>  $data
     * @return bool true bila ada perubahan selain nomor surat (berkas yang sudah diunggah tidak lagi
     *              cocok dan harus dihapus pemanggil); mengubah nomor saja mengembalikan false
     *
     * @throws DistribusiException
     */
    public function perbarui(Bast $bast, array $data): bool
    {
        $nilai = [];

        if (isset($data['pic_id'])) {
            $ganti = (int) $data['pic_id'] !== (int) $bast->pic_id;
            // PIC yang sudah non-aktif (soft delete) tidak ditemukan.
            $pic = Pic::query()->with('user')->find($data['pic_id']);

            if ($ganti && (! $pic || (int) $pic->perangkat_daerah_id !== (int) $bast->perangkat_daerah_id)) {
                throw new DistribusiException('PIC tidak aktif atau bukan PIC dari perangkat daerah surat ini.');
            }

            // PIC yang sudah ada di surat boleh sudah dinonaktifkan; salinan lama dipertahankan.
            if ($pic) {
                $nilai['pic_id'] = $pic->id;
                $nilai['pihak_dua_nama'] = $pic->user->name;
                $nilai['pihak_dua_nip'] = $pic->nip ?: $pic->user->nip;
                $nilai['pihak_dua_jabatan'] = $pic->jabatan ?: $pic->user->jabatan;
            }
        }

        foreach (self::KOLOM_TEKS as $kolom => $wajib) {
            if (! array_key_exists($kolom, $data)) {
                continue;
            }

            $nilai[$kolom] = $this->bersihkan($data[$kolom]);

            if ($wajib !== null && $nilai[$kolom] === null) {
                throw new DistribusiException("{$wajib} wajib diisi.");
            }
        }

        $tanggal = array_key_exists('tanggal', $data)
            ? Carbon::parse($data['tanggal'])->toDateString()
            : $bast->tanggal->toDateString();

        if (array_key_exists('tanggal', $data)) {
            $nilai['tanggal'] = $tanggal;
        }

        // Tanggal kehilangan: satu nilai untuk semua perangkat pada surat.
        $tanggalHilang = null;

        if (array_key_exists('tanggal_hilang', $data)) {
            $mentah = $this->bersihkan($data['tanggal_hilang']);

            if ($mentah === null) {
                throw new DistribusiException('Tanggal kejadian wajib diisi.');
            }

            $tanggalHilang = Carbon::parse($mentah)->toDateString();
        }

        $baris = $bast->hilangs()->orderBy('id')->lockForUpdate()->get();

        if ($tanggalHilang !== null || array_key_exists('tanggal', $data)) {
            $hilang = $tanggalHilang
                ?? $baris->max(fn (BarangHilang $b): string => $b->tanggal_hilang->toDateString());

            if ($hilang !== null && $hilang > $tanggal) {
                throw new DistribusiException('Tanggal kejadian tidak boleh setelah tanggal surat.');
            }
        }

        if ($tanggalHilang !== null) {
            if ($tanggalHilang > Carbon::today()->toDateString()) {
                throw new DistribusiException('Tanggal kejadian tidak boleh di masa depan.');
            }

            $serahTerakhir = $bast->distribusiHilang()->max('tanggal_serah');

            if ($serahTerakhir !== null && $tanggalHilang < Carbon::parse($serahTerakhir)->toDateString()) {
                throw new DistribusiException(
                    'Tanggal kejadian tidak boleh sebelum tanggal serah perangkat ('
                    .Carbon::parse($serahTerakhir)->format('d-m-Y').').',
                );
            }
        }

        // Nomor surat: diketik apa adanya. Kosong = kembali "belum bernomor" (nomor sementara S-xxxxx).
        // Selama belum bernomor, tahun pada nomor sementara mengikuti tanggal surat.
        $nomorDikirim = array_key_exists('nomor_surat', $data);
        $nomorKetik = $nomorDikirim ? $this->nomorSurat->bersihkan($data['nomor_surat']) : null;

        if ($nomorKetik !== null) {
            if ($nomorKetik !== $bast->nomor_bast) {
                $this->nomorSurat->pastikanBelumDipakai($nomorKetik, $bast->id);
            }

            $nilai['nomor_bast'] = $nomorKetik;
            $nilai['nomor_sementara'] = false;
        } elseif ($nomorDikirim && ! $bast->nomor_sementara) {
            // Nomor dikosongkan: surat kembali belum bernomor, dengan nomor sementara yang baru.
            $pd = PerangkatDaerah::withTrashed()->findOrFail($bast->perangkat_daerah_id);

            $nilai['nomor_bast'] = $this->nomorSurat->sementara($pd, $tanggal);
            $nilai['nomor_sementara'] = true;
        } elseif ($bast->nomor_sementara && array_key_exists('tanggal', $data)) {
            // Tetap belum bernomor: urutannya dipertahankan, tahunnya mengikuti tanggal surat.
            $pd = PerangkatDaerah::withTrashed()->findOrFail($bast->perangkat_daerah_id);
            $baru = $this->nomorSurat->sementara($pd, $tanggal, $this->nomorSurat->urutSementara($bast->nomor_bast));

            if ($baru !== $bast->nomor_bast) {
                $nilai['nomor_bast'] = $baru;
            }
        }

        $bast->update($nilai);

        $berubah = array_diff(
            array_keys($bast->getChanges()),
            ['nomor_sementara', 'nomor_bast', 'updated_at'],
        ) !== [];

        if ($tanggalHilang !== null
            && $baris->contains(fn (BarangHilang $b): bool => $b->tanggal_hilang->toDateString() !== $tanggalHilang)) {
            $bast->hilangs()->update(['tanggal_hilang' => $tanggalHilang]);
            $berubah = true;
        }

        return $berubah;
    }

    /**
     * Menghapus surat draft/terunggah: tiap perangkat kembali ke kondisi sebelum dilaporkan hilang
     * (satu baris riwayat penyeimbang), baris hilangnya dihapus, jejaknya satu baris
     * perubahan_perangkats per perangkat. Stay tidak berubah (belum pernah ditutup).
     * Ditolak bila ada perangkat yang kondisinya sudah berubah.
     *
     * @return string|null path berkas yang harus dihapus dari disk sesudah commit
     *
     * @throws DistribusiException
     */
    public function hapus(Bast $bast, User $oleh, ?string $alasan): ?string
    {
        $hilangs = $bast->hilangs()->orderBy('id')->lockForUpdate()->get();
        $stays = DistribusiBarang::query()
            ->whereIn('id', $hilangs->pluck('distribusi_barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $barangs = Barang::withTrashed()
            ->whereIn('id', $hilangs->pluck('barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $kondisiHilang = Kondisi::query()->where('kondisi', Kondisi::HILANG)->firstOrFail();

        $masalah = [];

        foreach ($hilangs as $hilang) {
            $barang = $barangs[$hilang->barang_id] ?? null;
            $nama = $this->namaBarang($barang, (int) $hilang->barang_id);

            if (! $barang || ! isset($stays[$hilang->distribusi_barang_id])) {
                $masalah[] = "{$nama} tidak ditemukan.";
            } elseif ((int) $barang->kondisi_id !== (int) $kondisiHilang->id) {
                $masalah[] = "{$nama} kondisinya sudah berubah sejak dilaporkan hilang.";
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        foreach ($hilangs as $hilang) {
            $stay = $stays[$hilang->distribusi_barang_id];
            $barang = $barangs[$hilang->barang_id];

            PerubahanPerangkat::create([
                'jenis' => PerubahanPerangkat::HAPUS_BAST,
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'bast_id' => $bast->id,
                'nomor_bast' => $bast->nomor_bast,
                'distribusi_barang_id' => $stay->id,
                'sebelum' => [
                    'lokasi_penempatan' => $stay->lokasi_penempatan,
                    'long_lat' => $stay->long_lat,
                    'catatan' => $stay->catatan,
                    'tanggal_serah' => $stay->tanggal_serah?->toDateString(),
                    'tanggal_hilang' => $hilang->tanggal_hilang?->toDateString(),
                    'lokasi' => $hilang->lokasi,
                    'kronologi' => $hilang->kronologi,
                ],
                'sesudah' => null,
                'catatan' => $alasan,
            ]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'kondisi_sebelum_id' => $kondisiHilang->id,
                'kondisi_sesudah_id' => $hilang->kondisi_sebelum_id,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => $stay->id,
                'catatan' => self::CATATAN_HAPUS_SURAT,
            ]);

            $barang->update(['kondisi_id' => $hilang->kondisi_sebelum_id]);
        }

        $path = $bast->file_path;

        $bast->hilangs()->delete();
        $bast->delete();

        return $path;
    }

    /**
     * Mengisi nomor surat dari nomor lengkap yang diketik (dipakai dialog unggah). Kosong = tidak
     * mengubah apa pun. Hanya mengisi atribut model; pemanggil yang menyimpan. Untuk tipe lain: tidak ada.
     *
     * @throws DistribusiException
     */
    public function isiNomor(Bast $bast, mixed $nilai): void
    {
        if ($bast->tipe !== TipeBast::Kehilangan) {
            return;
        }

        $nomor = $this->nomorSurat->bersihkan($nilai);

        if ($nomor === null) {
            return;
        }

        if ($nomor !== $bast->nomor_bast) {
            $this->nomorSurat->pastikanBelumDipakai($nomor, $bast->id);
        }

        $bast->fill(['nomor_sementara' => false, 'nomor_bast' => $nomor]);
    }
    /**
     * Menyelesaikan surat kehilangan: wajib sudah bernomor; stay tiap perangkat ditutup
     * (bast_kembali_id, tanggal_kembali = tanggal kehilangan, kondisi_kembali = Hilang) dan barangnya
     * dilepas dari perangkat daerah. Sesudah itu perangkat hanya muncul di Log > Barang Hilang.
     * Tidak ada pemeriksaan "semua Baik" (itu untuk penyerahan). Untuk tipe lain: tidak ada.
     * Dipanggil sebelum closed_at diisi.
     *
     * @throws DistribusiException
     */
    public function tutup(Bast $bast): void
    {
        if ($bast->tipe !== TipeBast::Kehilangan) {
            return;
        }

        if ($bast->nomor_sementara) {
            throw new DistribusiException('Nomor surat belum diisi. Isi nomor surat lebih dulu sebelum menyelesaikan.');
        }

        $hilangs = $bast->hilangs()->orderBy('id')->lockForUpdate()->get();

        if ($hilangs->isEmpty()) {
            throw new DistribusiException('Surat kehilangan ini tidak memiliki perangkat.');
        }

        $stays = DistribusiBarang::query()
            ->whereIn('id', $hilangs->pluck('distribusi_barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $barangs = Barang::withTrashed()
            ->whereIn('id', $hilangs->pluck('barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $kondisiHilang = Kondisi::query()->where('kondisi', Kondisi::HILANG)->firstOrFail();

        $masalah = [];

        foreach ($hilangs as $hilang) {
            $stay = $stays[$hilang->distribusi_barang_id] ?? null;
            $barang = $barangs[$hilang->barang_id] ?? null;
            $nama = $this->namaBarang($barang, (int) $hilang->barang_id);

            if (! $stay || ! $barang) {
                $masalah[] = "{$nama} tidak ditemukan.";
            } elseif (! $stay->isAktif()) {
                $masalah[] = "{$nama} tidak lagi terpasang.";
            } elseif ((int) $barang->kondisi_id !== (int) $kondisiHilang->id) {
                $masalah[] = "{$nama} kondisinya sudah berubah sejak dilaporkan hilang.";
            } elseif ($hilang->tanggal_hilang->toDateString() < $stay->tanggal_serah->toDateString()) {
                $masalah[] = "{$nama}: tanggal kejadian tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}).";
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        foreach ($hilangs as $hilang) {
            $stays[$hilang->distribusi_barang_id]->update([
                'bast_kembali_id' => $bast->id,
                'tanggal_kembali' => $hilang->tanggal_hilang->toDateString(),
                'kondisi_kembali_id' => $kondisiHilang->id,
                'aktif' => null,
            ]);

            $barangs[$hilang->barang_id]->update(['perangkat_daerah_id' => null]);
        }
    }

    private function namaBarang(?Barang $barang, int $barangId): string
    {
        return $barang
            ? $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')'
            : 'Perangkat ID '.$barangId;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
