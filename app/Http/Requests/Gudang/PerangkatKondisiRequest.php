<?php

namespace App\Http\Requests\Gudang;

use App\Models\Kondisi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerangkatKondisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('barang.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan'))]);
        }
    }

    /**
     * Format checks only; the state rules (still in the gudang, not reported missing,
     * kondisi must differ) are checked by the controller.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kondisi_id' => [
                'required',
                'integer',
                // Hilang is only reachable through the Hilang action.
                Rule::exists('kondisis', 'id')->where(fn ($q) => $q->where('kondisi', '!=', Kondisi::HILANG)),
            ],
            'catatan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kondisi_id' => 'kondisi',
            'catatan' => 'catatan perubahan kondisi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kondisi_id.required' => 'Pilih kondisi yang baru.',
            'kondisi_id.exists' => 'Kondisi tidak valid. Kondisi Hilang diatur lewat menu Hilang.',
            'catatan.required' => 'Catatan perubahan kondisi wajib diisi.',
        ];
    }
}
