<?php

namespace App\Http\Requests\Ppdb;

use Illuminate\Foundation\Http\FormRequest;

class StorePpdbApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isOffline = $this->routeIs('admin.ppdb.offline.store');

        return [
            'ppdb_wave_id' => ['required', 'integer', 'exists:ppdb_waves,id'],
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'target_program_level_id' => ['nullable', 'integer', 'exists:program_levels,id'],
            'applicant_type' => ['required', 'string', 'in:reguler,pindahan,putus_sekolah'],
            'preferred_learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],

            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'nik' => ['required', 'digits:16'],
            'kk_number' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits:10'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'religion' => ['required', 'string', 'max:30'],
            'marital_status' => ['required', 'string', 'in:belum_kawin,kawin,cerai_hidup,cerai_mati'],
            'occupation' => ['nullable', 'string', 'max:80'],
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'min:6', 'max:500'],
            'rt_rw' => ['nullable', 'string', 'max:15'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],

            'previous_school_name' => ['nullable', 'string', 'max:150'],
            'previous_school_npsn' => ['nullable', 'string', 'max:12'],
            'last_education_completed' => ['nullable', 'string', 'max:60'],
            'leave_year' => ['nullable', 'integer', 'min:1970', 'max:2030'],
            'drop_out_reason' => ['nullable', 'string', 'max:1000'],

            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'guardian_name' => ['required', 'string', 'min:3', 'max:150'],
            'guardian_relationship' => ['required', 'string', 'in:ayah,ibu,wali,pasangan,orang_tua'],
            'guardian_nik' => ['nullable', 'digits:16'],
            'guardian_phone' => ['required', 'string', 'min:8', 'max:30'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'economic_condition' => ['required', 'string', 'in:umum,yatim_piatu,dhuafa,penerima_bansos'],

            'doc_kk' => [$isOffline ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_akta_lahir' => [$isOffline ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_ktp_kia' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_pas_foto' => [$isOffline ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'doc_ijazah_rapor' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_surat_pindah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ppdb_wave_id' => 'gelombang PPDB',
            'education_program_id' => 'program pendidikan',
            'full_name' => 'nama lengkap calon WB',
            'nik' => 'NIK',
            'kk_number' => 'nomor Kartu Keluarga',
            'nisn' => 'NISN',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'guardian_name' => 'nama orang tua/wali',
            'guardian_phone' => 'telepon orang tua/wali',
            'doc_kk' => 'berkas Kartu Keluarga (KK)',
            'doc_akta_lahir' => 'berkas Akta Kelahiran',
            'doc_pas_foto' => 'pas foto',
            'doc_ijazah_rapor' => 'berkas Ijazah / Rapor terakhir',
            'doc_surat_pindah' => 'berkas Surat Pindah',
        ];
    }
}
