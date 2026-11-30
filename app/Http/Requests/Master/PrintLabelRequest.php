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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'between:1,500'],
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
            'jumlah.between' => 'Jumlah label harus antara 1 dan 500.',
        ];
    }
}
