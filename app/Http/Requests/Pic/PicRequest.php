<?php

namespace App\Http\Requests\Pic;

use App\Models\Pic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pic.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'perangkat_daerah_id' => [
                'required',
                Rule::exists('perangkat_daerahs', 'id')->whereNull('deleted_at'),
                function (string $attribute, mixed $value, \Closure $fail) {
                    /** @var Pic $pic */
                    $pic = $this->route('pic');

                    // The same person cannot be PIC twice in one perangkat daerah.
                    $duplicate = Pic::query()
                        ->where('perangkat_daerah_id', $value)
                        ->where('id', '!=', $pic->id)
                        ->where(function ($q) use ($pic) {
                            $q->when($pic->user_id, fn ($w) => $w->orWhere('user_id', $pic->user_id))
                                ->when($pic->nip, fn ($w) => $w->orWhere('nip', $pic->nip));
                        })
                        ->exists();

                    if ($duplicate) {
                        $fail('PIC ini sudah terdaftar di perangkat daerah tersebut.');
                    }
                },
            ],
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
        ];
    }
}
