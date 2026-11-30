<?php

namespace App\Http\Requests\Gudang;

use App\Enums\TipeStok;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StokMutasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stok.record') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan'))]);
        }
    }

    /**
     * masuk and keluar take a positive jumlah (the direction comes from tipe).
     * koreksi takes a signed, non-zero jumlah and always needs a reason.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isKoreksi = $this->input('tipe') === TipeStok::Koreksi->value;

        return [
            'tipe' => ['required', Rule::enum(TipeStok::class)],
            'jumlah' => [
                'required',
                'numeric',
                'decimal:0,2',
                'between:-9999999999.99,9999999999.99',
                $isKoreksi
                    ? function (string $attribute, mixed $value, Closure $fail): void {
                        if ((float) $value == 0.0) {
                            $fail('Jumlah koreksi tidak boleh 0.');
                        }
                    }
                    : 'gt:0',
            ],
            'catatan' => [$isKoreksi ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipe.required' => 'Jenis mutasi wajib diisi.',
            'tipe.enum' => 'Jenis mutasi tidak valid.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.numeric' => 'Jumlah harus berupa angka.',
            'jumlah.decimal' => 'Jumlah maksimal 2 angka di belakang koma.',
            'jumlah.between' => 'Jumlah terlalu besar.',
            'jumlah.gt' => 'Jumlah harus lebih dari 0.',
            'catatan.required' => 'Alasan koreksi wajib diisi di catatan.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
