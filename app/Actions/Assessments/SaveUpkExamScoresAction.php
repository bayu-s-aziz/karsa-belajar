<?php

namespace App\Actions\Assessments;

use App\Models\AcademicYear;
use App\Models\Subject;
use App\Models\UpkExamRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveUpkExamScoresAction
{
    /**
     * @param  list<array{
     *     student_id: int,
     *     exam_number?: ?string,
     *     written_score?: float|int|string|null,
     *     practical_score?: float|int|string|null
     * }>  $rows
     */
    public function execute(
        AcademicYear $academicYear,
        Subject $subject,
        User $actor,
        array $rows,
        float $passingThreshold = 70.0,
    ): int {
        return DB::transaction(function () use ($academicYear, $subject, $actor, $rows, $passingThreshold): int {
            $saved = 0;

            foreach ($rows as $row) {
                $written = isset($row['written_score']) && $row['written_score'] !== '' && $row['written_score'] !== null
                    ? round((float) $row['written_score'], 2)
                    : null;
                $practical = isset($row['practical_score']) && $row['practical_score'] !== '' && $row['practical_score'] !== null
                    ? round((float) $row['practical_score'], 2)
                    : null;
                $examNumber = isset($row['exam_number']) && trim((string) $row['exam_number']) !== ''
                    ? trim((string) $row['exam_number'])
                    : null;

                if ($written === null && $practical === null && $examNumber === null) {
                    continue;
                }

                $finalScore = UpkExamRecord::computeFinalUpkScore($written, $practical);

                UpkExamRecord::query()->updateOrCreate(
                    [
                        'academic_year_id' => $academicYear->id,
                        'student_id' => (int) $row['student_id'],
                        'subject_id' => $subject->id,
                    ],
                    [
                        'exam_number' => $examNumber,
                        'written_score' => $written,
                        'practical_score' => $practical,
                        'final_upk_score' => $finalScore,
                        'is_passed' => $finalScore >= $passingThreshold,
                        'recorded_by' => $actor->id,
                    ],
                );

                $saved++;
            }

            return $saved;
        });
    }
}
