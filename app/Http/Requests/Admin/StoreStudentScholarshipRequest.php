<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentScholarshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('scholarships.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'fee_component_id' => ['nullable', 'integer', 'exists:fee_components,id'],
            'aid_category' => ['required', 'string', 'in:yatim_piatu,dhuafa,penerima_bansos,prestasi_akademik,subsidi_silang_lembaga'],
            'public_friendly_label' => ['required', 'string', 'max:160'],
            'discount_type' => ['required', 'string', 'in:pembebasan_penuh,persentase,nominal_tetap'],
            'discount_value' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'submission_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Warga Belajar penerima beasiswa wajib dipilih.',
            'public_friendly_label.required' => 'Label ramah privasi untuk kuitansi wajib diisi.',
            'discount_type.required' => 'Jenis potongan/pembebasan biaya wajib dipilih.',
        ];
    }
}
