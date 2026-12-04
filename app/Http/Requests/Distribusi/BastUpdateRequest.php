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
     * Format and range checks only; the state rules (draft only, PIC belongs to the PD)
     * are enforced by BastDraftService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $penyerahan = $this->bast()->tipe === TipeBast::Penyerahan;
        $gantiPic = $this->gantiPic();

        return [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'tempat' => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'pihak_satu_nama' => ['required', 'string', 'max:255'],
            'pihak_satu_nip' => ['nullable', 'string', 'max:30'],
            'pihak_satu_jabatan' => ['nullable', 'string', 'max:150'],
            // A different PIC must be active; keeping the current one is always allowed,
            // even when that PIC has since been deactivated.
            'pic_id' => $gantiPic
                ? ['required', 'integer', Rule::exists('pics', 'id')->whereNull('deleted_at')]
                : ['nullable', 'integer'],
            // When the PIC changes the service refills Pihak Kedua from the new PIC.
            'pihak_dua_nama' => $gantiPic
                ? ['nullable', 'string', 'max:255']
                : ['required', 'string', 'max:255'],
            'pihak_dua_nip' => ['nullable', 'string', 'max:30'],
            'pihak_dua_jabatan' => ['nullable', 'string', 'max:150'],
            // Only penyerahan has these (they live on the stays).
            'lokasi_penempatan' => $penyerahan
                ? ['required', 'string', 'max:200']
                : ['exclude'],
            'long_lat' => $penyerahan
                ? [
                    'nullable',
                    'string',
                    'max:50',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (PasangRequest::normalisasiKoordinat($value) === null) {
                            $fail('Koordinat tidak valid. Gunakan format "latitude, longitude", misalnya -7.868512, 111.462014.');
                        }
                    },
                ]
                : ['exclude'],
        ];
    }

    /**
     * Validated data in the shape BastDraftService::perbarui() expects
     * (long_lat is converted to "longitude,latitude").
     *
     * @return array<string, mixed>
     */
    public function dataForService(): array
    {
        $data = $this->validated();

        if (array_key_exists('long_lat', $data)) {
            $data['long_lat'] = PasangRequest::normalisasiKoordinat($data['long_lat']);
        }

        return $data;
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
            'pihak_satu_nama' => 'nama Pihak Kesatu',
            'pihak_satu_nip' => 'NIP Pihak Kesatu',
            'pihak_satu_jabatan' => 'jabatan Pihak Kesatu',
            'pic_id' => 'PIC',
            'pihak_dua_nama' => 'nama Pihak Kedua',
            'pihak_dua_nip' => 'NIP Pihak Kedua',
            'pihak_dua_jabatan' => 'jabatan Pihak Kedua',
            'lokasi_penempatan' => 'lokasi instalasi',
            'long_lat' => 'koordinat',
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
            'pihak_satu_nama.required' => 'Nama Pihak Kesatu wajib diisi.',
            'pihak_dua_nama.required' => 'Nama Pihak Kedua wajib diisi.',
            'pic_id.required' => 'PIC wajib dipilih.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
            'lokasi_penempatan.required' => 'Lokasi instalasi wajib diisi.',
        ];
    }

    private function bast(): Bast
    {
        /** @var Bast */
        return $this->route('bast');
    }

    private function gantiPic(): bool
    {
        $picId = $this->input('pic_id');

        return $picId !== null && (int) $picId !== (int) $this->bast()->pic_id;
    }
}
