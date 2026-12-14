<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TemukanHilangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hilang.record') ?? false;
    }

    /**
     * Format checks only; HilangService::temukanDraft() enforces that the letter is still a draft,
     * that the kondisi is not Hilang and that the device is still lost.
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
            'catatan' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kondisi_id.required' => 'Kondisi wajib dipilih.',
            'kondisi_id.exists' => 'Kondisi tidak valid.',
            'catatan.required' => 'Catatan wajib diisi.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
