<?php

namespace App\Http\Controllers\Belajar;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\ClassSchedule;
use App\Models\CmsDownload;
use App\Models\CmsEvent;
use App\Models\LearningAssignment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TbmCollection;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $students = collect();
        if ($user->student) {
            $students->push($user->student->load([
                'educationProgram:id,name,equivalency_label,total_skk_target',
                'currentProgramLevel:id,name,phase_code,min_skk_required',
                'currentStudyGroup.homeroomTutor:id,full_name,front_title,back_title',
                'enrolledAcademicYear:id,name',
            ]));
        } else {
            $guardianLinks = $user->guardianLinks()
                ->with([
                    'student.educationProgram:id,name,equivalency_label,total_skk_target',
                    'student.currentProgramLevel:id,name,phase_code,min_skk_required',
                    'student.currentStudyGroup.homeroomTutor:id,full_name,front_title,back_title',
                    'student.enrolledAcademicYear:id,name',
                ])
                ->get();

            foreach ($guardianLinks as $link) {
                if ($link->student) {
                    $students->push($link->student);
                }
            }
        }

        $activeSemester = Semester::query()->where('is_active', true)->first();

        $studentCards = $students->map(static function (Student $student) use ($activeSemester): array {
            $attendanceRate = 0.0;
            $activeSkkMapped = 0;
            $pendingTasksCount = 0;
            $schedulesCount = 0;

            if ($student->current_study_group_id) {
                $groupAssignments = TeachingAssignment::query()
                    ->where('study_group_id', $student->current_study_group_id)
                    ->where('is_active', true)
                    ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                    ->get(['id', 'skk_weight']);

                $assignmentIds = $groupAssignments->pluck('id')->all();
                $activeSkkMapped = (int) $groupAssignments->sum('skk_weight');

                if ($assignmentIds !== []) {
                    $schedulesCount = ClassSchedule::query()
                        ->whereIn('teaching_assignment_id', $assignmentIds)
                        ->where('is_active', true)
                        ->count();

                    $attRows = StudentAttendance::query()
                        ->where('student_id', $student->id)
                        ->whereHas('journal', fn ($q) => $q->whereIn('teaching_assignment_id', $assignmentIds))
                        ->get(['status']);
                    $totalAtt = $attRows->count();
                    $attendanceRate = $totalAtt > 0
                        ? round(($attRows->where('status', 'hadir')->count() / $totalAtt) * 100, 1)
                        : 0.0;

                    $publishedTaskIds = LearningAssignment::query()
                        ->whereIn('teaching_assignment_id', $assignmentIds)
                        ->where('is_published', true)
                        ->pluck('id')
                        ->all();

                    if ($publishedTaskIds !== []) {
                        $submittedCount = AssignmentSubmission::query()
                            ->where('student_id', $student->id)
                            ->whereIn('learning_assignment_id', $publishedTaskIds)
                            ->count();
                        $pendingTasksCount = max(0, count($publishedTaskIds) - $submittedCount);
                    }
                }
            }

            return [
                'id' => $student->id,
                'nis_local' => $student->nis_local,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'status' => $student->status,
                'preferred_learning_mode' => $student->preferred_learning_mode,
                'program_name' => $student->educationProgram?->name ?? '-',
                'equivalency_label' => $student->educationProgram?->equivalency_label ?? '-',
                'level_name' => $student->currentProgramLevel?->name ?? '-',
                'phase_code' => $student->currentProgramLevel?->phase_code ?? '-',
                'min_skk_required' => $student->currentProgramLevel?->min_skk_required ?? 0,
                'active_skk_mapped' => $activeSkkMapped,
                'attendance_rate' => $attendanceRate,
                'pending_tasks_count' => $pendingTasksCount,
                'schedules_count' => $schedulesCount,
                'study_group_name' => $student->currentStudyGroup?->name,
                'homeroom_tutor_name' => $student->currentStudyGroup?->homeroomTutor?->displayName(),
                'academic_year' => $student->enrolledAcademicYear?->name ?? '-',
            ];
        })->all();

        $upcomingEvents = CmsEvent::query()
            ->where('status', 'terbit')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(4)
            ->get(['id', 'title', 'location', 'learning_mode', 'starts_at', 'ends_at'])
            ->map(static fn (CmsEvent $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'location' => $event->location,
                'learning_mode' => $event->learning_mode,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at->toIso8601String(),
            ]);

        $guides = CmsDownload::query()
            ->where('is_published', true)
            ->latest()
            ->limit(3)
            ->get(['id', 'title', 'slug', 'original_filename'])
            ->map(static fn (CmsDownload $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'original_filename' => $item->original_filename,
                'download_url' => route('public.downloads.file', ['download' => $item->slug]),
            ]);

        return Inertia::render('belajar/Dashboard', [
            'students' => $studentCards,
            'upcomingEvents' => $upcomingEvents,
            'guides' => $guides,
            'tbmAvailableCount' => TbmCollection::query()->where('stock_available', '>', 0)->count(),
        ]);
    }
}
