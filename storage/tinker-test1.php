<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();


use App\Http\Controllers\Distribusi\BastController;
use App\Http\Requests\Distribusi\BastUpdateRequest;
use App\Http\Requests\Distribusi\PasangRequest;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use App\Services\Distribusi\BastDraftService;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\PenyerahanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

$lulus = 0;
$gagal = 0;

$cek = function (string $nama, bool $benar) use (&$lulus, &$gagal): void {
    $benar ? $lulus++ : $gagal++;
    echo ($benar ? '  OK     ' : '  GAGAL  ').$nama.PHP_EOL;
};

// The action must throw a DistribusiException whose message contains $potongan.
$harusDitolak = function (string $nama, Closure $aksi, string $potongan) use ($cek): void {
    try {
        $aksi();
        $cek($nama.' (tidak ditolak!)', false);
    } catch (DistribusiException $e) {
        $cek($nama.' -> "'.$e->getMessage().'"', str_contains($e->getMessage(), $potongan));
    }
};

// Runs BastUpdateRequest's rules against a payload, as if $bast were the route's {bast}.
$validasi = function (Bast $bast, array $data) {
    $req = BastUpdateRequest::create('/', 'PATCH', $data);
    $req->setRouteResolver(fn () => new class ($bast) {
        public function __construct(private Bast $bast)
        {
        }

        public function parameter($key, $default = null)
        {
            return $this->bast;
        }
    });

    return Validator::make($data, $req->rules(), $req->messages(), $req->attributes());
};

DB::beginTransaction();

