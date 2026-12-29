<?php

namespace App\Http\Controllers\Belajar;

use App\Http\Controllers\Controller;
use App\Models\CmsDownload;
use App\Models\CmsEvent;
use App\Models\Student;
use App\Models\TbmCollection;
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

        $studentCards = $students->map(static fn (Student $student): array => [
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
            'study_group_name' => $student->currentStudyGroup?->name,
            'homeroom_tutor_name' => $student->currentStudyGroup?->homeroomTutor?->displayName(),
            'academic_year' => $student->enrolledAcademicYear?->name ?? '-',
        ])->all();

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
