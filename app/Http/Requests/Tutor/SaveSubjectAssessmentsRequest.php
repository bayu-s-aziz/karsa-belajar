<?php

namespace App\Http\Requests\Tutor;

use Illuminate\Foundation\Http\FormRequest;

class SaveSubjectAssessmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kktp' => ['required', 'numeric', 'min:0', 'max:100'],
            'regenerate_descriptions' => ['sometimes', 'boolean'],
            'lock_scores' => ['sometimes', 'boolean'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'rows.*.formative_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.summative_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.practical_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.competency_description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kktp.required' => 'Nilai KKTP minimal ketuntasan wajib diisi.',
            'kktp.between' => 'Nilai KKTP harus berada di antara 0 hingga 100.',
            'rows.required' => 'Daftar nilai Warga Belajar tidak boleh kosong.',
            'rows.*.formative_score.numeric' => 'Nilai formatif harus berupa angka (0–100).',
            'rows.*.formative_score.min' => 'Nilai formatif minimal 0.',
            'rows.*.formative_score.max' => 'Nilai formatif maksimal 100.',
            'rows.*.summative_score.numeric' => 'Nilai sumatif harus berupa angka (0–100).',
            'rows.*.summative_score.min' => 'Nilai sumatif minimal 0.',
            'rows.*.summative_score.max' => 'Nilai sumatif maksimal 100.',
            'rows.*.practical_score.numeric' => 'Nilai praktik harus berupa angka (0–100).',
            'rows.*.practical_score.min' => 'Nilai praktik minimal 0.',
            'rows.*.practical_score.max' => 'Nilai praktik maksimal 100.',
        ];
    }
}
