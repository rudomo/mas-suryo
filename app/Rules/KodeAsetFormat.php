<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Kode aset only holds letters, digits and . / _ - (same set as isValidKode in
 * lib/kodeScan.ts and the {t:...} token of KodeFormat). Length is left to max:50.
 */
class KodeAsetFormat implements ValidationRule
{
    public const POLA = '/^[A-Za-z0-9.\/_-]+$/D';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::POLA, $value)) {
            $fail('Kode hanya boleh berisi huruf, angka, titik, garis miring, strip, dan garis bawah.');
        }
    }
}
