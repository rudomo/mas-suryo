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
     * Format and range checks only; the state rules (gudang, kondisi Baik, no open
     * stay, PIC belongs to the PD) are enforced by PenyerahanService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'perangkat_daerah_id' => [
                'required',
                'integer',
                Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
            ],
            'pic_id' => [
                'required',
                'integer',
                Rule::exists('pics', 'id')->whereNull('deleted_at'),
            ],
            'barang_ids' => ['required', 'array', 'min:1', 'max:100'],
            'barang_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('barangs', 'id')->whereNull('deleted_at'),
            ],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'lokasi_penempatan' => ['required', 'string', 'max:200'],
            'tempat' => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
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
            'perangkat_daerah_id' => 'perangkat daerah',
            'pic_id' => 'PIC',
            'barang_ids' => 'daftar perangkat',
            'barang_ids.*' => 'perangkat',
            'tanggal' => 'tanggal pemasangan',
            'lokasi_penempatan' => 'lokasi instalasi',
            'tempat' => 'tempat ttd BAST',
            'catatan' => 'catatan',
            'long_lat' => 'koordinat',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih.',
            'perangkat_daerah_id.exists' => 'Perangkat daerah tidak valid.',
            'pic_id.required' => 'PIC wajib dipilih.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
            'barang_ids.required' => 'Pilih minimal satu perangkat.',
            'barang_ids.array' => 'Daftar perangkat tidak valid.',
            'barang_ids.min' => 'Pilih minimal satu perangkat.',
            'barang_ids.max' => 'Maksimal 100 perangkat dalam satu BAST.',
            'barang_ids.*.integer' => 'Perangkat tidak valid.',
            'barang_ids.*.distinct' => 'Ada perangkat yang dipilih lebih dari sekali.',
            'barang_ids.*.exists' => 'Ada perangkat yang tidak ditemukan atau sudah dihapus.',
            'tanggal.required' => 'Tanggal pemasangan wajib diisi.',
            'tanggal.date_format' => 'Tanggal pemasangan tidak valid.',
            'lokasi_penempatan.required' => 'Lokasi instalasi wajib diisi.',
            'lokasi_penempatan.max' => 'Lokasi instalasi maksimal 200 karakter.',
            'tempat.required' => 'Tempat ttd BAST wajib diisi.',
            'tempat.max' => 'Tempat ttd BAST maksimal 200 karakter.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'long_lat.max' => 'Koordinat terlalu panjang.',
        ];
    }
}
