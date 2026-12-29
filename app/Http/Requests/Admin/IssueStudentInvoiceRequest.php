<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class IssueStudentInvoiceRequest extends FormRequest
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
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'target_mode' => ['required', 'string', 'in:satuan,rombel'],
            'student_id' => ['required_if:target_mode,satuan', 'nullable', 'integer', 'exists:students,id'],
            'study_group_id' => ['required_if:target_mode,rombel', 'nullable', 'integer', 'exists:study_groups,id'],
            'fee_component_id' => ['nullable', 'integer', 'exists:fee_components,id'],
            'title' => ['required', 'string', 'max:180'],
            'period_label' => ['nullable', 'string', 'max:80'],
            'due_date' => ['required', 'date'],
            'gross_amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:400'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required_if' => 'Pilih Warga Belajar penerima tagihan.',
            'study_group_id.required_if' => 'Pilih Rombongan Belajar tujuan penerbitan massal.',
            'title.required' => 'Judul tagihan pendidikan wajib diisi.',
            'due_date.required' => 'Tanggal jatuh tempo tagihan wajib diisi.',
            'gross_amount.required' => 'Nominal tagihan bruto wajib diisi.',
        ];
    }
}
