<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HilangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hilang.record') ?? false;
    }

    /**
     * Format and range checks only. One letter is made for one device; HilangService enforces the
     * state rules (still installed, BAST penyerahan selesai, not yet Hilang, dates, the PIC belongs
     * to the PD). The PD, the place and the signing date are derived from the penyerahan BAST. pic_id
     * is only sent when the PIC of the penyerahan BAST is no longer active and several PICs remain.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'stay_id' => ['required', 'integer', Rule::exists('distribusi_barangs', 'id')],
            'tanggal_hilang' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kronologi' => ['nullable', 'string', 'max:1000'],
            'pic_id' => [
                'nullable',
                'integer',
                Rule::exists('pics', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Validated data in the shape HilangService::laporPerangkat() expects.
     *
     * @return array<string, mixed>
     */
    public function dataForService(): array
    {
        return $this->validated();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stay_id' => 'perangkat',
            'tanggal_hilang' => 'tanggal kehilangan',
            'kronologi' => 'kronologi',
            'pic_id' => 'PIC',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stay_id.required' => 'Perangkat tidak dikenali.',
            'stay_id.exists' => 'Perangkat tidak ditemukan.',
            'tanggal_hilang.required' => 'Tanggal kehilangan wajib diisi.',
            'tanggal_hilang.date_format' => 'Tanggal kehilangan tidak valid.',
            'tanggal_hilang.before_or_equal' => 'Tanggal kehilangan tidak boleh di masa depan.',
            'kronologi.max' => 'Kronologi maksimal 1000 karakter.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
        ];
    }
}
