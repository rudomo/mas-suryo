<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;

class HilangGudangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hilang.record') ?? false;
    }

    /**
     * Format and range checks only; HilangService::laporGudang() enforces that the device is in the
     * gudang and not yet lost. The place is not typed: the app copies barangs.lokasi.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal_hilang' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kronologi' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal_hilang' => 'tanggal kehilangan',
            'kronologi' => 'kronologi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_hilang.required' => 'Tanggal kehilangan wajib diisi.',
            'tanggal_hilang.date_format' => 'Tanggal kehilangan tidak valid.',
            'tanggal_hilang.before_or_equal' => 'Tanggal kehilangan tidak boleh di masa depan.',
            'kronologi.max' => 'Kronologi maksimal 1000 karakter.',
        ];
    }
}
