<?php

use App\Http\Controllers\Master\KategoriBarangController;
use App\Http\Controllers\Master\KondisiController;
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
});

require __DIR__.'/settings.php';
