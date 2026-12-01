<?php

namespace App\Http\Requests\Pic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('pic') ? 'pic.update' : 'pic.create';

        return $this->user()?->can($permission) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['nama', 'jabatan'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $clean[$field] = $value === '' ? null : $value;
            }
        }

        // NIP and telp are stored without spaces (e.g. 197804122005011008).
        foreach (['nip', 'telp'] as $field) {
            if (is_string($this->input($field))) {
                $value = preg_replace('/\s+/', '', $this->input($field));
                $clean[$field] = $value === '' ? null : $value;
            }
        }

        $this->merge($clean);
    }

    /**
     * The same person may be PIC of several perangkat daerah, so a NIP only has to be
     * unique within one perangkat daerah. Deleted PICs do not count.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $ignoreId = $this->route('pic')?->id;

        return [
            'perangkat_daerah_id' => [
                'required',
                Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
            ],
            'nama' => ['nullable', 'string', 'max:150'],
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('pics', 'nip')
                    ->where(fn ($query) => $query
                        ->where('perangkat_daerah_id', $this->input('perangkat_daerah_id'))
                        ->whereNull('deleted_at'))
                    ->ignore($ignoreId),
            ],
            'telp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-().]+$/'],
            'jabatan' => ['nullable', 'string', 'max:150'],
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
            'nama.max' => 'Nama maksimal 150 karakter.',
            'nip.max' => 'NIP maksimal 30 karakter.',
            'nip.unique' => 'NIP ini sudah terdaftar sebagai PIC di perangkat daerah yang sama.',
            'telp.max' => 'Nomor telepon maksimal 20 karakter.',
            'telp.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda + - ( ) .',
            'jabatan.max' => 'Jabatan maksimal 150 karakter.',
        ];
    }
}
