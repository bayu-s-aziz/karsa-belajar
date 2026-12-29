<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveUpkExamScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('upk.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'passing_threshold' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'rows.*.exam_number' => ['nullable', 'string', 'max:40'],
            'rows.*.written_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.practical_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'Tahun ajaran UPK wajib dipilih.',
            'subject_id.required' => 'Mata pelajaran UPK wajib dipilih.',
            'rows.required' => 'Daftar peserta UPK tidak boleh kosong.',
            'rows.*.written_score.numeric' => 'Nilai tulis UPK harus berupa angka 0–100.',
            'rows.*.practical_score.numeric' => 'Nilai praktik UPK harus berupa angka 0–100.',
        ];
    }
}
