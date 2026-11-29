<?php

use App\Http\Controllers\Master\KategoriBarangController;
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
    });
});

require __DIR__.'/settings.php';
