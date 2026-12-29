<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Students\MutateStudentStatusAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\ProgramLevel;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\User;
use App\Services\PrivateDocumentService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Student::class);

        $search = trim((string) $request->string('cari', ''));
        $status = trim((string) $request->string('status', ''));
        $programId = $request->integer('program_id');
        $studyGroupId = $request->integer('study_group_id');
        $dapodikStatus = trim((string) $request->string('dapodik', ''));
        $canViewSensitiveNik = $request->user()->can('students.view_sensitive_nik');

        $students = Student::query()
            ->with([
                'educationProgram:id,name,code',
                'currentProgramLevel:id,name,phase_code',
                'currentStudyGroup:id,name,code',
                'user:id,username,is_active',
            ])
            ->when($search !== '', function ($q) use ($search, $canViewSensitiveNik): void {
                $q->where(function ($sub) use ($search, $canViewSensitiveNik): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis_local', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                    if ($canViewSensitiveNik) {
                        $sub->orWhere('nik', 'like', "%{$search}%");
                    }
                });
            })
            ->when(in_array($status, ['aktif', 'cuti', 'mutasi_keluar', 'putus_belajar', 'lulus'], true), fn ($q) => $q->where('status', $status))
            ->when($programId > 0, fn ($q) => $q->where('education_program_id', $programId))
            ->when($studyGroupId > 0, fn ($q) => $q->where('current_study_group_id', $studyGroupId))
            ->when(in_array($dapodikStatus, ['lengkap', 'belum_lengkap', 'perlu_validasi'], true), fn ($q) => $q->where('dapodik_sync_status', $dapodikStatus))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (Student $student): array => [
                'id' => $student->id,
                'nis_local' => $student->nis_local,
                'nisn' => $student->nisn,
                'nik' => $canViewSensitiveNik ? $student->nik : Student::maskIdentifier($student->nik),
                'full_name' => $student->full_name,
                'gender' => $student->gender,
                'program_name' => $student->educationProgram?->name ?? '-',
                'level_name' => $student->currentProgramLevel?->name ?? '-',
                'study_group_name' => $student->currentStudyGroup?->name,
                'preferred_learning_mode' => $student->preferred_learning_mode,
                'dapodik_sync_status' => $student->dapodik_sync_status,
                'status' => $student->status,
                'has_portal_account' => $student->user !== null,
            ]);

        $statusCounts = [
            'aktif' => Student::query()->where('status', 'aktif')->count(),
            'cuti' => Student::query()->where('status', 'cuti')->count(),
            'mutasi_keluar' => Student::query()->where('status', 'mutasi_keluar')->count(),
            'putus_belajar' => Student::query()->where('status', 'putus_belajar')->count(),
            'lulus' => Student::query()->where('status', 'lulus')->count(),
        ];

        return Inertia::render('admin/Students/Index', [
            'students' => $students,
            'statusCounts' => $statusCounts,
            'programs' => EducationProgram::query()->with('levels:id,education_program_id,name')->orderBy('sort_order')->get(['id', 'name', 'code']),
            'studyGroups' => StudyGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'education_program_id']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name']),
            'filters' => [
                'cari' => $search,
                'status' => $status,
                'program_id' => $programId ?: '',
                'study_group_id' => $studyGroupId ?: '',
                'dapodik' => $dapodikStatus,
            ],
            'canManage' => $request->user()->can('students.manage'),
            'canViewSensitiveNik' => $canViewSensitiveNik,
        ]);
    }

    public function store(Request $request, SequenceGeneratorService $sequence): RedirectResponse
    {
        Gate::authorize('create', Student::class);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', 'unique:students,nik'],
            'kk_number' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits:10', 'unique:students,nisn'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'religion' => ['required', 'string', 'max:30'],
            'marital_status' => ['required', 'string', 'in:belum_kawin,kawin,cerai_hidup,cerai_mati'],
            'occupation' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'current_program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'current_study_group_id' => ['nullable', 'integer', 'exists:study_groups,id'],
            'enrolled_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'entry_date' => ['required', 'date'],
            'entry_type' => ['required', 'string', 'in:baru,pindahan,kembali_belajar'],
            'preferred_learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
        ]);

        $student = DB::transaction(function () use ($validated, $sequence, $request): Student {
            $year = now()->format('Y');
            $progPart = str_pad((string) $validated['education_program_id'], 2, '0', STR_PAD_LEFT);
            do {
                $raw = $sequence->nextCode('NIS', "{$year}{$progPart}", 3);
                $parts = explode('-', $raw);
                $nisLocal = $year.$progPart.end($parts);
            } while (Student::query()->where('nis_local', $nisLocal)->exists());

            $student = Student::query()->create([
                ...$validated,
                'nis_local' => $nisLocal,
                'dapodik_sync_status' => $validated['kk_number'] ? 'lengkap' : 'belum_lengkap',
                'status' => 'aktif',
            ]);

            if (! empty($validated['current_study_group_id'])) {
                StudyGroupEnrollment::query()->create([
                    'study_group_id' => $validated['current_study_group_id'],
                    'student_id' => $student->id,
                    'enrolled_at' => $validated['entry_date'],
                    'status' => 'aktif',
                ]);
            }

            StudentStatusHistory::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $validated['enrolled_academic_year_id'],
                'previous_status' => null,
                'new_status' => 'aktif',
                'from_study_group_id' => null,
                'to_study_group_id' => $validated['current_study_group_id'] ?? null,
                'effective_date' => $validated['entry_date'],
                'reason' => 'Pencatatan langsung Buku Induk Warga Belajar oleh pengelola.',
                'recorded_by' => $request->user()->id,
            ]);

            return $student;
        });

        return redirect()
            ->route('admin.students.show', $student)
            ->with('success', "Warga Belajar {$student->full_name} berhasil ditambahkan dengan NIS {$student->nis_local}.");
    }

    public function show(
        Request $request,
        Student $student,
        PrivateDocumentService $privateDocuments,
    ): Response {
        Gate::authorize('view', $student);

        $student->load([
            'user:id,username,email,is_active,last_login_at',
            'educationProgram:id,name,code,equivalency_label',
            'currentProgramLevel:id,name,phase_code',
            'currentStudyGroup.homeroomTutor:id,full_name,front_title,back_title',
            'enrolledAcademicYear:id,name',
            'guardians.user:id,username,is_active',
            'documents',
            'statusHistories.fromStudyGroup:id,name',
            'statusHistories.toStudyGroup:id,name',
            'statusHistories.recorder:id,name',
        ]);

        $canViewSensitiveNik = $request->user()->can('students.view_sensitive_nik');
        $canViewDocs = $request->user()->can('students.manage') || $canViewSensitiveNik;

        return Inertia::render('admin/Students/Show', [
            'student' => [
                'id' => $student->id,
                'nis_local' => $student->nis_local,
                'nisn' => $student->nisn ?? '',
                'nik' => $canViewSensitiveNik ? $student->nik : (Student::maskIdentifier($student->nik) ?? ''),
                'kk_number' => $canViewSensitiveNik ? ($student->kk_number ?? '') : (Student::maskIdentifier($student->kk_number) ?? ''),
                'full_name' => $student->full_name,
                'gender' => $student->gender,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date->toDateString(),
                'religion' => $student->religion,
                'marital_status' => $student->marital_status,
                'occupation' => $student->occupation ?? '',
                'phone' => $student->phone ?? '',
                'email' => $student->email ?? '',
                'address' => $student->address,
                'village' => $student->village ?? '',
                'district' => $student->district ?? '',
                'city' => $student->city ?? '',
                'province' => $student->province ?? '',
                'postal_code' => $student->postal_code ?? '',
                'education_program_id' => $student->education_program_id,
                'program_name' => $student->educationProgram?->name ?? '-',
                'current_program_level_id' => $student->current_program_level_id,
                'level_name' => $student->currentProgramLevel?->name ?? '-',
                'current_study_group_id' => $student->current_study_group_id,
                'study_group_name' => $student->currentStudyGroup?->name,
                'homeroom_tutor_name' => $student->currentStudyGroup?->homeroomTutor?->displayName(),
                'academic_year_name' => $student->enrolledAcademicYear?->name ?? '-',
                'entry_date' => $student->entry_date->toDateString(),
                'entry_type' => $student->entry_type,
                'preferred_learning_mode' => $student->preferred_learning_mode,
                'dapodik_sync_status' => $student->dapodik_sync_status,
                'status' => $student->status,
                'graduation_date' => $student->graduation_date?->toDateString(),
                'diploma_serial_number' => $student->diploma_serial_number,
                'portal_account' => $student->user ? [
                    'username' => $student->user->username,
                    'email' => $student->user->email,
                    'is_active' => $student->user->is_active,
                    'last_login_at' => $student->user->last_login_at?->toIso8601String(),
                ] : null,
                'guardians' => $student->guardians->map(static fn (StudentGuardian $g): array => [
                    'id' => $g->id,
                    'relationship' => $g->relationship,
                    'full_name' => $g->full_name,
                    'nik' => $canViewSensitiveNik ? $g->nik : Student::maskIdentifier($g->nik),
                    'phone' => $g->phone,
                    'occupation' => $g->occupation,
                    'is_primary_contact' => $g->is_primary_contact,
                    'portal_username' => $g->user?->username,
                ])->all(),
                'documents' => $canViewDocs
                    ? $student->documents->map(static fn ($doc): array => [
                        'id' => $doc->id,
                        'uuid' => $doc->uuid,
                        'category' => $doc->category,
                        'original_name' => $doc->original_name,
                        'mime_type' => $doc->mime_type,
                        'size_bytes' => $doc->size_bytes,
                        'verification_status' => $doc->verification_status,
                        'signed_url' => $privateDocuments->temporarySignedUrl($doc, 15),
                    ])->all()
                    : [],
                'status_histories' => $student->statusHistories->map(static fn (StudentStatusHistory $h): array => [
                    'id' => $h->id,
                    'previous_status' => $h->previous_status,
                    'new_status' => $h->new_status,
                    'from_study_group_name' => $h->fromStudyGroup?->name,
                    'to_study_group_name' => $h->toStudyGroup?->name,
                    'effective_date' => $h->effective_date->toDateString(),
                    'reference_number' => $h->reference_number,
                    'reason' => $h->reason,
                    'recorder_name' => $h->recorder?->name ?? 'Sistem',
                ])->all(),
            ],
            'levels' => ProgramLevel::query()
                ->where('education_program_id', $student->education_program_id)
                ->orderBy('id')
                ->get(['id', 'name']),
            'studyGroups' => StudyGroup::query()
                ->where('education_program_id', $student->education_program_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'canManage' => $request->user()->can('students.manage'),
            'canMutateStatus' => $request->user()->can('students.mutate_status'),
            'canViewSensitiveNik' => $canViewSensitiveNik,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', Rule::unique('students', 'nik')->ignore($student->id)],
            'kk_number' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits:10', Rule::unique('students', 'nisn')->ignore($student->id)],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'religion' => ['required', 'string', 'max:30'],
            'marital_status' => ['required', 'string', 'in:belum_kawin,kawin,cerai_hidup,cerai_mati'],
            'occupation' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'current_program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'preferred_learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'dapodik_sync_status' => ['required', 'string', 'in:lengkap,belum_lengkap,perlu_validasi'],
        ]);

        $student->update($validated);

        return back()->with('success', "Biodata Buku Induk {$student->full_name} berhasil diperbarui.");
    }

    public function mutateStatus(
        Request $request,
        Student $student,
        MutateStudentStatusAction $action,
    ): RedirectResponse {
        Gate::authorize('mutateStatus', $student);

        $validated = $request->validate([
            'new_status' => ['required', 'string', 'in:aktif,cuti,mutasi_keluar,putus_belajar,lulus'],
            'to_study_group_id' => ['nullable', 'integer', 'exists:study_groups,id'],
            'effective_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'graduation_date' => ['nullable', 'date'],
            'diploma_serial_number' => ['nullable', 'string', 'max:50', Rule::unique('students', 'diploma_serial_number')->ignore($student->id)],
        ]);

        $action->execute($student, $request->user(), $validated);

        return back()->with('success', 'Perubahan status & penempatan Warga Belajar berhasil dicatat ke riwayat Buku Induk.');
    }

    public function storeGuardian(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $validated = $request->validate([
            'relationship' => ['required', 'string', 'in:ayah,ibu,wali,pasangan'],
            'full_name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'phone' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'is_primary_contact' => ['required', 'boolean'],
        ]);

        $student->guardians()->create($validated);

        return back()->with('success', 'Data orang tua / wali berhasil ditambahkan.');
    }

    public function destroyGuardian(StudentGuardian $guardian): RedirectResponse
    {
        Gate::authorize('update', $guardian->student);
        $guardian->delete();

        return back()->with('success', 'Data orang tua / wali berhasil dihapus.');
    }

    public function uploadDocument(
        Request $request,
        Student $student,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        Gate::authorize('update', $student);

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:kk,akta_lahir,ktp_kia,pas_foto,ijazah_sebelumnya,rapor_sebelumnya,surat_pindah'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $privateDocuments->storeUploadedFile(
            $request->file('document_file'),
            $validated['category'],
            $student,
            $request->user(),
        );

        return back()->with('success', 'Dokumen arsip Warga Belajar berhasil diunggah ke penyimpanan privat.');
    }

    public function syncPortalAccount(Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $defaultPassword = $student->birth_date->format('dmY');

        if ($student->user) {
            $student->user->update([
                'name' => $student->full_name,
                'password' => Hash::make($defaultPassword),
                'is_active' => $student->status === 'aktif',
            ]);

            return back()->with('success', "Kata sandi akun portal {$student->user->username} berhasil diatur ulang ke tanggal lahir (DDMMYYYY).");
        }

        $emailCandidate = $student->email && ! User::query()->where('email', $student->email)->exists()
            ? $student->email
            : null;

        $user = User::query()->create([
            'name' => $student->full_name,
            'username' => $student->nis_local,
            'email' => $emailCandidate,
            'phone' => $student->phone,
            'password' => Hash::make($defaultPassword),
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([UserRole::WargaBelajar->value]);

        $student->update(['user_id' => $user->id]);

        return back()->with('success', "Akun portal WB aktif! Username: {$user->username}, kata sandi awal: tanggal lahir (DDMMYYYY).");
    }
}
