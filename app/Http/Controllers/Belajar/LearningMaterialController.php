<?php

namespace App\Http\Controllers\Belajar;

use App\Actions\Academic\SubmitStudentAssignmentAction;
use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\LearningAssignment;
use App\Models\LearningModule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearningMaterialController extends Controller
{
    public function index(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        $linkedStudents = $this->resolveLinkedStudents($request);
        $requestedWbId = $request->integer('wb');
        $selectedStudent = $requestedWbId > 0
            ? ($linkedStudents->firstWhere('id', $requestedWbId) ?? $linkedStudents->first())
            : $linkedStudents->first();

        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();

        $modules = [];
        $tasks = [];

        if ($selectedStudent && $selectedStudent->current_study_group_id) {
            $assignmentIds = TeachingAssignment::query()
                ->where('study_group_id', $selectedStudent->current_study_group_id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->pluck('id')
                ->all();

            $modules = LearningModule::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->where('is_published', true)
                ->with([
                    'teachingAssignment.subject:id,code,name',
                    'teachingAssignment.tutor:id,full_name,front_title,back_title',
                    'attachmentDocument',
                ])
                ->orderByDesc('published_at')
                ->latest()
                ->get()
                ->map(static fn (LearningModule $mod): array => [
                    'id' => $mod->id,
                    'title' => $mod->title,
                    'unit_label' => $mod->unit_label,
                    'description' => $mod->description,
                    'learning_mode' => $mod->learning_mode,
                    'external_video_url' => $mod->external_video_url,
                    'subject_code' => $mod->teachingAssignment?->subject?->code ?? '-',
                    'subject_name' => $mod->teachingAssignment?->subject?->name ?? '-',
                    'tutor_name' => $mod->teachingAssignment?->tutor?->displayName() ?? '-',
                    'published_at' => $mod->published_at?->toIso8601String(),
                    'attachment' => $mod->attachmentDocument ? [
                        'id' => $mod->attachmentDocument->id,
                        'uuid' => $mod->attachmentDocument->uuid,
                        'category' => $mod->attachmentDocument->category,
                        'original_name' => $mod->attachmentDocument->original_name,
                        'mime_type' => $mod->attachmentDocument->mime_type,
                        'size_bytes' => $mod->attachmentDocument->size_bytes,
                        'signed_url' => $privateDocuments->temporarySignedUrl($mod->attachmentDocument, 15),
                    ] : null,
                ])->all();

            $taskModels = LearningAssignment::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->where('is_published', true)
                ->with([
                    'teachingAssignment.subject:id,code,name',
                    'teachingAssignment.tutor:id,full_name,front_title,back_title',
                    'learningModule:id,title',
                    'submissions' => fn ($q) => $q->where('student_id', $selectedStudent->id),
                ])
                ->orderBy('due_at')
                ->get();

            $tasks = $taskModels->map(static function (LearningAssignment $task): array {
                /** @var AssignmentSubmission|null $sub */
                $sub = $task->submissions->first();

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'learning_mode' => $task->learning_mode,
                    'due_at' => $task->due_at->toIso8601String(),
                    'is_past_due' => now()->gt($task->due_at),
                    'allow_late_submission' => $task->allow_late_submission,
                    'max_score' => $task->max_score,
                    'subject_name' => $task->teachingAssignment?->subject?->name ?? '-',
                    'tutor_name' => $task->teachingAssignment?->tutor?->displayName() ?? '-',
                    'module_title' => $task->learningModule?->title,
                    'submission' => $sub ? [
                        'id' => $sub->id,
                        'status' => $sub->status,
                        'score' => $sub->score !== null ? (string) $sub->score : null,
                        'is_late' => $sub->is_late,
                        'submitted_at' => $sub->submitted_at->toIso8601String(),
                    ] : null,
                ];
            })->all();
        }

        return Inertia::render('belajar/Materials/Index', [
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
            'modules' => $modules,
            'tasks' => $tasks,
        ]);
    }

    public function showAssignment(
        Request $request,
        LearningAssignment $assignment,
        PrivateDocumentService $privateDocuments,
    ): Response {
        Gate::authorize('view', $assignment);

        $assignment->load([
            'teachingAssignment.studyGroup:id,name',
            'teachingAssignment.subject:id,code,name',
            'teachingAssignment.tutor:id,full_name,front_title,back_title',
            'learningModule:id,title',
            'attachmentDocument',
        ]);

        $linkedStudents = $this->resolveLinkedStudents($request);
        $targetStudent = $linkedStudents->first(
            static fn (Student $s): bool => $s->current_study_group_id === $assignment->teachingAssignment?->study_group_id,
        ) ?? $linkedStudents->first();

        $submission = $targetStudent
            ? AssignmentSubmission::query()
                ->with('attachmentDocument')
                ->where('learning_assignment_id', $assignment->id)
                ->where('student_id', $targetStudent->id)
                ->first()
            : null;

        return Inertia::render('belajar/Materials/AssignmentShow', [
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'learning_mode' => $assignment->learning_mode,
                'due_at' => $assignment->due_at->toIso8601String(),
                'is_past_due' => now()->gt($assignment->due_at),
                'allow_late_submission' => $assignment->allow_late_submission,
                'max_score' => $assignment->max_score,
                'study_group_name' => $assignment->teachingAssignment?->studyGroup?->name ?? '-',
                'subject_name' => $assignment->teachingAssignment?->subject?->name ?? '-',
                'tutor_name' => $assignment->teachingAssignment?->tutor?->displayName() ?? '-',
                'module_title' => $assignment->learningModule?->title,
                'attachment' => $assignment->attachmentDocument ? [
                    'id' => $assignment->attachmentDocument->id,
                    'uuid' => $assignment->attachmentDocument->uuid,
                    'category' => $assignment->attachmentDocument->category,
                    'original_name' => $assignment->attachmentDocument->original_name,
                    'mime_type' => $assignment->attachmentDocument->mime_type,
                    'size_bytes' => $assignment->attachmentDocument->size_bytes,
                    'signed_url' => $privateDocuments->temporarySignedUrl($assignment->attachmentDocument, 15),
                ] : null,
            ],
            'studentName' => $targetStudent?->full_name ?? '-',
            'canSubmit' => $request->user()->can('submit', $assignment) && ($submission?->status !== 'dinilai'),
            'submission' => $submission ? [
                'id' => $submission->id,
                'answer_text' => $submission->answer_text ?? '',
                'external_link' => $submission->external_link ?? '',
                'submitted_at' => $submission->submitted_at->toIso8601String(),
                'is_late' => $submission->is_late,
                'status' => $submission->status,
                'score' => $submission->score !== null ? (string) $submission->score : null,
                'tutor_feedback' => $submission->tutor_feedback,
                'graded_at' => $submission->graded_at?->toIso8601String(),
                'attachment' => $submission->attachmentDocument ? [
                    'id' => $submission->attachmentDocument->id,
                    'uuid' => $submission->attachmentDocument->uuid,
                    'category' => $submission->attachmentDocument->category,
                    'original_name' => $submission->attachmentDocument->original_name,
                    'mime_type' => $submission->attachmentDocument->mime_type,
                    'size_bytes' => $submission->attachmentDocument->size_bytes,
                    'signed_url' => $privateDocuments->temporarySignedUrl($submission->attachmentDocument, 15),
                ] : null,
            ] : null,
        ]);
    }

    public function submitAssignment(
        Request $request,
        LearningAssignment $assignment,
        SubmitStudentAssignmentAction $action,
    ): RedirectResponse {
        Gate::authorize('submit', $assignment);

        $validated = $request->validate([
            'answer_text' => ['nullable', 'string', 'max:5000'],
            'external_link' => ['nullable', 'url:http,https', 'max:500'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $student = $request->user()->student;
        if (! $student) {
            abort(403);
        }

        $action->execute(
            $assignment,
            $student,
            $request->user(),
            $validated,
            $request->file('attachment_file'),
        );

        return back()->with('success', 'Jawaban tugas Anda berhasil dikumpulkan dan tersimpan aman.');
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
