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
     * Kunci $data: tempat, catatan, tanggal, pic_id, nomor_urut (kosong = kembali "belum bernomor"),
     * dan data kejadian tanggal_hilang, tempat_kejadian, kronologi (satu nilai untuk semua perangkat).
     * Hanya kunci yang dikirim yang diubah.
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

        // Data kejadian: satu nilai untuk semua perangkat pada surat.
        $kejadian = [];

        foreach (['tanggal_hilang', 'tempat_kejadian', 'kronologi'] as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $kejadian[$kolom] = $this->bersihkan($data[$kolom]);
            }
        }

        if (array_key_exists('tanggal_hilang', $kejadian)) {
            if ($kejadian['tanggal_hilang'] === null) {
                throw new DistribusiException('Tanggal kejadian wajib diisi.');
            }

            $kejadian['tanggal_hilang'] = Carbon::parse($kejadian['tanggal_hilang'])->toDateString();
        }

        if (array_key_exists('tempat_kejadian', $kejadian)) {
            if ($kejadian['tempat_kejadian'] === null) {
                throw new DistribusiException('Tempat kejadian wajib diisi.');
            }

            if (mb_strlen($kejadian['tempat_kejadian']) > 200) {
                throw new DistribusiException('Tempat kejadian maksimal 200 karakter.');
            }
        }

        $baris = $bast->hilangs()->orderBy('id')->lockForUpdate()->get();

        if (array_key_exists('tanggal_hilang', $kejadian) || array_key_exists('tanggal', $data)) {
            $hilang = $kejadian['tanggal_hilang']
                ?? $baris->max(fn (BarangHilang $b): string => $b->tanggal_hilang->toDateString());

            if ($hilang !== null && $hilang > $tanggal) {
                throw new DistribusiException('Tanggal kejadian tidak boleh setelah tanggal surat.');
            }
        }

        if (array_key_exists('tanggal_hilang', $kejadian)) {
            if ($kejadian['tanggal_hilang'] > Carbon::today()->toDateString()) {
                throw new DistribusiException('Tanggal kejadian tidak boleh di masa depan.');
            }

            $serahTerakhir = $bast->distribusiHilang()->max('tanggal_serah');

            if ($serahTerakhir !== null && $kejadian['tanggal_hilang'] < Carbon::parse($serahTerakhir)->toDateString()) {
                throw new DistribusiException(
                    'Tanggal kejadian tidak boleh sebelum tanggal serah perangkat ('
                    .Carbon::parse($serahTerakhir)->format('d-m-Y').').',
                );
            }
        }

        // Nomor surat: diketik orang. Kosong = kembali "belum bernomor". Ganti tahun surat = susun ulang.
        $urutBaru = array_key_exists('nomor_urut', $data);
        $urut = $urutBaru ? $this->nomorSurat->urut($data['nomor_urut']) : $bast->nomor_urut;

        if ($urutBaru && $urut === null) {
            if (! $bast->nomor_sementara) {
                $nilai['nomor_bast'] = $this->nomorSurat->sementara();
            }

            $nilai['nomor_urut'] = null;
            $nilai['nomor_sementara'] = true;
        } elseif ($urut !== null && ($urutBaru || array_key_exists('tanggal', $data))) {
            $pd = PerangkatDaerah::withTrashed()->findOrFail($bast->perangkat_daerah_id);
            $nomor = $this->nomorSurat->susun($pd, $urut, $tanggal);

            if ($nomor !== $bast->nomor_bast) {
                $this->nomorSurat->pastikanBelumDipakai($nomor, $bast->id);
            }

            $nilai['nomor_urut'] = $urut;
            $nilai['nomor_sementara'] = false;
            $nilai['nomor_bast'] = $nomor;
        }

        $bast->update($nilai);

        $berubah = array_diff(
            array_keys($bast->getChanges()),
            ['nomor_urut', 'nomor_sementara', 'nomor_bast', 'updated_at'],
        ) !== [];

        if ($kejadian !== [] && $this->kejadianBerubah($baris, $kejadian)) {
            $bast->hilangs()->update($kejadian);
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
                    'tempat_kejadian' => $hilang->tempat_kejadian,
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
     * Mengisi nomor surat dari nomor urut yang diketik (dipakai dialog unggah). Kosong = tidak
     * mengubah apa pun. Hanya mengisi atribut model; pemanggil yang menyimpan. Untuk tipe lain: tidak ada.
     *
     * @throws DistribusiException
     */
    public function isiNomor(Bast $bast, mixed $nilai): void
    {
        if ($bast->tipe !== TipeBast::Kehilangan) {
            return;
        }

        $urut = $this->nomorSurat->urut($nilai);

        if ($urut === null) {
            return;
        }

        $pd = PerangkatDaerah::withTrashed()->findOrFail($bast->perangkat_daerah_id);
        $nomor = $this->nomorSurat->susun($pd, $urut, $bast->tanggal);

        if ($nomor !== $bast->nomor_bast) {
            $this->nomorSurat->pastikanBelumDipakai($nomor, $bast->id);
        }

        $bast->fill(['nomor_urut' => $urut, 'nomor_sementara' => false, 'nomor_bast' => $nomor]);
    }

    /**
     * Menyelesaikan surat kehilangan: wajib sudah bernomor; stay tiap perangkat ditutup
     * (bast_kembali_id, tanggal_kembali = tanggal surat, kondisi_kembali = Hilang) dan barangnya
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
        $tanggal = $bast->tanggal->toDateString();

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
            } elseif ($tanggal < $stay->tanggal_serah->toDateString()) {
                $masalah[] = "{$nama}: tanggal surat tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}).";
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        foreach ($hilangs as $hilang) {
            $stays[$hilang->distribusi_barang_id]->update([
                'bast_kembali_id' => $bast->id,
                'tanggal_kembali' => $tanggal,
                'kondisi_kembali_id' => $kondisiHilang->id,
                'aktif' => null,
            ]);

            $barangs[$hilang->barang_id]->update(['perangkat_daerah_id' => null]);
        }
    }

    /** @param  \Illuminate\Support\Collection<int, BarangHilang>  $baris */
    private function kejadianBerubah($baris, array $kejadian): bool
    {
        return $baris->contains(function (BarangHilang $b) use ($kejadian): bool {
            foreach ($kejadian as $kolom => $isi) {
                $lama = $kolom === 'tanggal_hilang' ? $b->tanggal_hilang?->toDateString() : $b->{$kolom};

                if ($lama !== $isi) {
                    return true;
                }
            }

            return false;
        });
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
