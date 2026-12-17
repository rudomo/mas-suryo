<?php

namespace App\Http\Requests\Gudang;

use App\Enums\TipeKategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\UniqueKodeAset;
use App\Models\Kondisi;
use App\Rules\KodeAsetFormat;

class PerangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('barang') ? 'barang.update' : 'barang.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['nama', 'serial', 'kode', 'lokasi'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim($this->input($field));
            }
        }

        $this->merge($trimmed);
    }

    /**
     * Unique rules also see soft-deleted rows, because the database unique
     * indexes on serial and kode still hold them.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kategori_barang_id' => [
                'required',
                Rule::exists('kategori_barangs', 'id')->where('tipe', TipeKategori::NonConsumable->value),
            ],
            'nama' => ['required', 'string', 'max:200'],
            'lokasi' => ['required', 'string', 'max:150'],
            'serial' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('barangs', 'serial')->ignore($this->route('barang')),
            ],
                'kode' => [
                'required',
                'string',
                'max:50',
                new KodeAsetFormat(),
                new UniqueKodeAset('barangs', $this->route('barang')?->getKey()),
            ],
            // Only a new device picks its kondisi here; later changes go through the Ubah Kondisi action.
            'kondisi_id' => $this->route('barang') ? ['exclude'] : [
                'required',
                // Hilang is only reachable through the Hilang action; a new device cannot start as Rusak Total.
                Rule::exists('kondisis', 'id')->where(fn ($q) => $q->whereNotIn('kondisi', [Kondisi::HILANG, Kondisi::RUSAK_TOTAL])),
            ],
            'tahun' => ['nullable', 'integer', 'between:2000,'.(now()->year + 1)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_barang_id.required' => 'Kategori wajib dipilih.',
            'kategori_barang_id.exists' => 'Kategori tidak valid.',
            'nama.required' => 'Nama perangkat wajib diisi.',
            'nama.max' => 'Nama perangkat maksimal 200 karakter.',
            'lokasi.required' => 'Lokasi wajib diisi.',
            'lokasi.max' => 'Lokasi maksimal 150 karakter.',
            'serial.max' => 'Serial number maksimal 100 karakter.',
            'serial.unique' => 'Serial number sudah digunakan (termasuk data yang sudah dihapus).',
            'kode.required' => 'Kode barang wajib diisi.',
            'kode.max' => 'Kode barang maksimal 50 karakter.',
            'kondisi_id.required' => 'Kondisi wajib dipilih.',
            'kondisi_id.exists' => 'Kondisi tidak valid. Perangkat baru tidak dapat langsung berkondisi Rusak Total atau Hilang.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.between' => 'Tahun tidak valid.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
