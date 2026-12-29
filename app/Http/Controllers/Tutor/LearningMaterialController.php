<?php

namespace App\Http\Controllers\Tutor;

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
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearningMaterialController extends Controller
{
    public function index(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        $tutor = $request->user()->tutor;
        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();
        $selectedAssignmentId = $request->integer('teaching_assignment_id');

        $assignments = $tutor
            ? TeachingAssignment::query()
                ->where('tutor_id', $tutor->id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->with(['studyGroup:id,name,code', 'subject:id,code,name'])
                ->orderBy('study_group_id')
                ->get()
            : collect();

        $assignmentIds = $assignments->pluck('id')->all();

        $modules = $assignmentIds !== []
            ? LearningModule::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->when($selectedAssignmentId > 0, fn ($q) => $q->where('teaching_assignment_id', $selectedAssignmentId))
                ->with([
                    'teachingAssignment.studyGroup:id,name',
                    'teachingAssignment.subject:id,name,code',
                    'attachmentDocument',
                ])
                ->latest()
                ->get()
                ->map(static fn (LearningModule $mod): array => [
                    'id' => $mod->id,
                    'teaching_assignment_id' => $mod->teaching_assignment_id,
                    'study_group_name' => $mod->teachingAssignment?->studyGroup?->name ?? '-',
                    'subject_name' => $mod->teachingAssignment?->subject?->name ?? '-',
                    'title' => $mod->title,
                    'unit_label' => $mod->unit_label ?? '',
                    'description' => $mod->description ?? '',
                    'learning_mode' => $mod->learning_mode,
                    'external_video_url' => $mod->external_video_url ?? '',
                    'is_published' => $mod->is_published,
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
                ])->all()
            : [];

        $tasks = $assignmentIds !== []
            ? LearningAssignment::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->when($selectedAssignmentId > 0, fn ($q) => $q->where('teaching_assignment_id', $selectedAssignmentId))
                ->with([
                    'teachingAssignment.studyGroup' => fn ($q) => $q->withCount('activeStudents'),
                    'teachingAssignment.subject:id,name,code',
                    'learningModule:id,title',
                    'attachmentDocument',
                ])
                ->withCount([
                    'submissions',
                    'submissions as graded_submissions_count' => fn ($q) => $q->where('status', 'dinilai'),
                ])
                ->orderByDesc('due_at')
                ->get()
                ->map(static fn (LearningAssignment $task): array => [
                    'id' => $task->id,
                    'teaching_assignment_id' => $task->teaching_assignment_id,
                    'learning_module_id' => $task->learning_module_id,
                    'module_title' => $task->learningModule?->title,
                    'study_group_name' => $task->teachingAssignment?->studyGroup?->name ?? '-',
                    'active_students_count' => (int) ($task->teachingAssignment?->studyGroup?->active_students_count ?? 0),
                    'subject_name' => $task->teachingAssignment?->subject?->name ?? '-',
                    'title' => $task->title,
                    'instructions' => $task->instructions,
                    'learning_mode' => $task->learning_mode,
                    'due_at' => $task->due_at->format('Y-m-d\TH:i'),
                    'due_at_iso' => $task->due_at->toIso8601String(),
                    'max_score' => $task->max_score,
                    'allow_late_submission' => $task->allow_late_submission,
                    'is_published' => $task->is_published,
                    'submissions_count' => (int) $task->submissions_count,
                    'graded_submissions_count' => (int) $task->graded_submissions_count,
                    'attachment' => $task->attachmentDocument ? [
                        'id' => $task->attachmentDocument->id,
                        'uuid' => $task->attachmentDocument->uuid,
                        'category' => $task->attachmentDocument->category,
                        'original_name' => $task->attachmentDocument->original_name,
                        'mime_type' => $task->attachmentDocument->mime_type,
                        'size_bytes' => $task->attachmentDocument->size_bytes,
                        'signed_url' => $privateDocuments->temporarySignedUrl($task->attachmentDocument, 15),
                    ] : null,
                ])->all()
            : [];

        return Inertia::render('tutor/Materials/Index', [
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'teachingAssignments' => $assignments->map(static fn (TeachingAssignment $a): array => [
                'id' => $a->id,
                'label' => ($a->subject?->name ?? '-').' — '.($a->studyGroup?->name ?? '-'),
            ])->all(),
            'modules' => $modules,
            'tasks' => $tasks,
            'filters' => [
                'teaching_assignment_id' => $selectedAssignmentId ?: '',
            ],
        ]);
    }

    public function storeModule(
        Request $request,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'unit_label' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,semua'],
            'external_video_url' => ['nullable', 'url:http,https', 'max:500'],
            'is_published' => ['required', 'boolean'],
            'module_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $assignment = TeachingAssignment::query()->with('tutor')->findOrFail($validated['teaching_assignment_id']);
        Gate::authorize('manageForAssignment', [LearningModule::class, $assignment]);

        $module = LearningModule::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'title' => trim($validated['title']),
            'unit_label' => $validated['unit_label'] ?? null,
            'description' => $validated['description'] ?? null,
            'learning_mode' => $validated['learning_mode'],
            'external_video_url' => $validated['external_video_url'] ?? null,
            'is_published' => $validated['is_published'],
            'published_at' => $validated['is_published'] ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        if ($request->hasFile('module_file')) {
            $doc = $privateDocuments->storeUploadedFile(
                $request->file('module_file'),
                'modul_ajar',
                $module,
                $request->user(),
            );
            $module->update(['attachment_document_id' => $doc->id]);
        }

        return back()->with('success', "Modul ajar \"{$module->title}\" berhasil ditambahkan ke Bank Modul.");
    }

    public function updateModule(
        Request $request,
        LearningModule $module,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        Gate::authorize('update', $module);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'unit_label' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,semua'],
            'external_video_url' => ['nullable', 'url:http,https', 'max:500'],
            'is_published' => ['required', 'boolean'],
            'module_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $module->update([
            'title' => trim($validated['title']),
            'unit_label' => $validated['unit_label'] ?? null,
            'description' => $validated['description'] ?? null,
            'learning_mode' => $validated['learning_mode'],
            'external_video_url' => $validated['external_video_url'] ?? null,
            'is_published' => $validated['is_published'],
            'published_at' => $validated['is_published'] ? ($module->published_at ?? now()) : null,
        ]);

        if ($request->hasFile('module_file')) {
            $oldDoc = $module->attachmentDocument;
            $newDoc = $privateDocuments->storeUploadedFile(
                $request->file('module_file'),
                'modul_ajar',
                $module,
                $request->user(),
            );
            $module->update(['attachment_document_id' => $newDoc->id]);
            if ($oldDoc) {
                $privateDocuments->deleteDocument($oldDoc);
            }
        }

        return back()->with('success', "Modul ajar \"{$module->title}\" berhasil diperbarui.");
    }

    public function destroyModule(
        LearningModule $module,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        Gate::authorize('delete', $module);

        $doc = $module->attachmentDocument;
        $module->delete();
        if ($doc) {
            $privateDocuments->deleteDocument($doc);
        }

        return back()->with('success', 'Modul ajar berhasil dihapus.');
    }

    public function storeAssignment(
        Request $request,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'learning_module_id' => ['nullable', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'instructions' => ['required', 'string', 'min:5', 'max:4000'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:10', 'max:100'],
            'allow_late_submission' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $teachingAssignment = TeachingAssignment::query()->with('tutor')->findOrFail($validated['teaching_assignment_id']);
        Gate::authorize('manageForAssignment', [LearningAssignment::class, $teachingAssignment]);

        $task = LearningAssignment::query()->create([
            'teaching_assignment_id' => $teachingAssignment->id,
            'learning_module_id' => $validated['learning_module_id'] ?? null,
            'title' => trim($validated['title']),
            'instructions' => trim($validated['instructions']),
            'learning_mode' => $validated['learning_mode'],
            'due_at' => $validated['due_at'],
            'max_score' => $validated['max_score'],
            'allow_late_submission' => $validated['allow_late_submission'],
            'is_published' => $validated['is_published'],
            'created_by' => $request->user()->id,
        ]);

        if ($request->hasFile('attachment_file')) {
            $doc = $privateDocuments->storeUploadedFile(
                $request->file('attachment_file'),
                'lampiran_tugas',
                $task,
                $request->user(),
            );
            $task->update(['attachment_document_id' => $doc->id]);
        }

        return back()->with('success', "Penugasan \"{$task->title}\" berhasil dibuat.");
    }

    public function updateAssignment(
        Request $request,
        LearningAssignment $assignment,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        Gate::authorize('update', $assignment);

        $validated = $request->validate([
            'learning_module_id' => ['nullable', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'instructions' => ['required', 'string', 'min:5', 'max:4000'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:10', 'max:100'],
            'allow_late_submission' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $assignment->update([
            'learning_module_id' => $validated['learning_module_id'] ?? null,
            'title' => trim($validated['title']),
            'instructions' => trim($validated['instructions']),
            'learning_mode' => $validated['learning_mode'],
            'due_at' => $validated['due_at'],
            'max_score' => $validated['max_score'],
            'allow_late_submission' => $validated['allow_late_submission'],
            'is_published' => $validated['is_published'],
        ]);

        if ($request->hasFile('attachment_file')) {
            $oldDoc = $assignment->attachmentDocument;
            $newDoc = $privateDocuments->storeUploadedFile(
                $request->file('attachment_file'),
                'lampiran_tugas',
                $assignment,
                $request->user(),
            );
            $assignment->update(['attachment_document_id' => $newDoc->id]);
            if ($oldDoc) {
                $privateDocuments->deleteDocument($oldDoc);
            }
        }

        return back()->with('success', "Penugasan \"{$assignment->title}\" berhasil diperbarui.");
    }

    public function destroyAssignment(
        LearningAssignment $assignment,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        Gate::authorize('delete', $assignment);

        $doc = $assignment->attachmentDocument;
        $assignment->delete();
        if ($doc) {
            $privateDocuments->deleteDocument($doc);
        }

        return back()->with('success', 'Penugasan berhasil dihapus.');
    }

    public function showAssignment(
        LearningAssignment $assignment,
        PrivateDocumentService $privateDocuments,
    ): Response {
        Gate::authorize('grade', $assignment);

        $assignment->load([
            'teachingAssignment.studyGroup:id,name,code',
            'teachingAssignment.subject:id,code,name',
            'learningModule:id,title',
            'attachmentDocument',
            'submissions.attachmentDocument',
            'submissions.student:id,nis_local,full_name',
        ]);

        $submissionsByStudent = $assignment->submissions->keyBy('student_id');

        $roster = Student::query()
            ->where('current_study_group_id', $assignment->teachingAssignment->study_group_id)
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->get(['id', 'nis_local', 'full_name', 'gender'])
            ->map(static function (Student $student) use ($submissionsByStudent, $privateDocuments): array {
                /** @var AssignmentSubmission|null $sub */
                $sub = $submissionsByStudent->get($student->id);

                return [
                    'student_id' => $student->id,
                    'nis_local' => $student->nis_local,
                    'full_name' => $student->full_name,
                    'gender' => $student->gender,
                    'submission' => $sub ? [
                        'id' => $sub->id,
                        'answer_text' => $sub->answer_text ?? '',
                        'external_link' => $sub->external_link ?? '',
                        'submitted_at' => $sub->submitted_at->toIso8601String(),
                        'is_late' => $sub->is_late,
                        'status' => $sub->status,
                        'score' => $sub->score !== null ? (string) $sub->score : '',
                        'tutor_feedback' => $sub->tutor_feedback ?? '',
                        'graded_at' => $sub->graded_at?->toIso8601String(),
                        'attachment' => $sub->attachmentDocument ? [
                            'id' => $sub->attachmentDocument->id,
                            'uuid' => $sub->attachmentDocument->uuid,
                            'category' => $sub->attachmentDocument->category,
                            'original_name' => $sub->attachmentDocument->original_name,
                            'mime_type' => $sub->attachmentDocument->mime_type,
                            'size_bytes' => $sub->attachmentDocument->size_bytes,
                            'signed_url' => $privateDocuments->temporarySignedUrl($sub->attachmentDocument, 15),
                        ] : null,
                    ] : null,
                ];
            })->all();

        return Inertia::render('tutor/Materials/AssignmentShow', [
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'learning_mode' => $assignment->learning_mode,
                'due_at' => $assignment->due_at->toIso8601String(),
                'max_score' => $assignment->max_score,
                'allow_late_submission' => $assignment->allow_late_submission,
                'is_published' => $assignment->is_published,
                'study_group_name' => $assignment->teachingAssignment?->studyGroup?->name ?? '-',
                'subject_name' => $assignment->teachingAssignment?->subject?->name ?? '-',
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
            'roster' => $roster,
        ]);
    }

    public function gradeSubmission(
        Request $request,
        LearningAssignment $assignment,
        AssignmentSubmission $submission,
    ): RedirectResponse {
        Gate::authorize('grade', $assignment);

        if ($submission->learning_assignment_id !== $assignment->id) {
            abort(404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:dinilai,perlu_perbaikan'],
            'score' => ['required_if:status,dinilai', 'nullable', 'numeric', 'min:0', "max:{$assignment->max_score}"],
            'tutor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'status' => $validated['status'],
            'score' => $validated['score'] !== null ? (float) $validated['score'] : null,
            'tutor_feedback' => isset($validated['tutor_feedback']) && trim($validated['tutor_feedback']) !== ''
                ? trim($validated['tutor_feedback'])
                : null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        return back()->with('success', 'Penilaian & umpan balik tugas Warga Belajar berhasil disimpan.');
    }
}
