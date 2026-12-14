<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PasangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.create') ?? false;
    }

    /**
     * Format and range checks only; the state rules (gudang, kondisi Baik, no open stay, PD has a PIC,
     * the chosen BAST is a draft of this PD) are enforced by PenyerahanService. PIC, date and
     * place of a new BAST are filled in by the service.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'barang_id' => [
                'required',
                'integer',
                Rule::exists('barangs', 'id')->whereNull('deleted_at'),
            ],
            'perangkat_daerah_id' => [
                'required',
                'integer',
                Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
            ],
            // Empty = create a new BAST.
            'bast_id' => ['nullable', 'integer', Rule::exists('basts', 'id')],
            'lokasi_penempatan' => ['required', 'string', 'max:200'],
            'long_lat' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (self::normalisasiKoordinat($value) === null) {
                        $fail('Koordinat tidak valid. Gunakan format "latitude, longitude", misalnya -7.868512, 111.462014.');
                    }
                },
            ],
        ];
    }

    /**
     * Validated data in the shape PenyerahanService::buat() expects
     * (long_lat is converted to "longitude,latitude").
     *
     * @return array<string, mixed>
     */
    public function dataForService(): array
    {
        $data = $this->validated();

        $data['long_lat'] = isset($data['long_lat'])
            ? self::normalisasiKoordinat($data['long_lat'])
            : null;

        return $data;
    }

    /**
     * Input is "latitude, longitude" (what Google Maps gives). Returns the stored
     * form "longitude,latitude" without spaces, or null when it is not valid.
     */
    public static function normalisasiKoordinat(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $parts = array_map('trim', explode(',', $value));

        if (count($parts) !== 2) {
            return null;
        }

        [$lat, $lng] = $parts;
        $angka = '/^-?\d{1,3}(\.\d+)?$/';

        if (! preg_match($angka, $lat) || ! preg_match($angka, $lng)) {
            return null;
        }

        if (abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return null;
        }

        return $lng.','.$lat;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'barang_id' => 'perangkat',
            'perangkat_daerah_id' => 'perangkat daerah',
            'bast_id' => 'BAST',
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
            'barang_id.required' => 'Pilih perangkat yang akan dipasang.',
            'barang_id.exists' => 'Perangkat tidak ditemukan atau sudah dihapus.',
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih.',
            'perangkat_daerah_id.exists' => 'Perangkat daerah tidak valid.',
            'bast_id.exists' => 'BAST tidak ditemukan.',
            'lokasi_penempatan.required' => 'Lokasi instalasi wajib diisi.',
            'lokasi_penempatan.max' => 'Lokasi instalasi maksimal 200 karakter.',
            'long_lat.max' => 'Koordinat terlalu panjang.',
        ];
    }
}
