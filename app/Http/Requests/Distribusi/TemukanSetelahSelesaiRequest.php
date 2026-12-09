<?php

namespace App\Http\Requests\Distribusi;

use App\Models\Kondisi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TemukanSetelahSelesaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hilang.update') ?? false;
    }

    /**
     * Format and range checks only; HilangService::temukanSetelahSelesai() enforces that the device is
     * still lost, that the letter is Selesai and that the date is not before the loss date.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kondisi_id' => [
                'required',
                'integer',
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
            'tanggal' => 'tanggal ditemukan',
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
            'tanggal.required' => 'Tanggal ditemukan wajib diisi.',
            'tanggal.date_format' => 'Tanggal ditemukan tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal ditemukan tidak boleh di masa depan.',
            'kondisi_id.required' => 'Kondisi wajib dipilih.',
            'kondisi_id.exists' => 'Kondisi tidak valid.',
            'catatan.required' => 'Catatan wajib diisi.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
