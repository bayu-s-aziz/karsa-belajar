<?php

namespace App\Http\Controllers\Belajar;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $linkedStudents = $this->resolveLinkedStudents($request);
        $requestedWbId = $request->integer('wb');
        $selectedStudent = $requestedWbId > 0
            ? ($linkedStudents->firstWhere('id', $requestedWbId) ?? $linkedStudents->first())
            : $linkedStudents->first();

        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();

        $schedules = [];
        $subjectAttendanceRecap = [];
        $recentAttendances = [];
        $overallAttendance = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'rate' => 0.0];

        if ($selectedStudent && $selectedStudent->current_study_group_id) {
            $assignments = TeachingAssignment::query()
                ->where('study_group_id', $selectedStudent->current_study_group_id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->with(['subject:id,code,name,group_category', 'tutor:id,full_name,front_title,back_title'])
                ->get();

            $assignmentIds = $assignments->pluck('id')->all();

            $schedules = ClassSchedule::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->where('is_active', true)
                ->with([
                    'facility:id,name',
                    'teachingAssignment.subject:id,code,name',
                    'teachingAssignment.tutor:id,full_name,front_title,back_title',
                ])
                ->orderBy('day_of_week')
                ->orderBy('starts_time')
                ->get()
                ->map(static fn (ClassSchedule $s): array => [
                    'id' => $s->id,
                    'day_of_week' => $s->day_of_week,
                    'day_name' => ClassSchedule::dayName($s->day_of_week),
                    'starts_time' => substr((string) $s->starts_time, 0, 5),
                    'ends_time' => substr((string) $s->ends_time, 0, 5),
                    'learning_mode' => $s->learning_mode,
                    'facility_name' => $s->facility?->name,
                    'meeting_url_or_location' => $s->meeting_url_or_location,
                    'subject_code' => $s->teachingAssignment?->subject?->code ?? '-',
                    'subject_name' => $s->teachingAssignment?->subject?->name ?? '-',
                    'skk_weight' => $s->teachingAssignment?->skk_weight ?? 0,
                    'tutor_name' => $s->teachingAssignment?->tutor?->displayName() ?? '-',
                ])->all();

            $attendances = StudentAttendance::query()
                ->where('student_id', $selectedStudent->id)
                ->whereHas('journal', fn ($q) => $q->whereIn('teaching_assignment_id', $assignmentIds))
                ->with([
                    'journal.teachingAssignment.subject:id,code,name',
                    'journal.teachingAssignment.tutor:id,full_name,front_title,back_title',
                ])
                ->get()
                ->sortByDesc(static fn (StudentAttendance $a): string => ($a->journal?->session_date?->toDateString() ?? '').'-'.str_pad((string) $a->id, 6, '0', STR_PAD_LEFT))
                ->values();

            $overallAttendance['hadir'] = $attendances->where('status', 'hadir')->count();
            $overallAttendance['izin'] = $attendances->where('status', 'izin')->count();
            $overallAttendance['sakit'] = $attendances->where('status', 'sakit')->count();
            $overallAttendance['alfa'] = $attendances->where('status', 'alfa')->count();
            $totalAtt = $attendances->count();
            $overallAttendance['rate'] = $totalAtt > 0 ? round(($overallAttendance['hadir'] / $totalAtt) * 100, 1) : 0.0;

            $byAssignment = $attendances->groupBy(static fn (StudentAttendance $a): int => (int) ($a->journal?->teaching_assignment_id ?? 0));

            $subjectAttendanceRecap = $assignments->map(static function (TeachingAssignment $a) use ($byAssignment): array {
                $rows = $byAssignment->get($a->id, collect());
                $hadir = $rows->where('status', 'hadir')->count();
                $total = $rows->count();

                return [
                    'subject_code' => $a->subject?->code ?? '-',
                    'subject_name' => $a->subject?->name ?? '-',
                    'tutor_name' => $a->tutor?->displayName() ?? '-',
                    'skk_weight' => $a->skk_weight,
                    'hadir' => $hadir,
                    'izin' => $rows->where('status', 'izin')->count(),
                    'sakit' => $rows->where('status', 'sakit')->count(),
                    'alfa' => $rows->where('status', 'alfa')->count(),
                    'total' => $total,
                    'rate' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0,
                ];
            })->all();

            $recentAttendances = $attendances->take(20)->map(static fn (StudentAttendance $a): array => [
                'id' => $a->id,
                'session_date' => $a->journal?->session_date?->toDateString() ?? '-',
                'meeting_number' => $a->journal?->meeting_number ?? 0,
                'learning_mode' => $a->journal?->learning_mode ?? 'tatap_muka',
                'topic' => $a->journal?->topic ?? '-',
                'subject_name' => $a->journal?->teachingAssignment?->subject?->name ?? '-',
                'tutor_name' => $a->journal?->teachingAssignment?->tutor?->displayName() ?? '-',
                'status' => $a->status,
                'note' => $a->note,
            ])->all();
        }

        return Inertia::render('belajar/ScheduleAttendance', [
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'linkedStudents' => $linkedStudents->map(static fn (Student $s): array => [
                'id' => $s->id,
                'nis_local' => $s->nis_local,
                'full_name' => $s->full_name,
                'study_group_name' => $s->currentStudyGroup?->name,
            ])->all(),
            'selectedStudentId' => $selectedStudent?->id,
            'schedules' => $schedules,
            'overallAttendance' => $overallAttendance,
            'subjectAttendanceRecap' => $subjectAttendanceRecap,
            'recentAttendances' => $recentAttendances,
        ]);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveLinkedStudents(Request $request): Collection
    {
        $user = $request->user();
        if ($user->student) {
            return collect([$user->student->load('currentStudyGroup:id,name')]);
        }

        return $user->guardianLinks()
            ->with('student.currentStudyGroup:id,name')
            ->get()
            ->pluck('student')
            ->filter()
            ->values();
    }
}
