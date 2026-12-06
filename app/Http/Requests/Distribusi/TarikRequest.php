<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('distribusi.create') ?? false;
    }

    /**
     * Format and range checks only; the state rules (still installed, BAST penyerahan selesai,
     * kondisi not Hilang, date not before tanggal serah, PIC belongs to the PD) are enforced
     * by PenarikanService.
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
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.stay_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('distribusi_barangs', 'id'),
            ],
            'items.*.kondisi_id' => [
                'required',
                'integer',
                Rule::exists('kondisis', 'id'),
            ],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'tempat' => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Validated data in the shape PenarikanService::buat() expects.
     *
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
            'perangkat_daerah_id' => 'perangkat daerah',
            'pic_id' => 'PIC',
            'items' => 'daftar perangkat',
            'items.*.stay_id' => 'perangkat',
            'items.*.kondisi_id' => 'kondisi kembali',
            'tanggal' => 'tanggal penarikan',
            'tempat' => 'tempat ttd BAST',
            'catatan' => 'catatan',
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
            'items.required' => 'Pilih minimal satu perangkat.',
            'items.array' => 'Daftar perangkat tidak valid.',
            'items.min' => 'Pilih minimal satu perangkat.',
            'items.max' => 'Maksimal 100 perangkat dalam satu BAST.',
            'items.*.stay_id.required' => 'Perangkat tidak valid.',
            'items.*.stay_id.distinct' => 'Ada perangkat yang dipilih lebih dari sekali.',
            'items.*.stay_id.exists' => 'Ada perangkat yang tidak ditemukan.',
            'items.*.kondisi_id.required' => 'Kondisi kembali setiap perangkat wajib dipilih.',
            'items.*.kondisi_id.exists' => 'Kondisi kembali tidak valid.',
            'tanggal.required' => 'Tanggal penarikan wajib diisi.',
            'tanggal.date_format' => 'Tanggal penarikan tidak valid.',
            'tempat.required' => 'Tempat ttd BAST wajib diisi.',
            'tempat.max' => 'Tempat ttd BAST maksimal 200 karakter.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
