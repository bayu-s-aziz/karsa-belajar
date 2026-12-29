<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteMassPromotionRequest extends FormRequest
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
            'from_study_group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'target_program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'to_study_group_id' => ['required', 'integer', 'exists:study_groups,id', 'different:from_study_group_id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'exists:students,id'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_study_group_id.required' => 'Rombel asal wajib dipilih.',
            'target_program_level_id.required' => 'Tingkatan/Fase tujuan wajib dipilih.',
            'to_study_group_id.required' => 'Rombel tujuan wajib dipilih.',
            'to_study_group_id.different' => 'Rombel tujuan tidak boleh sama dengan rombel asal.',
            'student_ids.required' => 'Pilih minimal satu Warga Belajar untuk dinaikkan fase.',
            'student_ids.min' => 'Pilih minimal satu Warga Belajar untuk dinaikkan fase.',
            'effective_date.required' => 'Tanggal efektif kenaikan fase wajib diisi.',
            'reason.required' => 'Keterangan dasar rapat/kenaikan fase wajib diisi.',
        ];
    }
}
