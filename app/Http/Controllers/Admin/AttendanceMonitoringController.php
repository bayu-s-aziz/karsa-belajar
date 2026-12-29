<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudyGroup;
use App\Models\TeachingJournal;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceMonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('attendance.monitor')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memantau presensi dan jurnal mengajar.');
        }

        $semesters = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get();

        $semesterId = $request->integer('semester_id');
        $selectedSemester = $semesterId > 0
            ? $semesters->firstWhere('id', $semesterId)
            : $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $activeSemesterId = $selectedSemester?->id;

        $studyGroupId = $request->integer('study_group_id');
        $tutorId = $request->integer('tutor_id');
        $learningMode = trim((string) $request->string('modus', ''));

        $journalsQuery = TeachingJournal::query()
            ->with([
                'teachingAssignment' => fn ($q) => $q->with([
                    'studyGroup:id,code,name',
                    'subject:id,code,name',
                    'tutor:id,full_name,front_title,back_title,employee_number',
                ]),
                'recorder:id,name',
            ])
            ->when($activeSemesterId, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('semester_id', $activeSemesterId)))
            ->when($studyGroupId > 0, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('study_group_id', $studyGroupId)))
            ->when($tutorId > 0, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('tutor_id', $tutorId)))
            ->when(in_array($learningMode, ['tatap_muka', 'tutorial', 'mandiri'], true), fn ($q) => $q->where('learning_mode', $learningMode));

        $allMatchedJournals = (clone $journalsQuery)->get();

        $totalSessions = $allMatchedJournals->count();
        $totalRealizedHours = round((float) $allMatchedJournals->sum('duration_hours'), 2);
        $totalPresent = (int) $allMatchedJournals->sum('present_count');
        $totalExcused = (int) $allMatchedJournals->sum('excused_count');
        $totalSick = (int) $allMatchedJournals->sum('sick_count');
        $totalAbsent = (int) $allMatchedJournals->sum('absent_count');
        $totalAttendanceRecords = $totalPresent + $totalExcused + $totalSick + $totalAbsent;
        $attendanceRate = $totalAttendanceRecords > 0
            ? round(($totalPresent / $totalAttendanceRecords) * 100, 1)
            : 0.0;

        $journals = $journalsQuery
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (TeachingJournal $j): array => [
                'id' => $j->id,
                'meeting_number' => $j->meeting_number,
                'session_date' => $j->session_date->toDateString(),
                'learning_mode' => $j->learning_mode,
                'duration_hours' => (float) $j->duration_hours,
                'topic' => $j->topic,
                'activity_summary' => $j->activity_summary,
                'obstacles_notes' => $j->obstacles_notes,
                'study_group_name' => $j->teachingAssignment?->studyGroup?->name ?? '-',
                'subject_name' => $j->teachingAssignment?->subject?->name ?? '-',
                'tutor_name' => $j->teachingAssignment?->tutor?->displayName() ?? '-',
                'present_count' => $j->present_count,
                'excused_count' => $j->excused_count,
                'sick_count' => $j->sick_count,
                'absent_count' => $j->absent_count,
            ]);

        // Tutor realized hours recap for selected semester
        $tutorRecap = $allMatchedJournals
            ->groupBy(static fn (TeachingJournal $j): int => (int) ($j->teachingAssignment?->tutor_id ?? 0))
            ->filter(static fn ($group, int $key): bool => $key > 0)
            ->map(static function ($group): array {
                /** @var TeachingJournal $first */
                $first = $group->first();
                $tutor = $first->teachingAssignment?->tutor;

                return [
                    'tutor_id' => $tutor?->id,
                    'employee_number' => $tutor?->employee_number ?? '-',
                    'tutor_name' => $tutor?->displayName() ?? '-',
                    'sessions_count' => $group->count(),
                    'tatap_muka_count' => $group->where('learning_mode', 'tatap_muka')->count(),
                    'tutorial_count' => $group->where('learning_mode', 'tutorial')->count(),
                    'mandiri_count' => $group->where('learning_mode', 'mandiri')->count(),
                    'realized_hours' => round((float) $group->sum('duration_hours'), 2),
                ];
            })
            ->sortByDesc('realized_hours')
            ->values()
            ->all();

        // WB with >= 2 Alfa in selected semester for early intervention
        $journalIds = $allMatchedJournals->pluck('id')->all();
        $atRiskStudents = [];
        if ($journalIds !== []) {
            $absentCounts = StudentAttendance::query()
                ->selectRaw('student_id, COUNT(*) as alfa_count')
                ->whereIn('teaching_journal_id', $journalIds)
                ->where('status', 'alfa')
                ->groupBy('student_id')
                ->havingRaw('COUNT(*) >= 2')
                ->orderByDesc('alfa_count')
                ->limit(10)
                ->get();

            if ($absentCounts->isNotEmpty()) {
                $studentsMap = Student::query()
                    ->whereIn('id', $absentCounts->pluck('student_id'))
                    ->with('currentStudyGroup:id,name')
                    ->get(['id', 'nis_local', 'full_name', 'current_study_group_id'])
                    ->keyBy('id');

                $atRiskStudents = $absentCounts->map(static function ($row) use ($studentsMap): array {
                    $st = $studentsMap->get($row->student_id);

                    return [
                        'student_id' => (int) $row->student_id,
                        'nis_local' => $st?->nis_local ?? '-',
                        'full_name' => $st?->full_name ?? '-',
                        'study_group_name' => $st?->currentStudyGroup?->name ?? '-',
                        'alfa_count' => (int) $row->alfa_count,
                    ];
                })->all();
            }
        }

        return Inertia::render('admin/Academic/AttendanceMonitoring', [
            'summary' => [
                'total_sessions' => $totalSessions,
                'total_realized_hours' => $totalRealizedHours,
                'attendance_rate' => $attendanceRate,
                'present_count' => $totalPresent,
                'excused_count' => $totalExcused,
                'sick_count' => $totalSick,
                'absent_count' => $totalAbsent,
            ],
            'journals' => $journals,
            'tutorRecap' => $tutorRecap,
            'atRiskStudents' => $atRiskStudents,
            'semesters' => $semesters->map(static fn (Semester $s): array => [
                'id' => $s->id,
                'label' => ($s->academicYear?->name ?? '').' — '.$s->name,
                'is_active' => $s->is_active,
            ])->all(),
            'studyGroups' => StudyGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'tutors' => Tutor::query()
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get()
                ->map(static fn (Tutor $t): array => [
                    'id' => $t->id,
                    'display_name' => $t->displayName(),
                ])->all(),
            'filters' => [
                'semester_id' => $activeSemesterId ?? '',
                'study_group_id' => $studyGroupId ?: '',
                'tutor_id' => $tutorId ?: '',
                'modus' => $learningMode,
            ],
        ]);
    }
}
