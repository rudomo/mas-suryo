<?php

namespace App\Http\Requests\Distribusi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HilangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hilang.record') ?? false;
    }

    /**
     * Format and range checks only; the state rules (still installed, BAST penyerahan selesai, not
     * yet Hilang, dates, PIC belongs to the PD, the letter is still a draft) are enforced by
     * HilangService. With surat_id the devices are added to that draft letter and only stay_ids and
     * kronologi are used; without it a new letter is created and the other fields are required.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $baru = ! $this->filled('surat_id');

        return [
            'surat_id' => ['nullable', 'integer', Rule::exists('basts', 'id')],
            'stay_ids' => ['required', 'array', 'min:1', 'max:100'],
            'stay_ids.*' => ['required', 'integer', 'distinct', Rule::exists('distribusi_barangs', 'id')],
            'kronologi' => ['nullable', 'string', 'max:1000'],
            'perangkat_daerah_id' => [
                Rule::requiredIf($baru),
                'nullable',
                'integer',
                Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
            ],
            'pic_id' => [
                Rule::requiredIf($baru),
                'nullable',
                'integer',
                Rule::exists('pics', 'id')->whereNull('deleted_at'),
            ],
            'tanggal' => [Rule::requiredIf($baru), 'nullable', 'date_format:Y-m-d'],
            'tempat' => [Rule::requiredIf($baru), 'nullable', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tanggal_hilang' => [Rule::requiredIf($baru), 'nullable', 'date_format:Y-m-d'],
            'nomor_urut' => ['nullable', 'regex:/^\d{1,5}$/'],
        ];
    }

    /**
     * Validated data in the shape HilangService::laporPd() / tambahkan() expect.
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
            'surat_id' => 'surat kehilangan',
            'stay_ids' => 'daftar perangkat',
            'stay_ids.*' => 'perangkat',
            'kronologi' => 'kronologi',
            'perangkat_daerah_id' => 'perangkat daerah',
            'pic_id' => 'PIC',
            'tanggal' => 'tanggal surat',
            'tempat' => 'tempat ttd surat',
            'catatan' => 'catatan',
            'tanggal_hilang' => 'tanggal kehilangan',
            'nomor_urut' => 'nomor urut surat',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'surat_id.exists' => 'Surat kehilangan tidak ditemukan.',
            'stay_ids.required' => 'Pilih minimal satu perangkat.',
            'stay_ids.array' => 'Daftar perangkat tidak valid.',
            'stay_ids.min' => 'Pilih minimal satu perangkat.',
            'stay_ids.max' => 'Maksimal 100 perangkat dalam satu surat.',
            'stay_ids.*.distinct' => 'Ada perangkat yang dipilih lebih dari sekali.',
            'stay_ids.*.exists' => 'Ada perangkat yang tidak ditemukan.',
            'kronologi.max' => 'Kronologi maksimal 1000 karakter.',
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih.',
            'perangkat_daerah_id.exists' => 'Perangkat daerah tidak valid.',
            'pic_id.required' => 'PIC wajib dipilih.',
            'pic_id.exists' => 'PIC tidak valid atau sudah tidak aktif.',
            'tanggal.required' => 'Tanggal surat wajib diisi.',
            'tanggal.date_format' => 'Tanggal surat tidak valid.',
            'tempat.required' => 'Tempat ttd surat wajib diisi.',
            'tempat.max' => 'Tempat ttd surat maksimal 200 karakter.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'tanggal_hilang.required' => 'Tanggal kehilangan wajib diisi.',
            'tanggal_hilang.date_format' => 'Tanggal kehilangan tidak valid.',
            'nomor_urut.regex' => 'Nomor urut surat harus berupa angka (maksimal 5 digit).',
        ];
    }
}
