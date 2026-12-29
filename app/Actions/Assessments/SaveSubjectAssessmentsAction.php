<?php

namespace App\Actions\Assessments;

use App\Models\CurriculumSkkAllocation;
use App\Models\Student;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSubjectAssessmentsAction
{
    /**
     * @param  list<array{
     *     student_id: int,
     *     formative_score?: float|int|string|null,
     *     summative_score?: float|int|string|null,
     *     practical_score?: float|int|string|null,
     *     competency_description?: ?string
     * }>  $rows
     */
    public function execute(
        TeachingAssignment $assignment,
        User $actor,
        array $rows,
        float $kktp = 70.0,
        bool $regenerateDescriptions = false,
        bool $lockScores = false,
    ): int {
        $assignment->loadMissing(['studyGroup', 'subject']);

        $validStudentIds = Student::query()
            ->where('current_study_group_id', $assignment->study_group_id)
            ->where('status', 'aktif')
            ->pluck('id')
            ->all();

        $existingStudentIds = SubjectAssessment::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->pluck('student_id')
            ->all();

        $allowedIds = array_values(array_unique(array_merge($validStudentIds, $existingStudentIds)));

        $cpSummary = CurriculumSkkAllocation::query()
            ->where('program_level_id', $assignment->studyGroup?->program_level_id)
            ->where('subject_id', $assignment->subject_id)
            ->value('learning_outcomes_summary');

        return DB::transaction(function () use ($assignment, $actor, $rows, $allowedIds, $kktp, $cpSummary, $regenerateDescriptions, $lockScores): int {
            $savedCount = 0;

            foreach ($rows as $row) {
                $studentId = (int) $row['student_id'];
                if (! in_array($studentId, $allowedIds, true)) {
                    throw ValidationException::withMessages([
                        'rows' => 'Terdapat Warga Belajar yang bukan anggota rombongan belajar kelas ini.',
                    ]);
                }

                $formative = isset($row['formative_score']) && $row['formative_score'] !== '' && $row['formative_score'] !== null
                    ? round((float) $row['formative_score'], 2)
                    : null;
                $summative = isset($row['summative_score']) && $row['summative_score'] !== '' && $row['summative_score'] !== null
                    ? round((float) $row['summative_score'], 2)
                    : null;
                $practical = isset($row['practical_score']) && $row['practical_score'] !== '' && $row['practical_score'] !== null
                    ? round((float) $row['practical_score'], 2)
                    : null;

                if ($formative === null && $summative === null && $practical === null) {
                    continue;
                }

                $finalScore = SubjectAssessment::computeFinalScore($formative, $summative, $practical);
                $predicate = SubjectAssessment::determinePredicate($finalScore);
                $isSkkAchieved = $finalScore >= $kktp;
                $skkEarned = $isSkkAchieved ? $assignment->skk_weight : 0;

                $customDesc = isset($row['competency_description']) ? trim((string) $row['competency_description']) : '';
                $description = ($regenerateDescriptions || $customDesc === '')
                    ? SubjectAssessment::generateCompetencyDescription(
                        $assignment->subject?->name ?? 'Mata Pelajaran',
                        $predicate,
                        is_string($cpSummary) ? $cpSummary : null,
                    )
                    : $customDesc;

                SubjectAssessment::query()->updateOrCreate(
                    [
                        'teaching_assignment_id' => $assignment->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'formative_score' => $formative,
                        'summative_score' => $summative,
                        'practical_score' => $practical,
                        'final_score' => $finalScore,
                        'predicate' => $predicate,
                        'minimum_mastery_target' => $kktp,
                        'is_skk_achieved' => $isSkkAchieved,
                        'skk_earned' => $skkEarned,
                        'competency_description' => $description,
                        'is_locked' => $lockScores,
                        'assessed_by' => $actor->id,
                        'assessed_at' => now(),
                    ],
                );

                $savedCount++;
            }

            return $savedCount;
        });
    }
}
