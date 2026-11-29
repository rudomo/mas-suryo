<?php

use App\Http\Controllers\Master\KategoriBarangController;
use App\Http\Controllers\Master\KondisiController;
use App\Http\Controllers\Gudang\PerangkatController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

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
    });
});

require __DIR__.'/settings.php';
