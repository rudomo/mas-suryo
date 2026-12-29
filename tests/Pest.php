<?php

use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\KategoriBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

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
