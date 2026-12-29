<?php

namespace App\Http\Requests\Belajar;

use Illuminate\Foundation\Http\FormRequest;

class StoreLetterRequestFormRequest extends FormRequest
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
            'letter_type' => ['required', 'in:aktif_belajar,mutasi_pindah,keterangan_lulus'],
            'purpose' => ['required', 'string', 'min:5', 'max:240'],
            'destination_institution' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'letter_type.required' => 'Jenis surat yang diajukan wajib dipilih.',
            'letter_type.in' => 'Jenis surat tersebut tidak tersedia pada layanan pengajuan mandiri.',
            'purpose.required' => 'Keperluan pengajuan surat wajib diisi.',
            'purpose.min' => 'Tuliskan keperluan surat minimal 5 karakter.',
        ];
    }
}
