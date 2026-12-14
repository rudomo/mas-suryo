<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.create') ?? false;
    }

    /**
     * Format checks only; the state rules (still installed, BAST penyerahan selesai, not lost,
     * not in another penarikan, PD has a PIC, the chosen BAST is a draft of this PD, date not
     * before tanggal serah) are enforced by PenarikanService. The perangkat daerah comes from the device.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'stay_id' => ['required', 'integer', Rule::exists('distribusi_barangs', 'id')],
            // Empty = create a new BAST.
            'bast_id' => ['nullable', 'integer', Rule::exists('basts', 'id')],
        ];
    }

    /**
     * Validated data in the shape PenarikanService::tarik() expects.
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
            'bast_id' => 'BAST',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stay_id.required' => 'Perangkat tidak valid.',
            'stay_id.exists' => 'Perangkat tidak ditemukan.',
            'bast_id.exists' => 'BAST tidak ditemukan.',
        ];
    }
}
