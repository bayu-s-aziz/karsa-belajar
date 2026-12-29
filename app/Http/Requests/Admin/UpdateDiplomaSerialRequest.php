<?php

namespace App\Http\Requests\Admin;

use App\Models\GraduationRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDiplomaSerialRequest extends FormRequest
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
        /** @var GraduationRecord|null $record */
        $record = $this->route('graduationRecord');

        return [
            'diploma_serial_number' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('graduation_records', 'diploma_serial_number')->ignore($record?->id),
                Rule::unique('students', 'diploma_serial_number')->ignore($record?->student_id),
            ],
            'diploma_issued_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'diploma_serial_number.unique' => 'Nomor Seri Ijazah tersebut sudah terdaftar pada lulusan lain.',
        ];
    }
}
