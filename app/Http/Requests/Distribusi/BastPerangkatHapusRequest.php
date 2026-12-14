<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;

/** Mengeluarkan satu perangkat dari BAST draft/terunggah: sama hak aksesnya dengan menghapus draft BAST. */
class BastPerangkatHapusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('bast.delete_draft') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['catatan' => 'alasan penghapusan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['catatan.required' => 'Alasan penghapusan wajib diisi.'];
    }
}
