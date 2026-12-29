<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteMassGraduationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('graduation.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'exists:students,id'],
            'graduation_date' => ['required', 'date'],
            'plenary_meeting_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'diploma_serials' => ['nullable', 'array'],
            'diploma_serials.*' => [
                'nullable',
                'string',
                'max:80',
                'distinct',
                'unique:graduation_records,diploma_serial_number',
                'unique:students,diploma_serial_number',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'Tahun ajaran kelulusan wajib dipilih.',
            'student_ids.required' => 'Pilih minimal satu Warga Belajar untuk diluluskan.',
            'student_ids.min' => 'Pilih minimal satu Warga Belajar untuk diluluskan.',
            'graduation_date.required' => 'Tanggal kelulusan resmi wajib diisi.',
            'diploma_serials.*.distinct' => 'Terdapat duplikasi Nomor Seri Ijazah pada daftar yang dikirim.',
        ];
    }
}
