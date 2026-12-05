<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerpasangUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.update') ?? false;
    }

    /**
     * Format checks only; the state rules (still installed, kondisi only before the BAST is
     * closed, no Hilang) are enforced by DistribusiBarangService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Not sent when the BAST is closed (the field is disabled then).
            'kondisi_id' => ['nullable', 'integer', Rule::exists('kondisis', 'id')],
            'lokasi_penempatan' => ['required', 'string', 'max:200'],
            'long_lat' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (PasangRequest::normalisasiKoordinat($value) === null) {
                        $fail('Koordinat tidak valid. Gunakan format "latitude, longitude", misalnya -7.868512, 111.462014.');
                    }
                },
            ],
            'catatan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * Validated data in the shape DistribusiBarangService::ubah() expects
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
            'kondisi_id' => 'kondisi',
            'lokasi_penempatan' => 'lokasi instalasi',
            'long_lat' => 'koordinat',
            'catatan' => 'catatan perubahan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lokasi_penempatan.required' => 'Lokasi instalasi wajib diisi.',
            'catatan.required' => 'Catatan perubahan wajib diisi.',
        ];
    }
}
