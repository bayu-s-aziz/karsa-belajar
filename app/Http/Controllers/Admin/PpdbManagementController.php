<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ppdb\ConvertApplicantToStudentAction;
use App\Actions\Ppdb\SubmitPpdbApplicationAction;
use App\Actions\Ppdb\VerifyPpdbApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\StorePpdbApplicationRequest;
use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\PpdbApplication;
use App\Models\PpdbWave;
use App\Models\ProgramLevel;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Services\PpdbProofPdfService;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PpdbManagementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PpdbApplication::class);

        $search = trim((string) $request->string('cari', ''));
        $status = trim((string) $request->string('status', ''));
        $programId = $request->integer('program_id');
        $waveId = $request->integer('wave_id');
        $canViewSensitiveNik = $request->user()->can('students.view_sensitive_nik');

        $applications = PpdbApplication::query()
            ->with([
                'wave:id,name',
                'educationProgram:id,name,code',
                'assignedStudyGroup:id,name',
                'convertedStudent:id,nis_local',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['menunggu_verifikasi', 'perlu_revisi', 'diterima', 'ditolak', 'dikonversi_wb'], true), fn ($q) => $q->where('status', $status))
            ->when($programId > 0, fn ($q) => $q->where('education_program_id', $programId))
            ->when($waveId > 0, fn ($q) => $q->where('ppdb_wave_id', $waveId))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (PpdbApplication $app): array => [
                'id' => $app->id,
                'registration_number' => $app->registration_number,
                'full_name' => $app->full_name,
                'nik' => $canViewSensitiveNik ? $app->nik : Student::maskIdentifier($app->nik),
                'phone' => $app->phone,
                'entry_channel' => $app->entry_channel,
                'applicant_type' => $app->applicant_type,
                'economic_condition' => $app->economic_condition,
                'wave_name' => $app->wave?->name ?? '-',
                'program_name' => $app->educationProgram?->name ?? '-',
                'assigned_study_group_name' => $app->assignedStudyGroup?->name,
                'converted_nis_local' => $app->convertedStudent?->nis_local,
                'status' => $app->status,
                'created_at' => $app->created_at?->toIso8601String(),
            ]);

        $waves = PpdbWave::query()
            ->with('academicYear:id,name')
            ->withCount('applications')
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start')
            ->get()
            ->map(static fn (PpdbWave $wave): array => [
                'id' => $wave->id,
                'academic_year_id' => $wave->academic_year_id,
                'academic_year_name' => $wave->academicYear?->name ?? '-',
                'code' => $wave->code,
                'name' => $wave->name,
                'registration_start' => $wave->registration_start->toDateString(),
                'registration_end' => $wave->registration_end->toDateString(),
                'quota' => $wave->quota,
                'registration_fee' => (string) $wave->registration_fee,
                'description' => $wave->description ?? '',
                'is_active' => $wave->is_active,
                'applications_count' => (int) $wave->applications_count,
            ]);

        $summary = [
            'menunggu_verifikasi' => PpdbApplication::query()->where('status', 'menunggu_verifikasi')->count(),
            'perlu_revisi' => PpdbApplication::query()->where('status', 'perlu_revisi')->count(),
            'diterima' => PpdbApplication::query()->where('status', 'diterima')->count(),
            'dikonversi_wb' => PpdbApplication::query()->where('status', 'dikonversi_wb')->count(),
            'ditolak' => PpdbApplication::query()->where('status', 'ditolak')->count(),
        ];

        return Inertia::render('admin/Ppdb/Index', [
            'applications' => $applications,
            'waves' => $waves,
            'summary' => $summary,
            'programs' => EducationProgram::query()->orderBy('sort_order')->get(['id', 'name', 'code']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name']),
            'filters' => [
                'cari' => $search,
                'status' => $status,
                'program_id' => $programId ?: '',
                'wave_id' => $waveId ?: '',
            ],
            'canCreateOffline' => $request->user()->can('ppdb.create_offline'),
            'canManageWaves' => $request->user()->can('ppdb.manage_waves'),
        ]);
    }

    public function createOffline(): Response
    {
        Gate::authorize('createOffline', PpdbApplication::class);

        $waves = PpdbWave::query()
            ->with('academicYear:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start')
            ->get(['id', 'academic_year_id', 'name', 'is_active']);

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->with(['levels' => fn ($q) => $q->orderBy('id')])
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'id' => $program->id,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'levels' => $program->levels->map(static fn (ProgramLevel $lvl): array => [
                    'id' => $lvl->id,
                    'name' => $lvl->name,
                ])->all(),
            ]);

        return Inertia::render('admin/Ppdb/CreateOffline', [
            'waves' => $waves,
            'programs' => $programs,
        ]);
    }

    public function storeOffline(
        StorePpdbApplicationRequest $request,
        SubmitPpdbApplicationAction $action,
    ): RedirectResponse {
        Gate::authorize('createOffline', PpdbApplication::class);

        $files = [];
        foreach (array_keys(SubmitPpdbApplicationAction::UPLOAD_FIELD_TO_CATEGORY) as $field) {
            $files[$field] = $request->file($field);
        }

        $application = $action->execute(
            $request->validated(),
            $files,
            'offline_operator',
            $request->user(),
            $request->ip(),
        );

        return redirect()
            ->route('admin.ppdb.show', $application)
            ->with('success', "Pendaftar offline berhasil dicatat dengan nomor {$application->registration_number}.");
    }

    public function show(
        Request $request,
        PpdbApplication $application,
        PrivateDocumentService $privateDocuments,
    ): Response {
        Gate::authorize('view', $application);

        $application->load([
            'wave.academicYear',
            'educationProgram',
            'targetProgramLevel',
            'assignedProgramLevel',
            'assignedStudyGroup',
            'convertedStudent.documents',
            'verifier:id,name',
            'documents',
        ]);

        $canViewSensitiveNik = $request->user()->can('students.view_sensitive_nik');
        $docs = $application->documents->isNotEmpty()
            ? $application->documents
            : ($application->convertedStudent?->documents ?? collect());

        $levels = ProgramLevel::query()
            ->where('education_program_id', $application->education_program_id)
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'phase_code']);

        $studyGroups = StudyGroup::query()
            ->where('education_program_id', $application->education_program_id)
            ->where('is_active', true)
            ->withCount('activeStudents')
            ->orderBy('name')
            ->get()
            ->map(static fn (StudyGroup $group): array => [
                'id' => $group->id,
                'code' => $group->code,
                'name' => $group->name,
                'program_level_id' => $group->program_level_id,
                'capacity' => $group->capacity,
                'active_students_count' => (int) $group->active_students_count,
            ]);

        return Inertia::render('admin/Ppdb/Show', [
            'application' => [
                'id' => $application->id,
                'registration_number' => $application->registration_number,
                'entry_channel' => $application->entry_channel,
                'applicant_type' => $application->applicant_type,
                'status' => $application->status,
                'wave_name' => $application->wave?->name ?? '-',
                'program_name' => $application->educationProgram?->name ?? '-',
                'equivalency_label' => $application->educationProgram?->equivalency_label ?? '-',
                'target_program_level_id' => $application->target_program_level_id,
                'target_level_name' => $application->targetProgramLevel?->name,
                'assigned_program_level_id' => $application->assigned_program_level_id,
                'assigned_level_name' => $application->assignedProgramLevel?->name,
                'assigned_study_group_id' => $application->assigned_study_group_id,
                'assigned_study_group_name' => $application->assignedStudyGroup?->name,
                'converted_student_id' => $application->converted_student_id,
                'converted_nis_local' => $application->convertedStudent?->nis_local,
                'full_name' => $application->full_name,
                'nik' => $canViewSensitiveNik ? $application->nik : Student::maskIdentifier($application->nik),
                'kk_number' => $canViewSensitiveNik ? $application->kk_number : Student::maskIdentifier($application->kk_number),
                'nisn' => $application->nisn,
                'gender' => $application->gender,
                'birth_place' => $application->birth_place,
                'birth_date' => $application->birth_date->toDateString(),
                'religion' => $application->religion,
                'marital_status' => $application->marital_status,
                'occupation' => $application->occupation,
                'phone' => $application->phone,
                'email' => $application->email,
                'address' => $application->address,
                'rt_rw' => $application->rt_rw,
                'village' => $application->village,
                'district' => $application->district,
                'city' => $application->city,
                'province' => $application->province,
                'postal_code' => $application->postal_code,
                'previous_school_name' => $application->previous_school_name,
                'previous_school_npsn' => $application->previous_school_npsn,
                'last_education_completed' => $application->last_education_completed,
                'leave_year' => $application->leave_year,
                'drop_out_reason' => $application->drop_out_reason,
                'preferred_learning_mode' => $application->preferred_learning_mode,
                'father_name' => $application->father_name,
                'mother_name' => $application->mother_name,
                'guardian_name' => $application->guardian_name,
                'guardian_relationship' => $application->guardian_relationship,
                'guardian_phone' => $application->guardian_phone,
                'guardian_occupation' => $application->guardian_occupation,
                'economic_condition' => $application->economic_condition,
                'revision_notes' => $application->revision_notes ?? '',
                'rejection_reason' => $application->rejection_reason ?? '',
                'verifier_name' => $application->verifier?->name,
                'verified_at' => $application->verified_at?->toIso8601String(),
                'created_at' => $application->created_at?->toIso8601String(),
                'documents' => $docs->map(static fn ($doc): array => [
                    'id' => $doc->id,
                    'uuid' => $doc->uuid,
                    'category' => $doc->category,
                    'original_name' => $doc->original_name,
                    'mime_type' => $doc->mime_type,
                    'size_bytes' => $doc->size_bytes,
                    'verification_status' => $doc->verification_status,
                    'verification_notes' => $doc->verification_notes ?? '',
                    'signed_url' => $privateDocuments->temporarySignedUrl($doc, 15),
                ])->all(),
            ],
            'levels' => $levels,
            'studyGroups' => $studyGroups,
            'canVerify' => $request->user()->can('ppdb.verify'),
            'canConvert' => $request->user()->can('ppdb.convert'),
        ]);
    }

    public function verify(
        Request $request,
        PpdbApplication $application,
        VerifyPpdbApplicationAction $action,
    ): RedirectResponse {
        Gate::authorize('verify', $application);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:menunggu_verifikasi,perlu_revisi,diterima,ditolak'],
            'revision_notes' => ['required_if:status,perlu_revisi', 'nullable', 'string', 'max:1500'],
            'rejection_reason' => ['required_if:status,ditolak', 'nullable', 'string', 'max:1500'],
            'assigned_program_level_id' => ['nullable', 'integer', 'exists:program_levels,id'],
            'assigned_study_group_id' => ['nullable', 'integer', 'exists:study_groups,id'],
            'document_reviews' => ['nullable', 'array'],
            'document_reviews.*.id' => ['required', 'integer'],
            'document_reviews.*.verification_status' => ['required', 'string', 'in:menunggu,valid,perlu_revisi'],
            'document_reviews.*.verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $action->execute($application, $request->user(), $validated);

        return back()->with('success', "Keputusan verifikasi pendaftar {$application->registration_number} berhasil disimpan.");
    }

    public function convert(
        Request $request,
        PpdbApplication $application,
        ConvertApplicantToStudentAction $action,
    ): RedirectResponse {
        Gate::authorize('convert', $application);

        $validated = $request->validate([
            'create_portal_account' => ['sometimes', 'boolean'],
        ]);

        $student = $action->execute(
            $application,
            $request->user(),
            (bool) ($validated['create_portal_account'] ?? true),
        );

        return redirect()
            ->route('admin.students.show', $student)
            ->with('success', "Pendaftar berhasil dikonversi ke Buku Induk Warga Belajar dengan NIS Lokal {$student->nis_local}.");
    }

    public function proofPdf(PpdbApplication $application, PpdbProofPdfService $pdfService): HttpResponse
    {
        Gate::authorize('view', $application);

        return $pdfService->render($application);
    }

    public function storeWave(Request $request): RedirectResponse
    {
        Gate::authorize('manage', PpdbWave::class);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'code' => ['required', 'string', 'max:30', 'unique:ppdb_waves,code'],
            'name' => ['required', 'string', 'max:120'],
            'registration_start' => ['required', 'date'],
            'registration_end' => ['required', 'date', 'after_or_equal:registration_start'],
            'quota' => ['required', 'integer', 'min:1', 'max:5000'],
            'registration_fee' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        PpdbWave::query()->create($validated);

        return back()->with('success', 'Gelombang PPDB baru berhasil ditambahkan.');
    }

    public function updateWave(Request $request, PpdbWave $wave): RedirectResponse
    {
        Gate::authorize('update', $wave);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('ppdb_waves', 'code')->ignore($wave->id)],
            'name' => ['required', 'string', 'max:120'],
            'registration_start' => ['required', 'date'],
            'registration_end' => ['required', 'date', 'after_or_equal:registration_start'],
            'quota' => ['required', 'integer', 'min:1', 'max:5000'],
            'registration_fee' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $wave->update($validated);

        return back()->with('success', "Gelombang {$wave->name} berhasil diperbarui.");
    }
}
