<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\CurriculumSkkAllocation;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;

class GradebookQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function buildPayload(TeachingAssignment $teachingAssignment, string $portal, string $backUrl, string $saveUrl): array
    {
        $teachingAssignment->loadMissing([
            'semester.academicYear:id,name',
            'studyGroup.educationProgram:id,name,equivalency_label',
            'studyGroup.programLevel:id,name,phase_code,min_skk_required',
            'subject:id,code,name,group_category',
            'tutor:id,full_name,front_title,back_title',
        ]);

        $allocation = CurriculumSkkAllocation::query()
            ->where('program_level_id', $teachingAssignment->studyGroup?->program_level_id)
            ->where('subject_id', $teachingAssignment->subject_id)
            ->first(['skk_target', 'learning_outcomes_summary']);

        $activeStudents = Student::query()
            ->where('current_study_group_id', $teachingAssignment->study_group_id)
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->get(['id', 'nis_local', 'full_name', 'gender', 'preferred_learning_mode']);

        $existingAssessments = SubjectAssessment::query()
            ->where('teaching_assignment_id', $teachingAssignment->id)
            ->get()
            ->keyBy('student_id');

        $extraStudentIds = $existingAssessments->keys()
            ->diff($activeStudents->pluck('id'))
            ->values();

        if ($extraStudentIds->isNotEmpty()) {
            $extraStudents = Student::query()
                ->whereIn('id', $extraStudentIds)
                ->orderBy('full_name')
                ->get(['id', 'nis_local', 'full_name', 'gender', 'preferred_learning_mode']);
            $students = $activeStudents->concat($extraStudents)->values();
        } else {
            $students = $activeStudents;
        }

        $studentIds = $students->pluck('id')->all();

        $taskAvgByStudent = $studentIds !== []
            ? AssignmentSubmission::query()
                ->selectRaw('student_id, AVG(score) as avg_score, COUNT(*) as graded_count')
                ->whereIn('student_id', $studentIds)
                ->where('status', 'dinilai')
                ->whereNotNull('score')
                ->whereHas('learningAssignment', fn ($q) => $q->where('teaching_assignment_id', $teachingAssignment->id))
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id')
            : collect();

        $publishedReportStudentIds = $studentIds !== []
            ? SemesterReport::query()
                ->where('semester_id', $teachingAssignment->semester_id)
                ->where('study_group_id', $teachingAssignment->study_group_id)
                ->where('status', 'terbit')
                ->whereIn('student_id', $studentIds)
                ->pluck('student_id')
                ->all()
            : [];

        $defaultKktp = $existingAssessments->isNotEmpty()
            ? (float) $existingAssessments->first()->minimum_mastery_target
            : 70.0;

        $anyLocked = $existingAssessments->contains(static fn (SubjectAssessment $a): bool => $a->is_locked);

        $rows = $students->map(static function (Student $student) use ($existingAssessments, $taskAvgByStudent, $publishedReportStudentIds): array {
            /** @var SubjectAssessment|null $existing */
            $existing = $existingAssessments->get($student->id);
            $taskStat = $taskAvgByStudent->get($student->id);

            return [
                'student_id' => $student->id,
                'nis_local' => $student->nis_local,
                'full_name' => $student->full_name,
                'gender' => $student->gender,
                'preferred_learning_mode' => $student->preferred_learning_mode,
                'suggested_formative_score' => $taskStat ? round((float) $taskStat->avg_score, 2) : null,
                'graded_tasks_count' => $taskStat ? (int) $taskStat->graded_count : 0,
                'formative_score' => $existing?->formative_score !== null ? (float) $existing->formative_score : null,
                'summative_score' => $existing?->summative_score !== null ? (float) $existing->summative_score : null,
                'practical_score' => $existing?->practical_score !== null ? (float) $existing->practical_score : null,
                'final_score' => $existing?->final_score !== null ? (float) $existing->final_score : null,
                'predicate' => $existing?->predicate,
                'is_skk_achieved' => $existing?->is_skk_achieved ?? false,
                'skk_earned' => $existing?->skk_earned ?? 0,
                'competency_description' => $existing?->competency_description ?? '',
                'is_locked' => $existing?->is_locked ?? false,
                'has_published_report' => in_array($student->id, $publishedReportStudentIds, true),
            ];
        })->all();

        return [
            'portal' => $portal,
            'backUrl' => $backUrl,
            'saveUrl' => $saveUrl,
            'assignment' => [
                'id' => $teachingAssignment->id,
                'semester_label' => ($teachingAssignment->semester?->academicYear?->name ?? '').' — '.($teachingAssignment->semester?->name ?? ''),
                'study_group_name' => $teachingAssignment->studyGroup?->name ?? '-',
                'study_group_code' => $teachingAssignment->studyGroup?->code ?? '-',
                'program_name' => $teachingAssignment->studyGroup?->educationProgram?->name ?? '-',
                'level_name' => $teachingAssignment->studyGroup?->programLevel?->name ?? '-',
                'subject_code' => $teachingAssignment->subject?->code ?? '-',
                'subject_name' => $teachingAssignment->subject?->name ?? '-',
                'subject_category' => $teachingAssignment->subject?->group_category ?? 'umum',
                'tutor_name' => $teachingAssignment->tutor?->displayName() ?? '-',
                'skk_weight' => $teachingAssignment->skk_weight,
                'learning_mode' => $teachingAssignment->learning_mode,
                'cp_summary' => $allocation?->learning_outcomes_summary,
            ],
            'defaultKktp' => $defaultKktp,
            'anyLocked' => $anyLocked,
            'hasAnyPublishedReport' => $publishedReportStudentIds !== [],
            'rows' => $rows,
        ];
    }
}
