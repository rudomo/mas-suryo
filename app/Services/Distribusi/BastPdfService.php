<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\PerangkatDaerah;
use Illuminate\Support\Carbon;

/**
 * Data untuk PDF BAST penyerahan dan penarikan (view pdf.bast). Tidak disimpan; dibuat saat diminta.
 *
 * Susunan tetap untuk kedua tipe: Pihak Kesatu (petugas Kominfo) di kanan, Pihak Kedua (PIC) di kiri.
 * Yang berbeda hanya kalimat dan sebutan "Yang Menyerahkan" / "Yang Menerima".
 */
class BastPdfService
{
    /**
     * @return array<string, mixed>
     *
     * @throws DistribusiException
     */
    public function data(Bast $bast): array
    {
        if (! in_array($bast->tipe, [TipeBast::Penyerahan, TipeBast::Penarikan], true)) {
            throw new DistribusiException('PDF hanya tersedia untuk BAST penyerahan dan penarikan.');
        }

        $penarikan = $bast->tipe === TipeBast::Penarikan;
        $penerbit = $this->penerbit();
        $pd = PerangkatDaerah::withTrashed()->find($bast->perangkat_daerah_id);
        $namaPd = $this->teks($bast->perangkat_daerah_nama ?: $pd?->nama);
        $tanggal = Carbon::parse($bast->tanggal)->locale('id')->translatedFormat('j F Y');
        $teks = (array) config('bast.teks.' . ($penarikan ? 'penarikan' : 'penyerahan'));

        return [
            'judul' => $penarikan
                ? 'Berita Acara Penarikan Peralatan Jaringan'
                : 'Berita Acara Serah Terima Peralatan Jaringan',
            'nomor' => $this->teks($bast->nomor_bast),
            'tanggal' => $tanggal,
            'kota' => (string) config('bast.kota'),
            'namaPd' => $namaPd,
            'kop' => $this->kop($penerbit),
            'pihakSatu' => [
                'nama' => $this->teks($bast->pihak_satu_nama),
                'nip' => $this->teks($bast->pihak_satu_nip),
                'instansi' => $this->teks($penerbit['nama']),
            ],
            'pihakDua' => [
                'nama' => $this->teks($bast->pihak_dua_nama),
                'nip' => $this->teks($bast->pihak_dua_nip),
                'instansi' => $namaPd,
            ],
            // Penyerahan: petugas menyerahkan, PIC menerima. Penarikan: kebalikannya.
            'perananSatu' => $penarikan ? 'Yang Menerima' : 'Yang Menyerahkan',
            'perananDua' => $penarikan ? 'Yang Menyerahkan' : 'Yang Menerima',
            'penarikan' => $penarikan,
            'catatan' => $this->teks($bast->catatan, null),
            'baris' => $this->baris($bast, $penarikan),
            'pembuka' => (string) ($teks['pembuka'] ?? ''),
            'penutup' => (string) ($teks['penutup'] ?? ''),
        ];
    }

    /** Penyerahan - <PD> - <tanggal Y-m-d>.pdf, aman untuk Windows. */
    public function namaBerkas(Bast $bast): string
    {
        $pd = PerangkatDaerah::withTrashed()->find($bast->perangkat_daerah_id);
        $jenis = $bast->tipe === TipeBast::Penarikan ? 'Penarikan' : 'Penyerahan';
        $pdBagian = filled($pd?->kode_perangkat_daerah) ? $pd->kode_perangkat_daerah : ($bast->perangkat_daerah_nama ?: 'Perangkat Daerah');
        $nama = 'BAST '.$jenis.' - '.$pdBagian.' - '.Carbon::parse($bast->tanggal)->format('Y-m-d');
        $nama = trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $nama));
        $nama = trim((string) preg_replace('/\s+/u', ' ', $nama), ' .');

        return $nama.'.pdf';
    }

    /**
     * @return array{nama: string, alamat: ?string, telepon: ?string, website: ?string, email: ?string}
     *
     * @throws DistribusiException
     */
    private function penerbit(): array
    {
        $nama = (string) config('bast.penerbit');

        $pd = PerangkatDaerah::query()->get()
            ->first(fn (PerangkatDaerah $p): bool => PerangkatDaerah::namesMatch($p->nama, $nama));

        if ($pd === null) {
            throw new DistribusiException('Data Perangkat Daerah penerbit BAST ('.$nama.') tidak ditemukan.');
        }

        return [
            'nama' => $pd->nama,
            'alamat' => $this->teks($pd->alamat, null),
            'telepon' => $this->teks($pd->telepon, null),
            'website' => $this->teks($pd->website, null),
            'email' => $this->teks($pd->email, null),
        ];
    }
    /**
     * @param  array{nama: string, alamat: ?string, telepon: ?string, website: ?string, email: ?string}  $p
     * @return array{nama: string, alamat: ?string, telepon: ?string, website: ?string, email: ?string, logo: ?string}
     */
    private function kop(array $p): array
    {
        $logo = public_path('images/logo.png');

        return [
            'nama' => $p['nama'],
            'alamat' => $p['alamat'],
            'telepon' => $p['telepon'],
            'website' => $p['website'],
            'email' => $p['email'],
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ];
    }

    /**
     * Baris perangkat. Penyerahan: kondisi saat diserahkan; penarikan: kondisi saat ditarik.
     *
     * @return list<array<string, string>>
     */
    private function baris(Bast $bast, bool $penarikan): array
    {
        return $bast->lines()
            ->with([
                'barang' => fn ($q) => $q->withTrashed()->with('kategoriBarang', 'kondisi'),
                'kondisiSerah',
                'kondisiKembali',
            ])
            ->orderBy('id')
            ->get()
            ->map(function (DistribusiBarang $stay) use ($penarikan): array {
                $barang = $stay->barang;
                // A penarikan that is not Selesai yet has no kondisi_kembali: the device's current kondisi is shown.
                $kondisi = $penarikan ? ($stay->kondisiKembali ?? $barang?->kondisi) : $stay->kondisiSerah;

                return [
                    'kode' => (string) $this->teks($barang?->kode),
                    'nama' => (string) $this->teks($barang?->nama),
                    'kategori' => (string) $this->teks($barang?->kategoriBarang?->nama),
                    'tahun' => (string) $this->teks($barang?->tahun),
                    'serial' => (string) $this->teks($barang?->serial),
                    'lokasi' => (string) $this->teks($stay->lokasi_penempatan),
                    'kondisi' => (string) $this->teks($kondisi?->kondisi),
                ];
            })
            ->all();
    }

    private function teks(mixed $nilai, ?string $kosong = '-'): ?string
    {
        $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $nilai));

        return $teks === '' ? $kosong : $teks;
    }
}
