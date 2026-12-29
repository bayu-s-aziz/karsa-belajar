<?php

namespace App\Http\Requests\Tutor;

use Illuminate\Foundation\Http\FormRequest;

class SaveHomeroomNotesRequest extends FormRequest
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
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'rows.*.homeroom_notes' => ['nullable', 'string', 'max:1000'],
            'rows.*.promotion_decision' => ['required', 'string', 'in:lanjut_semester,naik_fase,lulus,belum_tuntas'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.required' => 'Daftar catatan wali rombel tidak boleh kosong.',
            'rows.*.promotion_decision.in' => 'Pilihan keputusan semester tidak valid.',
        ];
    }
}