try {
    /* ---------- setup ---------- */
    $petugas = User::permission('distribusi.create')->first();
    $pic = Pic::with('user')->first();

    if (! $petugas || ! $pic) {
        throw new RuntimeException('Butuh minimal 1 petugas (distribusi.create) dan 1 PIC.');
    }

    $pdId = $pic->perangkat_daerah_id;
    $userLain = User::where('id', '!=', $pic->user_id)->first();

    // A second PIC in the same PD, and a PIC from another PD (created inside the rollback if missing).
    $pic2 = Pic::where('perangkat_daerah_id', $pdId)->where('id', '!=', $pic->id)->first()
        ?? Pic::create(['perangkat_daerah_id' => $pdId, 'user_id' => $userLain->id, 'jabatan' => 'Uji']);
    $pic2->load('user');

    $picAsing = Pic::where('perangkat_daerah_id', '!=', $pdId)->first()
        ?? Pic::create([
            'perangkat_daerah_id' => PerangkatDaerah::where('id', '!=', $pdId)->value('id'),
            'user_id' => $userLain->id,
            'jabatan' => 'Uji',
        ]);

    $barangIds = Barang::query()
        ->diGudang()
        ->whereHas('kondisi', fn ($k) => $k->where('kondisi', Kondisi::BAIK))
        ->whereDoesntHave('distribusiAktif')
        ->orderBy('id')
        ->limit(3)
        ->pluck('id')
        ->all();

    if (count($barangIds) < 3) {
        throw new RuntimeException('Butuh minimal 3 barang di gudang dengan kondisi Baik dan belum terpasang.');
    }

    $penyerahan = app(PenyerahanService::class);
    $draft = app(BastDraftService::class);
    $ctl = app(BastController::class);

    /* ---------- 1. pemasangan: catatan masuk ke BAST ---------- */
    echo PHP_EOL.'1. Pemasangan'.PHP_EOL;

    $bast = $penyerahan->buat($petugas, [
        'perangkat_daerah_id' => $pdId,
        'pic_id' => $pic->id,
        'barang_ids' => array_slice($barangIds, 0, 2),
        'tanggal' => '2026-12-01',
        'lokasi_penempatan' => 'Ruang Uji',
        'tempat' => 'Ponorogo',
        'catatan' => 'catatan uji',
        'long_lat' => '111.462014,-7.868512',
    ]);

    $cek('BAST berstatus draft dan bisa diubah', $bast->bisaDiubah());
    $cek('catatan pemasangan tersimpan di BAST', $bast->catatan === 'catatan uji');
    $cek('catatan di baris barang (distribusi_barangs) kosong', $bast->distribusiSerah()->whereNotNull('catatan')->doesntExist());

    /* ---------- 2. edit ---------- */
    echo PHP_EOL.'2. Edit draft'.PHP_EOL;

    $bast = $draft->perbarui($bast, [
        'tempat' => 'Madiun',
        'tanggal' => '2026-12-02',
        'catatan' => 'catatan baru',
        'pihak_satu_jabatan' => 'Kepala Seksi',
    ]);
    $cek('tempat, catatan, jabatan Pihak Kesatu berubah', $bast->tempat === 'Madiun' && $bast->catatan === 'catatan baru' && $bast->pihak_satu_jabatan === 'Kepala Seksi');
    $cek('tanggal BAST dan tanggal_serah semua barang ikut berubah', $bast->tanggal->toDateString() === '2026-12-02' && $bast->distribusiSerah()->where('tanggal_serah', '!=', '2026-12-02')->doesntExist());

    $bast = $draft->perbarui($bast, ['catatan' => '   ']);
    $cek('catatan kosong menjadi NULL', $bast->catatan === null);

    $bast = $draft->perbarui($bast, ['lokasi_penempatan' => 'Ruang Server', 'long_lat' => '111.5,-7.9']);
    $cek('lokasi dan koordinat berubah di semua barang', $bast->distribusiSerah()->where('lokasi_penempatan', 'Ruang Server')->where('long_lat', '111.5,-7.9')->count() === 2);
    $cek('catatan barang tetap kosong setelah edit', $bast->distribusiSerah()->whereNotNull('catatan')->doesntExist());

    $bast = $draft->perbarui($bast, ['pic_id' => $pic2->id, 'pihak_dua_nama' => 'Harus Diabaikan']);
    $cek('PIC berganti', (int) $bast->pic_id === (int) $pic2->id);
    $cek('Pihak Kedua diisi ulang dari PIC baru (input pihak_dua_* diabaikan)', $bast->pihak_dua_nama === $pic2->user->name);

    $harusDitolak('PIC dari PD lain ditolak', fn () => $draft->perbarui($bast, ['pic_id' => $picAsing->id]), 'bukan PIC');
    $harusDitolak('Nama Pihak Kesatu kosong ditolak', fn () => $draft->perbarui($bast, ['pihak_satu_nama' => '']), 'wajib diisi');

    /* ---------- 3. validasi request ---------- */
    echo PHP_EOL.'3. BastUpdateRequest'.PHP_EOL;

    $bast->refresh();
    $dasar = [
        'tanggal' => '2026-12-03',
        'tempat' => 'Ponorogo',
        'catatan' => null,
        'pihak_satu_nama' => 'Petugas Uji',
        'pihak_satu_nip' => null,
        'pihak_satu_jabatan' => null,
        'pic_id' => $bast->pic_id,
        'pihak_dua_nama' => 'PIC Uji',
        'pihak_dua_nip' => null,
        'pihak_dua_jabatan' => null,
        'lokasi_penempatan' => 'Ruang Server',
        'long_lat' => '-7.868512, 111.462014',
    ];

    $cek('payload valid lolos', $validasi($bast, $dasar)->passes());
    $cek('koordinat salah ditolak', $validasi($bast, [...$dasar, 'long_lat' => 'abc'])->fails());
    $cek('koordinat kosong boleh', $validasi($bast, [...$dasar, 'long_lat' => null])->passes());
    $cek('lokasi kosong ditolak (penyerahan)', $validasi($bast, [...$dasar, 'lokasi_penempatan' => null])->fails());
    $cek('tanggal format salah ditolak', $validasi($bast, [...$dasar, 'tanggal' => '03-12-2026'])->fails());
    $cek('Pihak Kedua kosong ditolak bila PIC tidak diganti', $validasi($bast, [...$dasar, 'pihak_dua_nama' => null])->fails());
    $cek('Pihak Kedua boleh kosong bila PIC diganti', $validasi($bast, [...$dasar, 'pic_id' => $pic->id, 'pihak_dua_nama' => null])->passes());
    $cek('koordinat dinormalkan ke "lng,lat"', PasangRequest::normalisasiKoordinat('-7.868512, 111.462014') === '111.462014,-7.868512');

    /* ---------- 4. data detail dan dialog edit ---------- */
    echo PHP_EOL.'4. Controller'.PHP_EOL;

    $d = $ctl->detail($bast);
    $cek('detail: bisa_diubah dan bisa_dihapus true untuk draft penyerahan', $d['bisa_diubah'] === true && $d['bisa_dihapus'] === true);

    $e = $ctl->editData($bast)->getData(true);
    $cek('editData: koordinat tampil "lat, lng"', $e['koordinat'] === '-7.9, 111.5');
    $cek('editData: lokasi dan jumlah barang', $e['lokasi_penempatan'] === 'Ruang Server' && $e['jumlah_barang'] === 2);
    $cek('editData: PIC aktif dan daftar PIC hanya dari PD ini', $e['pic_aktif'] === true
        && collect($e['pics'])->pluck('id')->contains($pic2->id)
        && ! collect($e['pics'])->pluck('id')->contains($picAsing->id));

    /* ---------- 5. BAST terunggah dikunci ---------- */
    echo PHP_EOL.'5. BAST terunggah'.PHP_EOL;

    $bast2 = $penyerahan->buat($petugas, [
        'perangkat_daerah_id' => $pdId,
        'pic_id' => $pic->id,
        'barang_ids' => [$barangIds[2]],
        'tanggal' => '2026-12-01',
        'lokasi_penempatan' => 'Ruang Uji 2',
        'tempat' => 'Ponorogo',
    ]);
    $bast2->forceFill([
        'file_path' => 'uji/x.pdf',
        'file_nama' => 'x.pdf',
        'file_mime' => 'application/pdf',
        'file_ukuran' => 1,
    ])->save();
    $bast2 = $bast2->fresh();

    $harusDitolak('ubah BAST terunggah ditolak', fn () => $draft->perbarui($bast2, ['tempat' => 'X']), 'berkas');
    $harusDitolak('hapus BAST terunggah ditolak', fn () => $draft->hapus($bast2), 'berkas');
    $cek('detail terunggah: bisa_diubah dan bisa_dihapus false', $ctl->detail($bast2)['bisa_diubah'] === false && $ctl->detail($bast2)['bisa_dihapus'] === false);
    $cek('editData terunggah: HTTP 422', $ctl->editData($bast2)->status() === 422);

    /* ---------- 6. hapus draft ---------- */
    echo PHP_EOL.'6. Hapus draft'.PHP_EOL;

    $ids = $bast->distribusiSerah()->pluck('barang_id')->all();
    $draft->hapus($bast);

    $cek('BAST terhapus', Bast::find($bast->id) === null);
    $cek('baris barang terhapus', $bast->distribusiSerah()->count() === 0);
    $cek('barang kembali ke gudang', Barang::withTrashed()->whereIn('id', $ids)->whereNotNull('perangkat_daerah_id')->doesntExist());
} finally {
    DB::rollBack();
}

echo PHP_EOL."Lulus: {$lulus}, gagal: {$gagal}".PHP_EOL;
echo 'Transaction level: '.DB::transactionLevel().' (harus 0)'.PHP_EOL;
