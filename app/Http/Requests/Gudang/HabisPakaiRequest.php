<?php

namespace App\Http\Requests\Gudang;

use App\Enums\TipeKategori;
use App\Rules\UniqueKodeAset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\KodeAsetFormat;

class HabisPakaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('barangHabisPakai') ? 'habis_pakai.update' : 'habis_pakai.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['kode', 'nama', 'satuan', 'lokasi_simpan'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim($this->input($field));
            }
        }

        $this->merge($trimmed);
    }

    /**
     * `jumlah` (stok awal) is only accepted on create. After that the stock
     * changes only through stok mutasi (tambah, pakai, koreksi).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'kode' => [
                'nullable',
                'string',
                'max:50',
                new KodeAsetFormat(),
                new UniqueKodeAset('barang_habis_pakais', $this->route('barangHabisPakai')?->getKey()),
            ],
            'kategori_barang_id' => [
                'required',
                Rule::exists('kategori_barangs', 'id')->where('tipe', TipeKategori::Consumable->value),
            ],
            'nama' => ['required', 'string', 'max:200'],
            'satuan' => ['required', 'string', 'max:30'],
            'minimal' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999.99'],
            'lokasi_simpan' => ['nullable', 'string', 'max:150'],
        ];

        if (! $this->route('barangHabisPakai')) {
            $rules['jumlah'] = ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999.99'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.max' => 'Kode barang maksimal 50 karakter.',
            'kategori_barang_id.required' => 'Kategori wajib dipilih.',
            'kategori_barang_id.exists' => 'Kategori tidak valid.',
            'nama.required' => 'Nama barang wajib diisi.',
            'nama.max' => 'Nama barang maksimal 200 karakter.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.max' => 'Satuan maksimal 30 karakter.',
            'minimal.required' => 'Stok minimal wajib diisi.',
            'minimal.numeric' => 'Stok minimal harus berupa angka.',
            'minimal.min' => 'Stok minimal tidak boleh negatif.',
            'minimal.decimal' => 'Stok minimal maksimal 2 angka di belakang koma.',
            'minimal.max' => 'Stok minimal terlalu besar.',
            'lokasi_simpan.max' => 'Lokasi simpan maksimal 150 karakter.',
            'jumlah.required' => 'Stok awal wajib diisi.',
            'jumlah.numeric' => 'Stok awal harus berupa angka.',
            'jumlah.min' => 'Stok awal tidak boleh negatif.',
            'jumlah.decimal' => 'Stok awal maksimal 2 angka di belakang koma.',
            'jumlah.max' => 'Stok awal terlalu besar.',
        ];
    }
}
