<?php

namespace App\Services\Distribusi;

use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\PerangkatDaerah;
use Illuminate\Support\Carbon;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Surat kehilangan dalam format Word (.docx), dibuat dari resources/templates/kehilangan_template.docx.
 *
 * Dibuat langsung saat diminta dan tidak disimpan di disk. Satu surat = satu perangkat. Nilai yang
 * kosong dicetak "-". PIC dan nama Perangkat Daerah diambil dari salinan di surat (snapshot); alamat,
 * website, email dan telepon dari data Perangkat Daerah saat ini.
 */
class SuratKehilanganDokumen
{
    /** Jumlah spasi pengganti urutan pada nomor surat yang belum diketik. */
    private const SPASI_URUTAN_KOSONG = 6;

    public function __construct(private readonly NomorSuratKehilangan $nomorSurat)
    {
    }

    /**
     * @return array{path: string, nama: string} path berkas sementara (hapus setelah dikirim) dan nama unduhan
     *
     * @throws DistribusiException
     */
    public function buat(Bast $bast): array
    {
        $template = $this->pathTemplate();

        if (! is_file($template)) {
            throw new DistribusiException('Template surat kehilangan tidak ditemukan.');
        }

        $daftar = $bast->hilangs()->with(['barang', 'distribusiBarang'])->get();

        if ($daftar->count() > 1) {
            throw new DistribusiException('Surat ini berisi lebih dari satu perangkat.');
        }

        /** @var BarangHilang|null $hilang */
        $hilang = $daftar->first();

        if ($hilang === null) {
            throw new DistribusiException('Surat ini belum berisi perangkat.');
        }

        $pd = PerangkatDaerah::withTrashed()->find($bast->perangkat_daerah_id);

        return [
            'path' => $this->isiTemplate($template, $this->data($bast, $hilang, $pd)),
            'nama' => $this->namaBerkas($hilang, $pd),
        ];
    }

    protected function pathTemplate(): string
    {
        return resource_path('templates/kehilangan_template.docx');
    }

    /**
     * Mengisi 16 penanda di template. Spasi di dalam nilai dirapikan (satu baris), kecuali nomor surat.
     *
     * @return array<string, string>
     */
    private function data(Bast $bast, BarangHilang $hilang, ?PerangkatDaerah $pd): array
    {
        $barang = $hilang->barang;
        $tanggalHilang = Carbon::parse($hilang->tanggal_hilang)->locale('id');

        return [
            'nomor_surat' => $this->nomor($bast, $pd),
            'tempat' => $this->teks($bast->tempat),
            'tanggal_surat' => $this->teks(Carbon::parse($bast->tanggal)->locale('id')->translatedFormat('j F Y')),
            'hari_hilang' => $this->teks($tanggalHilang->translatedFormat('l')),
            'tanggal_hilang' => $this->teks($tanggalHilang->translatedFormat('j F Y')),
            'perangkat_daerah' => $this->teks($bast->perangkat_daerah_nama ?: $pd?->nama),
            'alamat_perangkat_daerah' => $this->teks($pd?->alamat),
            'website_perangkat_daerah' => $this->teks($pd?->website),
            'email_perangkat_daerah' => $this->teks($pd?->email),
            'telepon_perangkat_daerah' => $this->teks($pd?->telepon),
            'pic_nama' => $this->teks($bast->pihak_dua_nama),
            'pic_nip' => $this->teks($bast->pihak_dua_nip),
            'barang_nama' => $this->teks($barang?->nama),
            'barang_sn' => $this->teks($barang?->serial),
            'barang_kode' => $this->teks($barang?->kode),
            'barang_lokasi' => $this->teks($hilang->distribusiBarang?->lokasi_penempatan),
        ];
    }

    /** Nomor asli bila sudah diketik; bila belum, format nomor dengan bagian urutan dikosongkan. */
    private function nomor(Bast $bast, ?PerangkatDaerah $pd): string
    {
        $nomor = trim((string) $bast->nomorTampil());

        if ($nomor !== '') {
            return $nomor;
        }

        $bagian = filled($pd?->kode_surat) ? $this->nomorSurat->bagian($pd->kode_surat) : null;

        if ($bagian === null) {
            return '-';
        }

        return $bagian['awalan']
            .str_repeat(' ', self::SPASI_URUTAN_KOSONG)
            .str_replace('{tahun}', Carbon::parse($bast->tanggal)->format('Y'), $bagian['akhiran']);
    }

    private function teks(mixed $nilai): string
    {
        $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $nilai));

        return $teks === '' ? '-' : $teks;
    }

    /**
     * Isi template dengan $data lalu simpan ke berkas sementara. Karakter XML (& < >) di nilai
     * di-escape oleh PhpWord selama output escaping menyala.
     *
     * @param  array<string, string>  $data
     */
    protected function isiTemplate(string $template, array $data): string
    {
        $sebelumnya = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);

        try {
            $proses = new TemplateProcessor($template);

            foreach ($data as $kunci => $nilai) {
                $proses->setValue($kunci, $nilai);
            }

            $tujuan = tempnam(sys_get_temp_dir(), 'skh');
            $proses->saveAs($tujuan);

            return $tujuan;
        } finally {
            Settings::setOutputEscapingEnabled($sebelumnya);
        }
    }

    /** Surat Kehilangan - <kode PD atau nama PD> - <tanggal hilang Y-m-d>.docx, aman untuk Windows. */
    private function namaBerkas(BarangHilang $hilang, ?PerangkatDaerah $pd): string
    {
        $pdBagian = filled($pd?->kode_perangkat_daerah) ? $pd->kode_perangkat_daerah : ($pd?->nama ?? 'Perangkat Daerah');
        $nama = 'Surat Kehilangan - '.$pdBagian.' - '.Carbon::parse($hilang->tanggal_hilang)->format('Y-m-d');
        $nama = trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $nama));
        $nama = trim((string) preg_replace('/\s+/u', ' ', $nama), " .");

        return $nama.'.docx';
    }
}
