<?php

namespace App\Http\Requests\Belajar;

use Illuminate\Foundation\Http\FormRequest;

class SavePortalAlumniTracerRequest extends FormRequest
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
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'activity_status' => ['required', 'in:lanjut_pendidikan,bekerja,wirausaha,mencari_kerja,lainnya'],
            'destination_institution' => ['nullable', 'string', 'max:200'],
            'position_or_major' => ['nullable', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'skill_relevance' => ['nullable', 'in:sangat_relevan,relevan,cukup_relevan,tidak_relevan'],
            'income_bracket' => ['nullable', 'in:belum_berpenghasilan,kurang_2jt,2jt_4jt,4jt_7jt,diatas_7jt'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'testimonial_quote' => ['nullable', 'string', 'max:1200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity_status.required' => 'Status aktivitas setelah lulus wajib dipilih.',
            'activity_status.in' => 'Pilihan status aktivitas alumni tidak valid.',
        ];
    }
}
