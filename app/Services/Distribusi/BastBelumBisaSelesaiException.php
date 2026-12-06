<?php

namespace App\Services\Distribusi;

/**
 * BAST penyerahan belum bisa diselesaikan karena ada perangkat yang bukan berkondisi Baik.
 * Pesannya aman ditampilkan; daftar perangkatnya dibawa untuk dialog "Lihat Perangkat".
 */
class BastBelumBisaSelesaiException extends DistribusiException
{
    /**
     * @param  list<array{barang_id: int, nama: string, serial: ?string, kode: ?string, kondisi: ?string}>  $perangkat
     */
    public function __construct(public readonly array $perangkat)
    {
        $baris = array_map(function (array $p): string {
            $penanda = $p['kode'] ?: $p['serial'];

            return '- '.$p['nama'].($penanda ? ' ('.$penanda.')' : '').': '.($p['kondisi'] ?? '-');
        }, $perangkat);

        parent::__construct(implode("\n", [
            'BAST tidak dapat diselesaikan karena perangkat berikut belum berkondisi Baik:',
            ...$baris,
        ]));
    }
}
