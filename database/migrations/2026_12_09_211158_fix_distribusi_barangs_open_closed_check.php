<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * "aktif = 1" is unknown (not false) when aktif is NULL, and a CHECK only fails on false, so a stay
     * with aktif = NULL and no return data used to pass. COALESCE(aktif, 0) = 1 closes that gap.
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

        DB::statement('ALTER TABLE distribusi_barangs DROP CONSTRAINT distribusi_barangs_open_closed_check');
        DB::statement('ALTER TABLE distribusi_barangs ADD CONSTRAINT distribusi_barangs_open_closed_check CHECK ('
            .'('.$terbuka.' AND bast_kembali_id IS NULL AND tanggal_kembali IS NULL AND kondisi_kembali_id IS NULL) '
            .'OR (aktif IS NULL AND bast_kembali_id IS NOT NULL AND tanggal_kembali IS NOT NULL AND kondisi_kembali_id IS NOT NULL))');
    }
};
