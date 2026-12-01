<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class PrintLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kode.print') ?? false;
    }

    /**
     * `kode_awal` is the first kode the sheet previewed; the controller compares it with
     * the first kode it would really issue, so the printed kodes always match the preview.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'between:10,100'],
            'kode_awal' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah.required' => 'Jumlah label wajib diisi.',
            'jumlah.integer' => 'Jumlah label harus berupa angka bulat.',
            'jumlah.between' => 'Jumlah label harus antara 10 dan 100.',
            'kode_awal.required' => 'Lembar label sudah kedaluwarsa. Muat ulang halaman.',
            'kode_awal.max' => 'Kode awal tidak valid. Muat ulang halaman.',
        ];
    }
}
