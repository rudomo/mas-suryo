<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A kode must be unused in BOTH barangs and barang_habis_pakais.
 * DB::table() sees soft-deleted rows too, matching the database unique indexes.
 */
class UniqueKodeAset implements ValidationRule
{
    public function __construct(
        private readonly string $ownTable,
        private readonly ?int $ignoreId = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (['barangs', 'barang_habis_pakais'] as $table) {
            $used = DB::table($table)
                ->where('kode', $value)
                ->when(
                    $table === $this->ownTable && $this->ignoreId !== null,
                    fn ($query) => $query->where('id', '!=', $this->ignoreId),
                )
                ->exists();

            if ($used) {
                $fail('Kode sudah digunakan oleh perangkat atau barang habis pakai (termasuk data yang sudah dihapus).');

                return;
            }
        }
    }
}
