<?php

use App\Http\Controllers\Auth\KeycloakController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Distribusi\BastController;
use App\Http\Controllers\Distribusi\BastFileController;
use App\Http\Controllers\Distribusi\BastPdfController;
use App\Http\Controllers\Distribusi\BastPerangkatController;
use App\Http\Controllers\Distribusi\BastSuratController;
use App\Http\Controllers\Distribusi\HilangController;
use App\Http\Controllers\Distribusi\PenarikanController;
use App\Http\Controllers\Distribusi\PerangkatTerpasangController;
use App\Http\Controllers\Gudang\HabisPakaiController;
use App\Http\Controllers\Gudang\PerangkatController;
use App\Http\Controllers\Log\KondisiPerangkatController;
use App\Http\Controllers\Log\PerangkatHilangController;
use App\Http\Controllers\Log\PerubahanPerangkatController;
use App\Http\Controllers\Log\StokMutasiController;
use App\Http\Controllers\Master\KategoriBarangController;
use App\Http\Controllers\Master\KondisiController;
use App\Http\Controllers\Master\PrintLabelController;
use App\Http\Controllers\PerangkatDaerah\PerangkatDaerahController;
use App\Http\Controllers\Pic\PicBastController;
use App\Http\Controllers\Pic\PicController;
use App\Http\Controllers\Pic\PicInviteController;
use App\Http\Controllers\Pic\PicPortalController;
use App\Http\Controllers\Pic\PublicPicInviteController;
use App\Http\Controllers\ScanLookupController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// Public PIC invitation flow (no login; the person authenticates through Keycloak).
Route::prefix('undangan-pic')->name('pic_invite.')->middleware('throttle:30,1')->group(function () {
    Route::get('{key}', [PublicPicInviteController::class, 'show'])->name('show');
    Route::get('{key}/masuk', [PublicPicInviteController::class, 'masuk'])->name('masuk');
    Route::get('{key}/konfirmasi', [PublicPicInviteController::class, 'konfirmasi'])->name('konfirmasi');
    Route::post('{key}/setuju', [PublicPicInviteController::class, 'setuju'])->name('setuju');
    Route::post('{key}/batal', [PublicPicInviteController::class, 'batal'])->name('batal');
});
Route::get('undangan-pic-selesai', [PublicPicInviteController::class, 'selesai'])->name('pic_invite.selesai');

// The one redirect URI registered in the Keycloak client.
Route::get('auth/keycloak/callback', [KeycloakController::class, 'callback'])->name('keycloak.callback');

// Normal login through Kisara, and the PIC portal.
Route::get('masuk/kisara', [KeycloakController::class, 'redirect'])
    ->middleware('guest')
    ->name('kisara.redirect');
Route::get('pic', [PicPortalController::class, 'index'])
    ->middleware(['auth', 'role:pic'])
    ->name('pic_portal.index');
Route::get('pic/bast/{bast}/berkas', [PicBastController::class, 'berkas'])
    ->middleware(['auth', 'permission:bast.view_own'])
    ->name('pic_portal.bast.berkas');
Route::get('pic/bast/{bast}/surat', [PicBastController::class, 'surat'])
    ->middleware(['auth', 'permission:bast.view_own'])
    ->name('pic_portal.bast.surat');
// Public end

