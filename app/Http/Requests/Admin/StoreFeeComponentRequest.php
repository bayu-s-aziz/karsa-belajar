<?php

namespace App\Http\Requests\Admin;

use App\Models\FeeComponent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeComponentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finance.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var FeeComponent|null $feeComponent */
        $feeComponent = $this->route('feeComponent');

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('fee_components', 'code')->ignore($feeComponent?->id),
            ],
            'name' => ['required', 'string', 'max:160'],
            'education_program_id' => ['nullable', 'integer', 'exists:education_programs,id'],
            'category' => ['required', 'string', 'in:pendaftaran,iuran_bulanan,ujian_praktik,modul_keterampilan,lainnya'],
            'billing_frequency' => ['required', 'string', 'in:sekali,bulanan,semester'],
            'default_amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode komponen biaya wajib diisi.',
            'code.unique' => 'Kode komponen biaya sudah terdaftar.',
            'name.required' => 'Nama komponen biaya wajib diisi.',
            'default_amount.required' => 'Nominal tarif dasar wajib diisi.',
            'default_amount.min' => 'Nominal tarif dasar minimal Rp 0.',
        ];
    }
}
