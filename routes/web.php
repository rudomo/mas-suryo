<?php


use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\Gudang\HabisPakaiController;
use App\Http\Controllers\Gudang\PerangkatController;
use App\Http\Controllers\Log\StokMutasiController;
use App\Http\Controllers\Master\KategoriBarangController;
use App\Http\Controllers\Master\KondisiController;
use App\Http\Controllers\PerangkatDaerah\PerangkatDaerahController;
use App\Http\Controllers\Master\PrintLabelController;
use App\Http\Controllers\Pic\PicController;
use App\Http\Controllers\Pic\PicInviteController;

Route::inertia('/', 'Welcome')->name('home');

// TEMPORARY: remove after checking the Keycloak claim names.
Route::get('debug/keycloak', function () {
    abort_unless(app()->isLocal(), 404);

    return Socialite::driver('keycloak')->scopes(['openid', 'profile', 'email'])->redirect();
});

Route::get('auth/keycloak/callback', function () {
    abort_unless(app()->isLocal(), 404);

    $user = Socialite::driver('keycloak')->user();

    return response()->json([
        'mapped' => [
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
        ],
        'raw' => $user->getRaw(),
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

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
        Route::delete('perangkat/{barang}', [PerangkatController::class, 'destroy'])
            ->middleware('permission:barang.delete')
            ->name('perangkat.destroy');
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
    Route::prefix('log')->name('log.')->group(function () {
        Route::get('habis-pakai', [StokMutasiController::class, 'index'])
            ->middleware('permission:habis_pakai.view')
            ->name('stok_mutasi.index');
    });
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
            Route::put('{pic}', [PicController::class, 'update'])
                ->middleware('permission:pic.update')
                ->name('update');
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
