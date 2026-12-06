<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerpasangKondisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.update') ?? false;
    }

    /**
     * Format checks only; the state rules (still installed, no Hilang, kondisi must differ)
     * are enforced by DistribusiBarangService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kondisi_id' => ['required', 'integer', Rule::exists('kondisis', 'id')],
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
            'catatan.required' => 'Catatan perubahan kondisi wajib diisi.',
        ];
    }
}
