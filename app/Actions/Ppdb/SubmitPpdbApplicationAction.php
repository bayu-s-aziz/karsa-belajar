<?php

namespace App\Actions\Ppdb;

use App\Models\DocumentVerification;
use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use App\Models\PpdbApplication;
use App\Models\PpdbWave;
use App\Models\User;
use App\Services\PrivateDocumentService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitPpdbApplicationAction
{
    /**
     * @var array<string, string>
     */
    public const UPLOAD_FIELD_TO_CATEGORY = [
        'doc_kk' => 'kk',
        'doc_akta_lahir' => 'akta_lahir',
        'doc_ktp_kia' => 'ktp_kia',
        'doc_pas_foto' => 'pas_foto',
        'doc_ijazah_rapor' => 'ijazah_sebelumnya',
        'doc_surat_pindah' => 'surat_pindah',
    ];

    public function __construct(
        private readonly SequenceGeneratorService $sequence,
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function execute(
        array $data,
        array $files,
        string $entryChannel = 'online',
        ?User $creator = null,
        ?string $ipAddress = null,
    ): PpdbApplication {
        $wave = PpdbWave::query()->findOrFail($data['ppdb_wave_id']);
        $program = EducationProgram::query()->findOrFail($data['education_program_id']);

        if ($entryChannel === 'online') {
            $institution = InstitutionProfile::query()->first();
            if ($institution && ! $institution->ppdb_is_open) {
                throw ValidationException::withMessages([
                    'ppdb_wave_id' => 'Pendaftaran PPDB daring saat ini sedang ditutup sementara.',
                ]);
            }

            if (! $wave->is_active) {
                throw ValidationException::withMessages([
                    'ppdb_wave_id' => 'Gelombang pendaftaran yang dipilih sudah tidak aktif.',
                ]);
            }

            if (! $program->is_active || ! $program->is_accepting_ppdb) {
                throw ValidationException::withMessages([
                    'education_program_id' => 'Program pendidikan yang dipilih belum membuka pendaftaran.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $files, $entryChannel, $creator, $ipAddress, $wave, $program): PpdbApplication {
            $registrationNumber = $this->sequence->nextCode('PPDB', now()->format('Y'), 4);

            $application = PpdbApplication::query()->create([
                'registration_number' => $registrationNumber,
                'ppdb_wave_id' => $wave->id,
                'education_program_id' => $program->id,
                'target_program_level_id' => $data['target_program_level_id'] ?? null,
                'entry_channel' => $entryChannel,
                'applicant_type' => $data['applicant_type'],
                'full_name' => $data['full_name'],
                'nik' => $data['nik'],
                'kk_number' => $data['kk_number'] ?? null,
                'nisn' => $data['nisn'] ?? null,
                'gender' => $data['gender'],
                'birth_place' => $data['birth_place'],
                'birth_date' => $data['birth_date'],
                'religion' => $data['religion'] ?? 'Islam',
                'marital_status' => $data['marital_status'] ?? 'belum_kawin',
                'occupation' => $data['occupation'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'rt_rw' => $data['rt_rw'] ?? null,
                'village' => $data['village'] ?? null,
                'district' => $data['district'] ?? null,
                'city' => $data['city'],
                'province' => $data['province'],
                'postal_code' => $data['postal_code'] ?? null,
                'previous_school_name' => $data['previous_school_name'] ?? null,
                'previous_school_npsn' => $data['previous_school_npsn'] ?? null,
                'last_education_completed' => $data['last_education_completed'] ?? null,
                'leave_year' => $data['leave_year'] ?? null,
                'drop_out_reason' => $data['drop_out_reason'] ?? null,
                'preferred_learning_mode' => $data['preferred_learning_mode'],
                'father_name' => $data['father_name'] ?? null,
                'mother_name' => $data['mother_name'] ?? null,
                'guardian_name' => $data['guardian_name'],
                'guardian_relationship' => $data['guardian_relationship'] ?? 'orang_tua',
                'guardian_nik' => $data['guardian_nik'] ?? null,
                'guardian_phone' => $data['guardian_phone'],
                'guardian_occupation' => $data['guardian_occupation'] ?? null,
                'economic_condition' => $data['economic_condition'] ?? 'umum',
                'status' => 'menunggu_verifikasi',
                'created_by' => $creator?->id,
                'ip_address' => $ipAddress,
            ]);

            foreach (self::UPLOAD_FIELD_TO_CATEGORY as $field => $category) {
                $file = $files[$field] ?? null;
                if ($file instanceof UploadedFile) {
                    $doc = $this->privateDocuments->storeUploadedFile($file, $category, $application, $creator);
                    $doc->update(['verification_status' => 'menunggu']);
                }
            }

            $institution = InstitutionProfile::query()->first();
            $verificationCode = 'KRS-'.str_replace('-', '', $registrationNumber);

            DocumentVerification::query()->create([
                'verification_code' => $verificationCode,
                'document_type' => 'bukti_ppdb',
                'verifiable_type' => PpdbApplication::class,
                'verifiable_id' => $application->id,
                'document_number' => $registrationNumber,
                'holder_name' => $application->full_name,
                'holder_identifier_masked' => "{$program->name} • {$wave->name}",
                'summary_json' => [
                    'Program' => $program->name,
                    'Gelombang' => $wave->name,
                    'Jalur' => $entryChannel === 'online' ? 'Pendaftaran Online' : 'Input Sekretariat (Offline)',
                ],
                'issued_at' => now(),
                'signer_name' => $institution?->headmaster_name ?? 'Panitia PPDB PKBM',
                'signer_role' => 'Panitia PPDB '.($institution?->short_name ?? 'Karsa Belajar'),
                'status' => 'valid',
            ]);

            return $application;
        });
    }
}
