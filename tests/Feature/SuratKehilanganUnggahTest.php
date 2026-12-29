<?php

use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\Kondisi;
use App\Models\User;
use App\Services\Distribusi\BastFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a kehilangan letter can be uploaded and finished in one step', function () {
    Storage::fake('local');
    $petugas = User::factory()->create();
    $barang = perangkat();
    $stay = pasang($barang, $petugas);
    $barang->update(['kondisi_id' => kondisi(Kondisi::HILANG)->id]);

    $surat = Bast::query()->create([
        ...$stay->bastSerah->only(['perangkat_daerah_id', 'pic_id', 'user_id']),
        'tipe' => 'kehilangan',
        'nomor_bast' => 'SURAT/1',
        'tanggal' => '2026-12-20',
    ]);
    BarangHilang::query()->create([
        'barang_id' => $barang->id,
        'bast_id' => $surat->id,
        'distribusi_barang_id' => $stay->id,
        'perangkat_daerah_id' => $stay->perangkat_daerah_id,
        'kondisi_sebelum_id' => kondisi(Kondisi::BAIK)->id,
        'tanggal_hilang' => '2026-12-18',
        'dicatat_by' => $petugas->id,
        'aktif' => 1,
    ]);

    app(BastFileService::class)->unggah($surat, $petugas, UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'), null, true);

    expect($surat->refresh()->sudahSelesai())->toBeTrue()
        ->and($stay->refresh()->aktif)->toBeNull()
        ->and($barang->refresh()->perangkat_daerah_id)->toBeNull();
    Storage::disk('local')->assertExists($surat->file_path);
});
