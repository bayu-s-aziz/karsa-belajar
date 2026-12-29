<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOfficialLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('letters.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'letter_type' => ['required', 'in:aktif_belajar,mutasi_pindah,tugas_tutor,undangan_resmi,keterangan_lulus'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'recipient_student_id' => ['nullable', 'integer', 'exists:students,id', 'required_if:letter_type,aktif_belajar,mutasi_pindah,keterangan_lulus'],
            'recipient_tutor_id' => ['nullable', 'integer', 'exists:tutors,id', 'required_if:letter_type,tugas_tutor'],
            'recipient_name' => ['nullable', 'string', 'max:180', 'required_if:letter_type,undangan_resmi'],
            'recipient_subtitle' => ['nullable', 'string', 'max:180'],
            'subject' => ['required', 'string', 'min:4', 'max:240'],
            'purpose' => ['nullable', 'string', 'max:240'],
            'destination_institution' => ['nullable', 'string', 'max:200'],
            'event_or_effective_date' => ['nullable', 'date'],
            'event_time_or_duration' => ['nullable', 'string', 'max:120'],
            'event_location' => ['nullable', 'string', 'max:200'],
            'body_notes' => ['nullable', 'string', 'max:2000'],
            'issued_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'letter_type.required' => 'Jenis surat resmi wajib dipilih.',
            'recipient_student_id.required_if' => 'Warga Belajar penerima wajib dipilih untuk jenis surat ini.',
            'recipient_tutor_id.required_if' => 'Pendidik / Tutor penerima wajib dipilih untuk Surat Tugas.',
            'recipient_name.required_if' => 'Nama pihak penerima undangan wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
        ];
    }
}
