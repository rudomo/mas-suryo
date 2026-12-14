<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            // Snapshot data pihak dan PD saat BAST dibuat; tidak ikut berubah saat data Kisara
            // atau nama PD berubah. Boleh diedit selama BAST masih draft.
            $table->string('pihak_satu_nama')->nullable();
            $table->string('pihak_satu_nip', 30)->nullable();
            $table->string('pihak_satu_jabatan', 150)->nullable();
            $table->string('pihak_dua_nama')->nullable();
            $table->string('pihak_dua_nip', 30)->nullable();
            $table->string('pihak_dua_jabatan', 150)->nullable();
            $table->string('perangkat_daerah_nama', 150)->nullable();

            // Berkas BAST bertanda tangan (path sudah ada: file_path).
            $table->string('file_nama', 255)->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedInteger('file_ukuran')->nullable(); // byte

            // Tutup = data dibekukan. Wajib ada berkas.
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
        });

        // Safety net: BAST yang ditutup harus punya penutup dan berkas.
        // Skipped on SQLite (used by the default test setup), which cannot ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE basts ADD CONSTRAINT basts_closed_check CHECK ('
                .'(closed_at IS NULL AND closed_by IS NULL) '
                .'OR (closed_at IS NOT NULL AND closed_by IS NOT NULL AND file_path IS NOT NULL))');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE basts DROP CONSTRAINT basts_closed_check');
        }

        Schema::table('basts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn([
                'pihak_satu_nama', 'pihak_satu_nip', 'pihak_satu_jabatan',
                'pihak_dua_nama', 'pihak_dua_nip', 'pihak_dua_jabatan',
                'perangkat_daerah_nama',
                'file_nama', 'file_mime', 'file_ukuran',
                'closed_at',
            ]);
        });
    }
};
