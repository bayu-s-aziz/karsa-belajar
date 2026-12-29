<?php

namespace App\Actions\Assessments;

use App\Models\ProgramLevel;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecuteMassPromotionAction
{
    /**
     * @param  list<int>  $studentIds
     */
    public function execute(
        StudyGroup $fromGroup,
        ProgramLevel $targetLevel,
        StudyGroup $toGroup,
        array $studentIds,
        string $effectiveDate,
        string $reason,
        User $actor,
    ): int {
        if ($fromGroup->education_program_id !== $targetLevel->education_program_id || $toGroup->education_program_id !== $fromGroup->education_program_id) {
            throw ValidationException::withMessages([
                'to_study_group_id' => 'Tingkatan/Fase dan Rombel tujuan harus berasal dari program pendidikan yang sama.',
            ]);
        }

        if ($toGroup->program_level_id !== $targetLevel->id) {
            throw ValidationException::withMessages([
                'to_study_group_id' => 'Rombel tujuan harus sesuai dengan Tingkatan/Fase tujuan yang dipilih.',
            ]);
        }

        return DB::transaction(function () use ($fromGroup, $targetLevel, $toGroup, $studentIds, $effectiveDate, $reason, $actor): int {
            $lockedTarget = StudyGroup::query()->withCount('activeStudents')->lockForUpdate()->findOrFail($toGroup->id);

            $students = Student::query()
                ->whereIn('id', $studentIds)
                ->where('current_study_group_id', $fromGroup->id)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            if ($students->isEmpty()) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Tidak ada Warga Belajar aktif dari rombel asal yang dipilih untuk kenaikan fase.',
                ]);
            }

            if ($lockedTarget->active_students_count + $students->count() > $lockedTarget->capacity) {
                throw ValidationException::withMessages([
                    'to_study_group_id' => "Kapasitas Rombel {$lockedTarget->name} tidak mencukupi (tersedia ".max(0, $lockedTarget->capacity - $lockedTarget->active_students_count).' kursi).',
                ]);
            }

            foreach ($students as $student) {
                StudyGroupEnrollment::query()
                    ->where('student_id', $student->id)
                    ->where('study_group_id', $fromGroup->id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'naik_fase']);

                StudyGroupEnrollment::query()->updateOrCreate(
                    [
                        'study_group_id' => $lockedTarget->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'enrolled_at' => $effectiveDate,
                        'status' => 'aktif',
                    ],
                );

                $student->update([
                    'current_program_level_id' => $targetLevel->id,
                    'current_study_group_id' => $lockedTarget->id,
                ]);

                StudentStatusHistory::query()->create([
                    'student_id' => $student->id,
                    'academic_year_id' => $lockedTarget->academic_year_id,
                    'previous_status' => 'aktif',
                    'new_status' => 'aktif',
                    'from_study_group_id' => $fromGroup->id,
                    'to_study_group_id' => $lockedTarget->id,
                    'effective_date' => $effectiveDate,
                    'reason' => "Kenaikan Tingkatan/Fase ke {$targetLevel->name}: {$reason}",
                    'recorded_by' => $actor->id,
                ]);
            }

            return $students->count();
        });
    }
}
