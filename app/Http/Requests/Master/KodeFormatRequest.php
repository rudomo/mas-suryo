<?php

namespace App\Http\Requests\Master;

use App\Models\KodeFormat;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class KodeFormatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kode.manage_format') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('pola'))) {
            $this->merge(['pola' => preg_replace('/\s+/', '', $this->input('pola'))]);
        }
    }

    /**
     * The next number can never go below the current next number: the ledger is
     * unique per format and number, so lower numbers are already taken.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $minimal = KodeFormat::yangAktif()?->nomorBerikutnya() ?? 1;

        return [
            'pola' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    foreach (KodeFormat::polaErrors((string) $value) as $pesan) {
                        $fail($pesan);
                    }
                },
            ],
            'nomor_awal' => ['required', 'integer', 'min:'.$minimal, 'max:4294967295'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pola.required' => 'Pola kode wajib diisi.',
            'pola.max' => 'Pola kode maksimal 100 karakter.',
            'nomor_awal.required' => 'Nomor urut berikutnya wajib diisi.',
            'nomor_awal.integer' => 'Nomor urut berikutnya harus berupa angka bulat.',
            'nomor_awal.min' => 'Nomor urut berikutnya minimal :min (nomor di bawahnya sudah terbit).',
        ];
    }
}
