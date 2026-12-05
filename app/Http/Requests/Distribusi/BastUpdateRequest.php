<?php

namespace App\Http\Requests\Distribusi;

use App\Models\Bast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BastUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('bast.update') ?? false;
    }

    /**
     * Format checks only; the state rules (draft only, role of Pihak Kesatu, PIC belongs to
     * the PD) are enforced by BastDraftService. Names, NIP and jabatan of both parties are
     * never submitted: the service copies them from the chosen user and PIC.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'tempat' => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            // Keeping the current PIC is always allowed, even if that PIC was deactivated since.
            'pic_id' => $this->gantiPic()
                ? ['required', 'integer', Rule::exists('pics', 'id')->whereNull('deleted_at')]
                : ['required', 'integer'],
        ];
    }

    /**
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
            'tanggal' => 'tanggal BAST',
            'tempat' => 'tempat ttd BAST',
            'catatan' => 'catatan',
            'user_id' => 'Pihak Kesatu',
            'pic_id' => 'PIC',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal BAST wajib diisi.',
            'tanggal.date_format' => 'Tanggal tidak valid.',
            'tempat.required' => 'Tempat ttd BAST wajib diisi.',
            'user_id.required' => 'Pihak Kesatu wajib dipilih.',
            'user_id.exists' => 'Pihak Kesatu tidak valid.',
            'pic_id.required' => 'PIC wajib dipilih.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
        ];
    }

    private function gantiPic(): bool
    {
        /** @var Bast $bast */
        $bast = $this->route('bast');
        $picId = $this->input('pic_id');

        return $picId !== null && (int) $picId !== (int) $bast->pic_id;
    }
}
