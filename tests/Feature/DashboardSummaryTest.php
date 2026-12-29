<?php

use App\Models\BarangHabisPakai;
use App\Models\BarangHilang;
use App\Models\KategoriBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->teknisi = User::factory()->create();
    $this->teknisi->assignRole('teknisi');
});

test('cards and charts count devices the way their pages list them', function () {
    pasang(perangkat(), $this->teknisi);
    perangkat(['kode' => 'K-2', 'serial' => null]);
    perangkat(['kode' => 'K-3', 'serial' => null, 'kondisi_id' => kondisi(Kondisi::RUSAK_TOTAL)->id]);
    perangkat(['kode' => 'K-4', 'serial' => null])->delete();
    // Marked as being at a PD but without a penyerahan: not on Perangkat Terpasang, so not counted as installed.
    $yatim = perangkat(['kode' => 'K-5', 'serial' => null]);
    $yatim->update(['perangkat_daerah_id' => PerangkatDaerah::query()->value('id')]);

    $this->actingAs($this->teknisi)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('kartu.total', 4)
        ->where('kartu.gudang', 1)
        ->where('kartu.terpasang', ['jumlah' => 1, 'pd' => 1])
        ->where('kondisi', [['nama' => 'Baik', 'jumlah' => 3], ['nama' => 'Rusak Total', 'jumlah' => 1]])
        ->where('kategori', [['nama' => 'Router', 'terpasang' => 1, 'gudang' => 1]]));
});

test('needs attention lists unfinished BAST, missing devices and low stock', function () {
    pasang(perangkat(), $this->teknisi);
    BarangHilang::query()->create([
        'barang_id' => perangkat(['kode' => 'K-2', 'serial' => null])->id,
        'kondisi_sebelum_id' => kondisi(Kondisi::BAIK)->id,
        'tanggal_hilang' => '2026-12-18',
        'dicatat_by' => $this->teknisi->id,
        'aktif' => 1,
    ]);
    $kategori = KategoriBarang::query()->create(['nama' => 'Konektor', 'tipe' => 'consumable']);
    foreach (['Menipis' => 3, 'Aman' => 30] as $nama => $jumlah) {
        BarangHabisPakai::query()->create([
            'kategori_barang_id' => $kategori->id, 'nama' => $nama, 'satuan' => 'Pack', 'minimal' => 5, 'jumlah' => $jumlah,
        ]);
    }

    $this->actingAs($this->teknisi)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('perhatian.bast.total', 1)
        ->where('perhatian.bast.items.0.judul', 'BAST BAST/1')
        ->where('perhatian.hilang.total', 1)
        ->where('perhatian.stok.total', 1)
        ->where('perhatian.stok.items.0.judul', 'Menipis'));
});

test('a user without permissions gets no figures', function () {
    perangkat();

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('kartu', ['total' => null, 'gudang' => null, 'terpasang' => null])
        ->where('kondisi', null)
        ->where('kategori', null)
        ->where('perhatian', ['bast' => null, 'hilang' => null, 'stok' => null]));
});
