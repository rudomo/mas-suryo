<?php

namespace App\Http\Requests\Distribusi;

use App\Enums\TipeBast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Menambah satu perangkat ke BAST dari halaman detail. Hanya cek format; aturan keadaan data
 * (di gudang, kondisi Baik, perangkat daerah sama, BAST belum selesai, dst.) ada di service.
 */
class BastPerangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.create') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        if ($this->route('bast')?->tipe === TipeBast::Penarikan) {
            return [
                'stay_id' => ['required', 'integer', Rule::exists('distribusi_barangs', 'id')],
            ];
        }

        return [
            'barang_id' => [
                'required',
                'integer',
                Rule::exists('barangs', 'id')->whereNull('deleted_at'),
            ],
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
        ];
    }

    /**
     * Validated data for BastPerangkatService::tambah() (long_lat is converted to "longitude,latitude").
     *
     * @return array<string, mixed>
     */
    public function dataForService(): array
    {
        $data = $this->validated();

        if (array_key_exists('long_lat', $data)) {
            $data['long_lat'] = isset($data['long_lat'])
                ? PasangRequest::normalisasiKoordinat($data['long_lat'])
                : null;
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'barang_id' => 'perangkat',
            'stay_id' => 'perangkat',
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
            'stay_id.required' => 'Pilih perangkat yang akan ditarik.',
            'stay_id.exists' => 'Perangkat tidak ditemukan.',
            'lokasi_penempatan.required' => 'Lokasi instalasi wajib diisi.',
            'lokasi_penempatan.max' => 'Lokasi instalasi maksimal 200 karakter.',
            'long_lat.max' => 'Koordinat terlalu panjang.',
        ];
    }
}
