<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * The first version of barang_hilangs_status_check let a row with aktif = NULL and no found data
     * through: "aktif = 1" is unknown (not false) when aktif is NULL, and a CHECK only fails on false.
     * COALESCE(aktif, 0) = 1 makes the open branch false in that case.
     */
    public function up(): void
    {
        $this->pasang('COALESCE(aktif, 0) = 1');
    }

    public function down(): void
    {
        $this->pasang('aktif = 1');
    }

    private function pasang(string $terbuka): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            return;
        }

        DB::statement('ALTER TABLE barang_hilangs DROP CONSTRAINT barang_hilangs_status_check');
        DB::statement('ALTER TABLE barang_hilangs ADD CONSTRAINT barang_hilangs_status_check CHECK ('
            .'('.$terbuka.' AND ditemukan_at IS NULL AND ditemukan_by IS NULL AND kondisi_ditemukan_id IS NULL) '
            .'OR (aktif IS NULL AND ditemukan_at IS NOT NULL AND ditemukan_by IS NOT NULL AND kondisi_ditemukan_id IS NOT NULL))');
    }
};
