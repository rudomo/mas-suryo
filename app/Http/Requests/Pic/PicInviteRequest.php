<?php

namespace App\Http\Requests\Pic;

use App\Models\PicInvite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PicInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pic.invite') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('days') === '') {
            $this->merge(['days' => null]);
        }
    }

    /**
     * store: perangkat_daerah_id + days; update: perangkat_daerah_id only;
     * extend and reissue: days only.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $perangkatDaerah = [
            'required',
            Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
        ];
        $days = ['nullable', 'integer', 'between:1,7'];

        return match ($this->route()?->getActionMethod()) {
            'store' => ['perangkat_daerah_id' => $perangkatDaerah, 'days' => $days],
            'update' => ['perangkat_daerah_id' => $perangkatDaerah],
            default => ['days' => $days],
        };
    }

    /** Validity in days; defaults to 3 when left empty. */
    public function days(): int
    {
        return (int) ($this->validated('days') ?? PicInvite::DEFAULT_DAYS);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih.',
            'perangkat_daerah_id.exists' => 'Perangkat daerah tidak valid.',
            'days.integer' => 'Masa berlaku harus berupa angka.',
            'days.between' => 'Masa berlaku minimal 1 hari dan maksimal 7 hari.',
        ];
    }
}
