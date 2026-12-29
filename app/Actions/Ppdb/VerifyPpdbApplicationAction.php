<?php

namespace App\Actions\Ppdb;

use App\Models\PpdbApplication;
use App\Models\ProgramLevel;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyPpdbApplicationAction
{
    /**
     * @param  array{
     *     status: string,
     *     revision_notes?: ?string,
     *     rejection_reason?: ?string,
     *     assigned_program_level_id?: ?int,
     *     assigned_study_group_id?: ?int,
     *     document_reviews?: array<int, array{id: int, verification_status: string, verification_notes?: ?string}>
     * }  $data
     */
    public function execute(PpdbApplication $application, User $verifier, array $data): PpdbApplication
    {
        if ($application->status === 'dikonversi_wb') {
            throw ValidationException::withMessages([
                'status' => 'Pendaftar sudah dikonversi ke Buku Induk Warga Belajar dan tidak dapat diverifikasi ulang.',
            ]);
        }

        return DB::transaction(function () use ($application, $verifier, $data): PpdbApplication {
            if (! empty($data['document_reviews'])) {
                foreach ($data['document_reviews'] as $review) {
                    $doc = $application->documents()->where('id', $review['id'])->first();
                    if ($doc) {
                        $doc->update([
                            'verification_status' => $review['verification_status'],
                            'verification_notes' => $review['verification_notes'] ?? null,
                            'verified_by' => $verifier->id,
                            'verified_at' => now(),
                        ]);
                    }
                }
            }

            $status = $data['status'];
            $assignedLevelId = $data['assigned_program_level_id'] ?? null;
            $assignedGroupId = $data['assigned_study_group_id'] ?? null;

            if ($status === 'diterima') {
                if (! $assignedLevelId) {
                    throw ValidationException::withMessages([
                        'assigned_program_level_id' => 'Tingkatan / Fase penempatan wajib dipilih saat menerima pendaftar.',
                    ]);
                }

                $levelValid = ProgramLevel::query()
                    ->where('id', $assignedLevelId)
                    ->where('education_program_id', $application->education_program_id)
                    ->exists();

                if (! $levelValid) {
                    throw ValidationException::withMessages([
                        'assigned_program_level_id' => 'Tingkatan / Fase yang dipilih tidak sesuai dengan program pendaftar.',
                    ]);
                }

                if ($assignedGroupId) {
                    $group = StudyGroup::query()
                        ->withCount('activeStudents')
                        ->find($assignedGroupId);

                    if (! $group || $group->education_program_id !== $application->education_program_id) {
                        throw ValidationException::withMessages([
                            'assigned_study_group_id' => 'Rombel penempatan tidak sesuai dengan program pendidikan pendaftar.',
                        ]);
                    }

                    if ($group->active_students_count >= $group->capacity) {
                        throw ValidationException::withMessages([
                            'assigned_study_group_id' => "Kapasitas Rombel {$group->name} sudah penuh ({$group->capacity} WB).",
                        ]);
                    }
                }
            }

            $application->update([
                'status' => $status,
                'revision_notes' => $status === 'perlu_revisi' ? ($data['revision_notes'] ?? null) : null,
                'rejection_reason' => $status === 'ditolak' ? ($data['rejection_reason'] ?? null) : null,
                'assigned_program_level_id' => $status === 'diterima' ? $assignedLevelId : $application->assigned_program_level_id,
                'assigned_study_group_id' => $status === 'diterima' ? $assignedGroupId : $application->assigned_study_group_id,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ]);

            return $application->fresh();
        });
    }
}
