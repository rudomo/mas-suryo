<?php

namespace App\Http\Requests\PerangkatDaerah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerangkatDaerahRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('perangkatDaerah') ? 'perangkat_daerah.update' : 'perangkat_daerah.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['kode_perangkat_daerah', 'nama', 'alamat'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim($this->input($field));
            }
        }

        $this->merge($trimmed);
    }

    /**
     * Unique rules look at every row, including soft-deleted ones.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $ignoreId = $this->route('perangkatDaerah')?->id;

        return [
            'kode_perangkat_daerah' => [
                'required',
                'string',
                'max:30',
                Rule::unique('perangkat_daerahs', 'kode_perangkat_daerah')->ignore($ignoreId),
            ],
            'nama' => [
                'required',
                'string',
                'max:150',
                Rule::unique('perangkat_daerahs', 'nama')->ignore($ignoreId),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_perangkat_daerah.required' => 'Kode Perangkat Daerah wajib diisi.',
            'kode_perangkat_daerah.max' => 'Kode Perangkat Daerah maksimal 30 karakter.',
            'kode_perangkat_daerah.unique' => 'Nama atau Kode Perangkat Daerah sudah terdaftar.',
            'nama.required' => 'Nama Perangkat Daerah wajib diisi.',
            'nama.max' => 'Nama Perangkat Daerah maksimal 150 karakter.',
            'nama.unique' => 'Nama atau Kode Perangkat Daerah sudah terdaftar.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.max' => 'Alamat maksimal 1000 karakter.',
        ];
    }
}
