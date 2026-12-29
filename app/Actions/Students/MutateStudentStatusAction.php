<?php

namespace App\Actions\Students;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MutateStudentStatusAction
{
    /**
     * @param  array{
     *     new_status: string,
     *     to_study_group_id?: ?int,
     *     effective_date: string,
     *     reference_number?: ?string,
     *     reason: string,
     *     graduation_date?: ?string,
     *     diploma_serial_number?: ?string
     * }  $data
     */
    public function execute(Student $student, User $actor, array $data): Student
    {
        return DB::transaction(function () use ($student, $actor, $data): Student {
            $activeYear = AcademicYear::query()->where('is_active', true)->first()
                ?? $student->enrolledAcademicYear;

            $previousStatus = $student->status;
            $fromGroupId = $student->current_study_group_id;
            $newStatus = $data['new_status'];
            $toGroupId = array_key_exists('to_study_group_id', $data)
                ? ($data['to_study_group_id'] ?: null)
                : $fromGroupId;

            if ($toGroupId !== null && $toGroupId !== $fromGroupId) {
                $targetGroup = StudyGroup::query()->withCount('activeStudents')->lockForUpdate()->find($toGroupId);
                if (! $targetGroup || $targetGroup->education_program_id !== $student->education_program_id) {
                    throw ValidationException::withMessages([
                        'to_study_group_id' => 'Rombel tujuan harus berasal dari program pendidikan yang sama.',
                    ]);
                }
                if ($targetGroup->active_students_count >= $targetGroup->capacity) {
                    throw ValidationException::withMessages([
                        'to_study_group_id' => "Kapasitas Rombel {$targetGroup->name} sudah penuh.",
                    ]);
                }
            }

            if ($fromGroupId !== null && ($toGroupId !== $fromGroupId || $newStatus !== 'aktif')) {
                StudyGroupEnrollment::query()
                    ->where('student_id', $student->id)
                    ->where('study_group_id', $fromGroupId)
                    ->where('status', 'aktif')
                    ->update([
                        'status' => match ($newStatus) {
                            'lulus' => 'lulus',
                            'mutasi_keluar', 'putus_belajar' => 'keluar',
                            default => $toGroupId !== $fromGroupId ? 'pindah_rombel' : 'aktif',
                        },
                    ]);
            }

            if ($toGroupId !== null && $newStatus === 'aktif') {
                StudyGroupEnrollment::query()->updateOrCreate(
                    [
                        'study_group_id' => $toGroupId,
                        'student_id' => $student->id,
                    ],
                    [
                        'enrolled_at' => $data['effective_date'],
                        'status' => 'aktif',
                    ],
                );
            }

            $updatePayload = [
                'status' => $newStatus,
                'current_study_group_id' => $newStatus === 'aktif' ? $toGroupId : ($newStatus === 'cuti' ? $toGroupId : null),
            ];

            if ($newStatus === 'lulus') {
                $updatePayload['graduation_date'] = $data['graduation_date'] ?? $data['effective_date'];
                if (! empty($data['diploma_serial_number'])) {
                    $updatePayload['diploma_serial_number'] = $data['diploma_serial_number'];
                }
            }

            $student->update($updatePayload);

            if ($student->user) {
                $shouldBeActive = ! in_array($newStatus, ['mutasi_keluar', 'putus_belajar'], true);
                if ($student->user->is_active !== $shouldBeActive) {
                    $student->user->update(['is_active' => $shouldBeActive]);
                }
            }

            StudentStatusHistory::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $activeYear->id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'from_study_group_id' => $fromGroupId,
                'to_study_group_id' => $updatePayload['current_study_group_id'],
                'effective_date' => $data['effective_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'reason' => $data['reason'],
                'recorded_by' => $actor->id,
            ]);

            return $student->fresh();
        });
    }
}
