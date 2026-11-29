<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KondisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('kondisi') ? 'master.update' : 'master.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->kondisi)) {
            $this->merge(['kondisi' => trim($this->kondisi)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kondisi' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kondisis', 'kondisi')->ignore($this->route('kondisi')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kondisi.required' => 'Nama kondisi wajib diisi.',
            'kondisi.max' => 'Nama kondisi maksimal 50 karakter.',
            'kondisi.unique' => 'Kondisi dengan nama ini sudah ada.',
        ];
    }
}
