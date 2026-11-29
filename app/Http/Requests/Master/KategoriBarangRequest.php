<?php

namespace App\Http\Requests\Master;

use App\Enums\TipeKategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('kategori') ? 'master.update' : 'master.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->nama)) {
            $this->merge(['nama' => trim($this->nama)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tipe' => ['required', Rule::enum(TipeKategori::class)],
            'icon' => ['nullable', 'string', 'max:30'],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori_barangs', 'nama')
                    ->where('tipe', $this->input('tipe'))
                    ->ignore($this->route('kategori')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 100 karakter.',
            'nama.unique' => 'Kategori dengan nama ini sudah ada untuk tipe yang sama.',
            'tipe.required' => 'Tipe wajib dipilih.',
        ];
    }
}
