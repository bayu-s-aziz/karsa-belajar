<?php

namespace App\Actions\Ppdb;

use App\Enums\UserRole;
use App\Models\PpdbApplication;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ConvertApplicantToStudentAction
{
    public function __construct(
        private readonly SequenceGeneratorService $sequence,
    ) {}

    public function execute(
        PpdbApplication $application,
        User $actor,
        bool $createPortalAccount = true,
    ): Student {
        return DB::transaction(function () use ($application, $actor, $createPortalAccount): Student {
            $lockedApp = PpdbApplication::query()
                ->with(['wave', 'documents'])
                ->where('id', $application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApp->status !== 'diterima' || $lockedApp->converted_student_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pendaftar berstatus Diterima dan belum dikonversi yang dapat dipindahkan ke Buku Induk Warga Belajar.',
                ]);
            }

            if (Student::query()->where('nik', $lockedApp->nik)->exists()) {
                throw ValidationException::withMessages([
                    'nik' => "NIK {$lockedApp->nik} sudah terdaftar di Buku Induk Warga Belajar.",
                ]);
            }

            if ($lockedApp->nisn && Student::query()->where('nisn', $lockedApp->nisn)->exists()) {
                throw ValidationException::withMessages([
                    'nisn' => "NISN {$lockedApp->nisn} sudah terdaftar di Buku Induk Warga Belajar.",
                ]);
            }

            $levelId = $lockedApp->assigned_program_level_id ?? $lockedApp->target_program_level_id;
            if (! $levelId) {
                throw ValidationException::withMessages([
                    'assigned_program_level_id' => 'Tingkatan / Fase penempatan harus ditetapkan sebelum konversi.',
                ]);
            }

            $studyGroup = $lockedApp->assigned_study_group_id
                ? StudyGroup::query()->withCount('activeStudents')->lockForUpdate()->find($lockedApp->assigned_study_group_id)
                : null;

            if ($studyGroup && $studyGroup->active_students_count >= $studyGroup->capacity) {
                throw ValidationException::withMessages([
                    'assigned_study_group_id' => "Kapasitas Rombel {$studyGroup->name} sudah penuh.",
                ]);
            }

            $yearPrefix = now()->format('Y');
            $programPart = str_pad((string) $lockedApp->education_program_id, 2, '0', STR_PAD_LEFT);
            $nisLocal = $this->generateUniqueNis($yearPrefix, $programPart);

            $portalUser = null;
            if ($createPortalAccount) {
                $emailCandidate = $lockedApp->email && ! User::query()->where('email', $lockedApp->email)->exists()
                    ? $lockedApp->email
                    : null;

                $portalUser = User::query()->create([
                    'name' => $lockedApp->full_name,
                    'username' => $nisLocal,
                    'email' => $emailCandidate,
                    'phone' => $lockedApp->phone,
                    'password' => Hash::make($lockedApp->birth_date->format('dmY')),
                    'is_active' => true,
                ]);
                $portalUser->forceFill(['email_verified_at' => now()])->save();
                $portalUser->syncRoles([UserRole::WargaBelajar->value]);
            }

            $student = Student::query()->create([
                'user_id' => $portalUser?->id,
                'nis_local' => $nisLocal,
                'nisn' => $lockedApp->nisn,
                'nik' => $lockedApp->nik,
                'kk_number' => $lockedApp->kk_number,
                'full_name' => $lockedApp->full_name,
                'gender' => $lockedApp->gender,
                'birth_place' => $lockedApp->birth_place,
                'birth_date' => $lockedApp->birth_date,
                'religion' => $lockedApp->religion,
                'marital_status' => $lockedApp->marital_status,
                'occupation' => $lockedApp->occupation,
                'phone' => $lockedApp->phone,
                'email' => $lockedApp->email,
                'address' => $lockedApp->address,
                'village' => $lockedApp->village,
                'district' => $lockedApp->district,
                'city' => $lockedApp->city,
                'province' => $lockedApp->province,
                'postal_code' => $lockedApp->postal_code,
                'education_program_id' => $lockedApp->education_program_id,
                'current_program_level_id' => $levelId,
                'current_study_group_id' => $studyGroup?->id,
                'enrolled_academic_year_id' => $lockedApp->wave->academic_year_id,
                'entry_date' => now()->toDateString(),
                'entry_type' => $lockedApp->applicant_type === 'pindahan' ? 'pindahan' : ($lockedApp->applicant_type === 'putus_sekolah' ? 'kembali_belajar' : 'baru'),
                'preferred_learning_mode' => $lockedApp->preferred_learning_mode,
                'dapodik_sync_status' => ($lockedApp->kk_number && $lockedApp->nik) ? 'lengkap' : 'belum_lengkap',
                'status' => 'aktif',
            ]);

            if ($studyGroup) {
                StudyGroupEnrollment::query()->create([
                    'study_group_id' => $studyGroup->id,
                    'student_id' => $student->id,
                    'enrolled_at' => now()->toDateString(),
                    'status' => 'aktif',
                ]);
            }

            StudentGuardian::query()->create([
                'student_id' => $student->id,
                'relationship' => $lockedApp->guardian_relationship ?: 'wali',
                'full_name' => $lockedApp->guardian_name,
                'nik' => $lockedApp->guardian_nik,
                'phone' => $lockedApp->guardian_phone,
                'occupation' => $lockedApp->guardian_occupation,
                'is_primary_contact' => true,
            ]);

            // Tautkan dokumen privat pendaftar ke Buku Induk WB tanpa menggandakan berkas fisik di disk
            foreach ($lockedApp->documents as $doc) {
                $doc->update([
                    'documentable_type' => Student::class,
                    'documentable_id' => $student->id,
                ]);
            }

            StudentStatusHistory::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $lockedApp->wave->academic_year_id,
                'previous_status' => null,
                'new_status' => 'aktif',
                'from_study_group_id' => null,
                'to_study_group_id' => $studyGroup?->id,
                'effective_date' => now()->toDateString(),
                'reference_number' => $lockedApp->registration_number,
                'reason' => "Diterima dan dikonversi ke Buku Induk melalui PPDB ({$lockedApp->registration_number}).",
                'recorded_by' => $actor->id,
            ]);

            $lockedApp->update([
                'status' => 'dikonversi_wb',
                'converted_student_id' => $student->id,
            ]);

            return $student;
        });
    }

    private function generateUniqueNis(string $year, string $programPart): string
    {
        do {
            $raw = $this->sequence->nextCode('NIS', "{$year}{$programPart}", 3);
            $parts = explode('-', $raw);
            $candidate = $year.$programPart.end($parts);
        } while (Student::query()->where('nis_local', $candidate)->exists());

        return $candidate;
    }
}
