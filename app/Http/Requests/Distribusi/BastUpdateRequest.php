<?php

namespace App\Http\Requests\Distribusi;

use App\Enums\TipeBast;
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
     * the PD, the loss-date rules and the unique number) are enforced by BastDraftService.
     * Names, NIP and jabatan of both parties are never submitted: the service copies them from
     * the chosen user and PIC.
     *
     * A kehilangan letter has no Pihak Kesatu; it has the loss date and the typed counter of its
     * number instead (an empty counter clears the number back to "Belum bernomor").
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $aturan = [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'tempat' => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            // Keeping the current PIC is always allowed, even if that PIC was deactivated since.
            'pic_id' => $this->gantiPic()
                ? ['required', 'integer', Rule::exists('pics', 'id')->whereNull('deleted_at')]
                : ['required', 'integer'],
        ];

        if ($this->kehilangan()) {
            $aturan['tanggal_hilang'] = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
            $aturan['nomor_urut'] = ['nullable', 'integer', 'min:1', 'max:99999'];
        } else {
            $aturan['user_id'] = ['required', 'integer', Rule::exists('users', 'id')];
        }

        return $aturan;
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
        $kehilangan = $this->kehilangan();

        return [
            'tanggal' => $kehilangan ? 'tanggal surat' : 'tanggal BAST',
            'tempat' => $kehilangan ? 'tempat ttd surat' : 'tempat ttd BAST',
            'catatan' => 'catatan',
            'user_id' => 'Pihak Kesatu',
            'pic_id' => 'PIC',
            'tanggal_hilang' => 'tanggal kehilangan',
            'nomor_urut' => 'nomor urut surat',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $kehilangan = $this->kehilangan();

        return [
            'tanggal.required' => $kehilangan ? 'Tanggal surat wajib diisi.' : 'Tanggal BAST wajib diisi.',
            'tanggal.date_format' => 'Tanggal tidak valid.',
            'tempat.required' => $kehilangan ? 'Tempat ttd surat wajib diisi.' : 'Tempat ttd BAST wajib diisi.',
            'user_id.required' => 'Pihak Kesatu wajib dipilih.',
            'user_id.exists' => 'Pihak Kesatu tidak valid.',
            'pic_id.required' => 'PIC wajib dipilih.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
            'tanggal_hilang.required' => 'Tanggal kehilangan wajib diisi.',
            'tanggal_hilang.date_format' => 'Tanggal kehilangan tidak valid.',
            'tanggal_hilang.before_or_equal' => 'Tanggal kehilangan tidak boleh di masa depan.',
            'nomor_urut.integer' => 'Nomor urut surat harus berupa angka.',
            'nomor_urut.min' => 'Nomor urut surat harus antara 1 dan 99999.',
            'nomor_urut.max' => 'Nomor urut surat harus antara 1 dan 99999.',
        ];
    }

    private function kehilangan(): bool
    {
        return $this->bast()->tipe === TipeBast::Kehilangan;
    }

    private function gantiPic(): bool
    {
        $picId = $this->input('pic_id');

        return $picId !== null && (int) $picId !== (int) $this->bast()->pic_id;
    }

    private function bast(): Bast
    {
        /** @var Bast */
        return $this->route('bast');
    }
}