Route::middleware(['auth', 'verified', 'confine.pic'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('scan/lookup', ScanLookupController::class)
        ->middleware('permission:barang.view|habis_pakai.view')
        ->name('scan.lookup');

    Route::prefix('master')->name('master.')->group(function () {
        Route::get('kategori', [KategoriBarangController::class, 'index'])
            ->middleware('permission:master.view')
            ->name('kategori.index');
        Route::post('kategori', [KategoriBarangController::class, 'store'])
            ->middleware('permission:master.create')
            ->name('kategori.store');
        Route::put('kategori/{kategori}', [KategoriBarangController::class, 'update'])
            ->middleware('permission:master.update')
            ->name('kategori.update');
        Route::delete('kategori/{kategori}', [KategoriBarangController::class, 'destroy'])
            ->middleware('permission:master.delete')
            ->name('kategori.destroy');
        Route::get('kondisi', [KondisiController::class, 'index'])
            ->middleware('permission:master.view')
            ->name('kondisi.index');
        Route::post('kondisi', [KondisiController::class, 'store'])
            ->middleware('permission:master.create')
            ->name('kondisi.store');
        Route::put('kondisi/{kondisi}', [KondisiController::class, 'update'])
            ->middleware('permission:master.update')
            ->name('kondisi.update');
        Route::delete('kondisi/{kondisi}', [KondisiController::class, 'destroy'])
            ->middleware('permission:master.delete')
            ->name('kondisi.destroy');
        Route::get('print-label', [PrintLabelController::class, 'index'])
            ->middleware('permission:kode.print')
            ->name('print_label.index');
        Route::post('print-label', [PrintLabelController::class, 'store'])
            ->middleware('permission:kode.print')
            ->name('print_label.store');
        Route::get('print-label/lembar', [PrintLabelController::class, 'sheet'])
            ->middleware('permission:kode.print')
            ->name('print_label.sheet');
        Route::get('print-label/lembar/tercatat', [PrintLabelController::class, 'printed'])
            ->middleware('permission:kode.print')
            ->name('print_label.printed');
        Route::put('print-label/format', [PrintLabelController::class, 'updateFormat'])
            ->middleware('permission:kode.manage_format')
            ->name('print_label.update_format');
    });
    // -------------------------------------- Gudang
    Route::prefix('gudang')->name('gudang.')->group(function () {
        Route::get('perangkat', [PerangkatController::class, 'index'])
            ->middleware('permission:barang.view')
            ->name('perangkat.index');
        Route::post('perangkat', [PerangkatController::class, 'store'])
            ->middleware('permission:barang.create')
            ->name('perangkat.store');
        Route::put('perangkat/{barang}', [PerangkatController::class, 'update'])
            ->middleware('permission:barang.update')
            ->name('perangkat.update');
        Route::post('perangkat/{barang}/kondisi', [PerangkatController::class, 'kondisi'])
            ->middleware('permission:barang.update')
            ->name('perangkat.kondisi');
        Route::delete('perangkat/{barang}', [PerangkatController::class, 'destroy'])
            ->middleware('permission:barang.delete')
            ->name('perangkat.destroy');
        Route::post('perangkat/{barang}/hilang', [PerangkatController::class, 'hilang'])
            ->middleware('permission:hilang.record')
            ->name('perangkat.hilang');
        Route::get('habis-pakai', [HabisPakaiController::class, 'index'])
            ->middleware('permission:habis_pakai.view')
            ->name('habis_pakai.index');
        Route::post('habis-pakai', [HabisPakaiController::class, 'store'])
            ->middleware('permission:habis_pakai.create')
            ->name('habis_pakai.store');
        Route::put('habis-pakai/{barangHabisPakai}', [HabisPakaiController::class, 'update'])
            ->middleware('permission:habis_pakai.update')
            ->name('habis_pakai.update');
        Route::delete('habis-pakai/{barangHabisPakai}', [HabisPakaiController::class, 'destroy'])
            ->middleware('permission:habis_pakai.delete')
            ->name('habis_pakai.destroy');
        Route::post('habis-pakai/{barangHabisPakai}/stok', [HabisPakaiController::class, 'mutasi'])
            ->middleware('permission:stok.record')
            ->name('habis_pakai.mutasi');
    });
    // -------------------------------------- Distribusi
    Route::prefix('distribusi')->name('distribusi.')->group(function () {
        Route::get('perangkat-terpasang', [PerangkatTerpasangController::class, 'index'])
            ->middleware('permission:distribusi.view')
            ->name('terpasang.index');
        Route::post('perangkat-terpasang', [PerangkatTerpasangController::class, 'store'])
            ->middleware('permission:distribusi.create')
            ->name('terpasang.store');
        Route::patch('perangkat-terpasang/{stay}', [PerangkatTerpasangController::class, 'update'])
            ->middleware('permission:distribusi.update')
            ->name('terpasang.update');
        Route::patch('perangkat-terpasang/{stay}/kondisi', [PerangkatTerpasangController::class, 'kondisi'])
            ->middleware('permission:distribusi.update')
            ->name('terpasang.kondisi');
        Route::delete('perangkat-terpasang/{stay}', [PerangkatTerpasangController::class, 'destroy'])
            ->middleware('permission:distribusi.delete')
            ->name('terpasang.destroy');
        Route::get('perangkat-terpasang/{stay}/tarik-data', [PerangkatTerpasangController::class, 'tarikData'])
            ->middleware('permission:distribusi.create')
            ->name('terpasang.tarik_data');
        Route::get('perangkat-terpasang/{stay}/hilang-data', [HilangController::class, 'data'])
            ->middleware('permission:hilang.record')
            ->name('terpasang.hilang_data');
        Route::post('hilang', [HilangController::class, 'store'])
            ->middleware('permission:hilang.record')
            ->name('hilang.store');
        Route::post('hilang/{hilang}/ditemukan', [HilangController::class, 'ditemukan'])
            ->middleware('permission:hilang.record')
            ->name('hilang.ditemukan');
        Route::post('penarikan', [PenarikanController::class, 'store'])
            ->middleware('permission:distribusi.create')
            ->name('penarikan.store');
        Route::get('bast', [BastController::class, 'index'])
            ->middleware('permission:bast.view')
            ->name('bast.index');
        Route::get('bast/{bast}', [BastController::class, 'show'])
            ->middleware('permission:bast.view')
            ->name('bast.show');
        Route::get('bast/{bast}/edit-data', [BastController::class, 'editData'])
            ->middleware('permission:bast.update')
            ->name('bast.edit_data');
        Route::patch('bast/{bast}', [BastController::class, 'update'])
            ->middleware('permission:bast.update')
            ->name('bast.update');
        Route::delete('bast/{bast}', [BastController::class, 'destroy'])
            ->middleware('permission:bast.delete_draft')
            ->name('bast.destroy');
        Route::get('bast/{bast}/file', [BastFileController::class, 'show'])
            ->middleware('permission:bast.view')
            ->name('bast.file.show');
        Route::post('bast/{bast}/file', [BastFileController::class, 'store'])
            ->middleware('permission:bast.update|bast.reupload')
            ->name('bast.file.store');
        Route::delete('bast/{bast}/file', [BastFileController::class, 'destroy'])
            ->middleware('permission:bast.update')
            ->name('bast.file.destroy');
        Route::post('bast/{bast}/selesai', [BastFileController::class, 'selesai'])
            ->middleware('permission:bast.close')
            ->name('bast.selesai');
        Route::get('bast/{bast}/file-lama/{log}', [BastFileController::class, 'lama'])
            ->middleware('permission:bast.file_log')
            ->name('bast.file_lama');
        Route::get('bast/{bast}/surat-kehilangan', [BastSuratController::class, 'kehilangan'])
            ->middleware('permission:bast.print')
            ->name('bast.surat_kehilangan');
        Route::get('bast/{bast}/pdf', [BastPdfController::class, 'show'])
            ->middleware('permission:bast.print')
            ->name('bast.pdf');
        Route::get('bast/{bast}/perangkat-data', [BastPerangkatController::class, 'data'])
            ->middleware('permission:distribusi.create')
            ->name('bast.perangkat.data');
        Route::post('bast/{bast}/perangkat', [BastPerangkatController::class, 'store'])
            ->middleware('permission:distribusi.create')
            ->name('bast.perangkat.store');
        Route::delete('bast/{bast}/perangkat/{stay}', [BastPerangkatController::class, 'destroy'])
            ->middleware('permission:bast.delete_draft')
            ->name('bast.perangkat.destroy');
    });
    // -------------------------------------- Log
    Route::prefix('log')->name('log.')->group(function () {
        Route::get('habis-pakai', [StokMutasiController::class, 'index'])
            ->middleware('permission:habis_pakai.view')
            ->name('stok_mutasi.index');
        Route::get('kondisi-perangkat', [KondisiPerangkatController::class, 'index'])
            ->middleware('permission:riwayat_kondisi.view')
            ->name('kondisi_perangkat.index');
        Route::get('kondisi-perangkat/{barang}/riwayat', [KondisiPerangkatController::class, 'riwayat'])
            ->middleware('permission:riwayat_kondisi.view')
            ->withTrashed()
            ->name('kondisi_perangkat.riwayat');
        Route::get('perubahan-perangkat', [PerubahanPerangkatController::class, 'index'])
            ->middleware('permission:riwayat_perubahan.view')
            ->name('perubahan_perangkat.index');
        Route::get('perangkat-hilang', [PerangkatHilangController::class, 'index'])
            ->middleware('permission:hilang.view')
            ->name('perangkat_hilang.index');
        Route::post('perangkat-hilang/{hilang}/ditemukan', [PerangkatHilangController::class, 'ditemukan'])
            ->middleware('permission:hilang.update')
            ->name('perangkat_hilang.ditemukan');
    });
    // -------------------------------------- Perangkat Daerah
    Route::prefix('perangkat-daerah')->name('perangkat_daerah.')->group(function () {
        Route::get('/', [PerangkatDaerahController::class, 'index'])
            ->middleware('permission:perangkat_daerah.view')
            ->name('index');
        Route::post('/', [PerangkatDaerahController::class, 'store'])
            ->middleware('permission:perangkat_daerah.create')
            ->name('store');
        Route::put('{perangkatDaerah}', [PerangkatDaerahController::class, 'update'])
            ->middleware('permission:perangkat_daerah.update')
            ->name('update');
        Route::delete('{perangkatDaerah}', [PerangkatDaerahController::class, 'destroy'])
            ->middleware('permission:perangkat_daerah.delete')
            ->name('destroy');
        Route::prefix('pic')->name('pic.')->group(function () {
            Route::get('/', [PicController::class, 'index'])
                ->middleware('permission:pic.view')
                ->name('index');
            Route::delete('{pic}', [PicController::class, 'destroy'])
                ->middleware('permission:pic.delete')
                ->name('destroy');
        });
        Route::prefix('undangan-pic')->name('pic_invite.')->group(function () {
            Route::get('/', [PicInviteController::class, 'index'])
                ->middleware('permission:pic.invite')
                ->name('index');
            Route::post('/', [PicInviteController::class, 'store'])
                ->middleware('permission:pic.invite')
                ->name('store');
            Route::put('{invite}', [PicInviteController::class, 'update'])
                ->middleware('permission:pic.invite')
                ->name('update');
            Route::post('{invite}/perpanjang', [PicInviteController::class, 'extend'])
                ->middleware('permission:pic.invite')
                ->name('extend');
            Route::post('{invite}/terbit-ulang', [PicInviteController::class, 'reissue'])
                ->middleware('permission:pic.invite')
                ->name('reissue');
            Route::post('{invite}/cabut', [PicInviteController::class, 'revoke'])
                ->middleware('permission:pic.revoke_invite')
                ->name('revoke');
        });
    });
});

require __DIR__.'/settings.php';
