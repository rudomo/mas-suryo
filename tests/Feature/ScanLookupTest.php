<?php

use App\Models\Barang;
use App\Models\BarangHabisPakai;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\KategoriBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->teknisi = User::factory()->create();
    $this->teknisi->assignRole('teknisi');
});

function kondisi(string $nama): Kondisi
{
    return Kondisi::query()->firstOrCreate(['kondisi' => $nama]);
}

function perangkat(array $atribut = []): Barang
{
    $kategori = KategoriBarang::query()->firstOrCreate(['nama' => 'Router'], ['tipe' => 'non_consumable']);

    return Barang::query()->create([
        'kategori_barang_id' => $kategori->id,
        'nama' => 'Router Uji',
        'kode' => 'KODE-001',
        'serial' => 'SN-ABC',
        'kondisi_id' => kondisi(Kondisi::BAIK)->id,
        ...$atribut,
    ]);
}

/** Puts the device at a perangkat daerah through a draft penyerahan BAST. */
function pasang(Barang $barang, User $petugas): DistribusiBarang
{
    $pd = PerangkatDaerah::query()->create(['nama' => 'Dinas Uji']);
    $pic = Pic::query()->create(['perangkat_daerah_id' => $pd->id, 'user_id' => User::factory()->create()->id]);
    $bast = Bast::query()->create([
        'tipe' => 'penyerahan',
        'nomor_bast' => 'BAST/1',
        'perangkat_daerah_id' => $pd->id,
        'pic_id' => $pic->id,
        'user_id' => $petugas->id,
        'tanggal' => '2026-12-12',
    ]);

    $barang->update(['perangkat_daerah_id' => $pd->id]);

    return DistribusiBarang::query()->create([
        'barang_id' => $barang->id,
        'perangkat_daerah_id' => $pd->id,
        'bast_serah_id' => $bast->id,
        'tanggal_serah' => '2026-12-12',
        'lokasi_penempatan' => 'Ruang server',
        'kondisi_serah_id' => $barang->kondisi_id,
        'aktif' => 1,
    ]);
}

function cek(User $user, string $kode)
{
    return test()->actingAs($user)->getJson(route('scan.lookup', ['kode' => $kode]));
}

/** @return array<string, string> */
function baris($response): array
{
    return collect($response->json('rows'))->pluck('value', 'label')->all();
}

test('a device that was never installed is in gudang', function () {
    perangkat(['lokasi' => 'Rak A']);

    $response = cek($this->teknisi, ' kode-001 ')->assertOk()->assertJsonPath('status', 'gudang');

    expect(baris($response))->toMatchArray(['Lokasi simpan' => 'Rak A', 'Riwayat' => 'Belum pernah dipasang']);
});

test('a returned device says where it was last installed', function () {
    $barang = perangkat();
    $stay = pasang($barang, $this->teknisi);
    $stay->update(['aktif' => null, 'bast_kembali_id' => $stay->bast_serah_id, 'tanggal_kembali' => '2026-12-20', 'kondisi_kembali_id' => $barang->kondisi_id]);
    $barang->update(['perangkat_daerah_id' => null]);

    $response = cek($this->teknisi, 'KODE-001')->assertJsonPath('status', 'gudang');

    expect(baris($response)['Riwayat'])->toBe('Terakhir di Dinas Uji, kembali 20 Des 2026');
});

test('an installed device is found by serial number with a link to it', function () {
    $stay = pasang(perangkat(), $this->teknisi);

    $response = cek($this->teknisi, 'sn-abc')->assertJsonPath('status', 'terpasang');

    expect(baris($response))->toMatchArray([
        'Perangkat daerah' => 'Dinas Uji',
        'Lokasi instalasi' => 'Ruang server',
        'Sejak' => '12 Des 2026',
        'BAST' => 'BAST/1 (Draft)',
    ]);
    expect($response->json('links.0.url'))->toBe(route('distribusi.terpasang.index', ['stay' => $stay->id]));
});

test('a missing device shows where and when it was lost', function () {
    $barang = perangkat(['kondisi_id' => kondisi(Kondisi::HILANG)->id]);
    BarangHilang::query()->create([
        'barang_id' => $barang->id,
        'kondisi_sebelum_id' => kondisi(Kondisi::BAIK)->id,
        'tanggal_hilang' => '2026-12-18',
        'dicatat_by' => $this->teknisi->id,
        'aktif' => 1,
    ]);

    $response = cek($this->teknisi, 'KODE-001')->assertJsonPath('status', 'hilang');

    expect(baris($response))->toMatchArray(['Hilang di' => 'Gudang', 'Tanggal hilang' => '18 Des 2026']);
});

test('a rusak total device is reported as such', function () {
    perangkat(['kondisi_id' => kondisi(Kondisi::RUSAK_TOTAL)->id]);

    cek($this->teknisi, 'KODE-001')->assertJsonPath('status', 'rusak_total');
});

test('a deleted device is still found', function () {
    perangkat()->delete();

    cek($this->teknisi, 'KODE-001')->assertJsonPath('status', 'dihapus');
});

test('a consumable shows its stock', function () {
    $kategori = KategoriBarang::query()->create(['nama' => 'Konektor', 'tipe' => 'consumable']);
    BarangHabisPakai::query()->create([
        'kode' => 'HP-1', 'kategori_barang_id' => $kategori->id, 'nama' => 'RJ45',
        'satuan' => 'Pack', 'minimal' => 5, 'jumlah' => 3,
    ]);

    $response = cek($this->teknisi, 'HP-1')->assertJsonPath('status', 'habis_pakai');

    expect(baris($response))->toMatchArray(['Stok' => '3 Pack (Menipis)', 'Stok minimal' => '5 Pack']);
});

test('an unknown code is not found', function () {
    cek($this->teknisi, 'TIDAK-ADA')->assertOk()->assertJsonPath('status', 'tidak_ditemukan');
});

test('an empty code is rejected', function () {
    cek($this->teknisi, '   ')->assertUnprocessable();
});

test('a user without view permission is refused', function () {
    cek(User::factory()->create(), 'KODE-001')->assertForbidden();
});

test('a PIC-only user cannot use the lookup', function () {
    $pic = User::factory()->create();
    $pic->assignRole('pic');

    $this->actingAs($pic)->get(route('scan.lookup', ['kode' => 'KODE-001']))->assertRedirect(route('pic_portal.index'));
});

test('devices stay hidden from someone who may only view consumables', function () {
    perangkat();
    $user = User::factory()->create();
    $user->givePermissionTo('habis_pakai.view');

    cek($user, 'KODE-001')->assertJsonPath('status', 'tidak_ditemukan');
});
