<?php

namespace App\Http\Requests\Distribusi;

// use App\Enums\StatusBast;
use App\Models\Bast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BastFileRequest extends FormRequest
{
    /**
     * Unggah pertama dan penggantian saat draft/terunggah: bast.update. Unggah ulang setelah
     * selesai: bast.reupload. "Upload dan Selesai" juga butuh bast.close.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $boleh = $this->bast()->sudahSelesai()
           ? $user->can('bast.reupload')
           : $user->can('bast.update');

        return $boleh && (! $this->boolean('selesai') || $user->can('bast.close'));
    }

    /**
     * Format checks only; the state rules (draft/terunggah/selesai, the non-Baik block) are
     * enforced by BastFileService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'selesai' => ['nullable', 'boolean'],
            // Kehilangan letter only: the complete letter number as typed (ignored for other types).
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            // Wajib saat mengganti berkas BAST yang sudah selesai.
            'alasan' => [
            Rule::requiredIf(fn (): bool => $this->bast()->sudahSelesai()),
                'nullable', 'string', 'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'berkas',
            'alasan' => 'alasan penggantian',
            'nomor_surat' => 'nomor surat',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas BAST yang sudah ditandatangani.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 5 MB).',
            'file.mimes' => 'Berkas harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'alasan.required' => 'Alasan penggantian berkas wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 100 karakter.',
        ];
    }

    private function bast(): Bast
    {
        /** @var Bast */
        return $this->route('bast');
    }
}
