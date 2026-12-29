<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\EducationProgram;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PublicSiteCacheService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TutorController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tutor::class);

        $search = trim((string) $request->string('cari', ''));
        $employment = trim((string) $request->string('kepegawaian', ''));
        $statusFilter = trim((string) $request->string('status', ''));
        $semesterId = $request->integer('semester_id');
        $canViewSensitive = $request->user()->can('tutors.view_sensitive');

        $semesters = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get();

        $selectedSemester = $semesterId > 0
            ? $semesters->firstWhere('id', $semesterId)
            : $semesters->firstWhere('is_active', true) ?? $semesters->first();

        $activeSemesterId = $selectedSemester?->id;

        $tutors = Tutor::query()
            ->with([
                'user:id,username,is_active',
                'homeroomStudyGroups' => fn ($q) => $q->where('is_active', true)->select(['id', 'homeroom_tutor_id', 'name', 'code']),
                'teachingAssignments' => fn ($q) => $q
                    ->where('is_active', true)
                    ->when($activeSemesterId, fn ($sub) => $sub->where('semester_id', $activeSemesterId))
                    ->with(['studyGroup:id,name', 'subject:id,name,code']),
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")
                        ->orWhere('nuptk', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%");
                });
            })
            ->when(in_array($employment, ['tetap_yayasan', 'honorer', 'mitra_instruktur'], true), fn ($q) => $q->where('employment_status', $employment))
            ->when($statusFilter === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('full_name')
            ->get()
            ->map(static function (Tutor $tutor) use ($canViewSensitive): array {
                $weeklyHours = round((float) $tutor->teachingAssignments->sum('planned_weekly_hours'), 2);
                $hourlyRate = (float) $tutor->honorarium_rate_per_hour;
                $monthlyEstimate = round($weeklyHours * 4 * $hourlyRate, 2);

                return [
                    'id' => $tutor->id,
                    'employee_number' => $tutor->employee_number,
                    'nuptk' => $tutor->nuptk,
                    'nik' => $canViewSensitive ? $tutor->nik : Student::maskIdentifier($tutor->nik),
                    'display_name' => $tutor->displayName(),
                    'full_name' => $tutor->full_name,
                    'gender' => $tutor->gender,
                    'phone' => $tutor->phone,
                    'email' => $tutor->email,
                    'highest_education' => $tutor->highest_education,
                    'major' => $tutor->major,
                    'is_certified' => $tutor->is_certified,
                    'specialization' => $tutor->specialization,
                    'employment_status' => $tutor->employment_status,
                    'honorarium_rate_per_hour' => $canViewSensitive ? number_format($hourlyRate, 2, '.', '') : null,
                    'estimated_monthly_honorarium' => $canViewSensitive ? number_format($monthlyEstimate, 2, '.', '') : null,
                    'is_active' => $tutor->is_active,
                    'show_on_public_web' => $tutor->show_on_public_web,
                    'photo_url' => $tutor->photo_public_path ? Storage::disk('public')->url($tutor->photo_public_path) : null,
                    'portal_username' => $tutor->user?->username,
                    'homeroom_groups' => $tutor->homeroomStudyGroups->map(static fn (StudyGroup $g): string => $g->name)->all(),
                    'assignments_count' => $tutor->teachingAssignments->count(),
                    'total_weekly_hours' => $weeklyHours,
                    'subjects_summary' => $tutor->teachingAssignments
                        ->map(static fn (TeachingAssignment $a): string => ($a->subject?->name ?? '-').' ('.($a->studyGroup?->name ?? '-').')')
                        ->all(),
                ];
            });

        $summary = [
            'total_active' => Tutor::query()->where('is_active', true)->count(),
            'public_visible' => Tutor::query()->where('is_active', true)->where('show_on_public_web', true)->count(),
            'certified_count' => Tutor::query()->where('is_active', true)->where('is_certified', true)->count(),
            'total_weekly_hours' => round((float) $tutors->sum('total_weekly_hours'), 2),
            'total_estimated_monthly_honorarium' => $canViewSensitive
                ? number_format((float) $tutors->sum(static fn (array $row): float => (float) ($row['estimated_monthly_honorarium'] ?? 0)), 2, '.', '')
                : null,
        ];

        return Inertia::render('admin/Tutors/Index', [
            'tutors' => $tutors->values()->all(),
            'summary' => $summary,
            'semesters' => $semesters->map(static fn (Semester $s): array => [
                'id' => $s->id,
                'label' => ($s->academicYear?->name ?? '').' — '.$s->name,
                'is_active' => $s->is_active,
            ])->all(),
            'selectedSemesterId' => $activeSemesterId,
            'filters' => [
                'cari' => $search,
                'kepegawaian' => $employment,
                'status' => $statusFilter,
                'semester_id' => $activeSemesterId ?? '',
            ],
            'canManage' => $request->user()->can('tutors.manage'),
            'canViewSensitive' => $canViewSensitive,
        ]);
    }

    public function store(
        Request $request,
        SequenceGeneratorService $sequence,
        PublicSiteCacheService $cache,
    ): RedirectResponse {
        Gate::authorize('create', Tutor::class);

        $validated = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:30', 'unique:tutors,employee_number'],
            'nuptk' => ['nullable', 'string', 'max:30', 'unique:tutors,nuptk'],
            'nik' => ['nullable', 'digits:16'],
            'full_name' => ['required', 'string', 'max:150'],
            'front_title' => ['nullable', 'string', 'max:30'],
            'back_title' => ['nullable', 'string', 'max:50'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'highest_education' => ['required', 'string', 'max:30'],
            'major' => ['nullable', 'string', 'max:120'],
            'university' => ['nullable', 'string', 'max:150'],
            'is_certified' => ['required', 'boolean'],
            'certification_number' => ['nullable', 'string', 'max:80'],
            'specialization' => ['required', 'string', 'max:200'],
            'employment_status' => ['required', 'string', 'in:tetap_yayasan,honorer,mitra_instruktur'],
            'honorarium_rate_per_hour' => ['required', 'numeric', 'min:0'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
            'show_on_public_web' => ['required', 'boolean'],
            'public_bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $employeeNumber = trim((string) ($validated['employee_number'] ?? ''));
        if ($employeeNumber === '') {
            do {
                $employeeNumber = $sequence->nextCode('TTR', now()->format('Y'), 3);
            } while (Tutor::query()->where('employee_number', $employeeNumber)->exists());
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('tutors', 'public');
        }

        unset($validated['photo']);

        $tutor = Tutor::query()->create([
            ...$validated,
            'employee_number' => $employeeNumber,
            'photo_public_path' => $photoPath,
        ]);

        $cache->clear();

        return redirect()
            ->route('admin.tutors.show', $tutor)
            ->with('success', "Data Tutor {$tutor->displayName()} berhasil ditambahkan.");
    }

    public function show(Request $request, Tutor $tutor): Response
    {
        Gate::authorize('view', $tutor);

        $tutor->load([
            'user:id,username,email,is_active,last_login_at',
            'homeroomStudyGroups' => fn ($q) => $q
                ->with(['educationProgram:id,name', 'programLevel:id,name', 'academicYear:id,name'])
                ->withCount('activeStudents')
                ->orderByDesc('is_active')
                ->orderBy('name'),
            'teachingAssignments' => fn ($q) => $q
                ->with([
                    'academicYear:id,name',
                    'semester:id,name,is_active',
                    'studyGroup:id,name,code,education_program_id',
                    'studyGroup.educationProgram:id,name',
                    'subject:id,code,name,group_category,default_skk_weight',
                ])
                ->orderByDesc('is_active')
                ->latest(),
        ]);

        $canViewSensitive = $request->user()->can('tutors.view_sensitive');
        $activeSemesterHours = round(
            (float) $tutor->teachingAssignments
                ->filter(static fn (TeachingAssignment $a): bool => $a->is_active && ($a->semester?->is_active ?? false))
                ->sum('planned_weekly_hours'),
            2,
        );
        $hourlyRate = (float) $tutor->honorarium_rate_per_hour;

        return Inertia::render('admin/Tutors/Show', [
            'tutor' => [
                'id' => $tutor->id,
                'employee_number' => $tutor->employee_number,
                'nuptk' => $tutor->nuptk ?? '',
                'nik' => $canViewSensitive ? ($tutor->nik ?? '') : (Student::maskIdentifier($tutor->nik) ?? ''),
                'display_name' => $tutor->displayName(),
                'full_name' => $tutor->full_name,
                'front_title' => $tutor->front_title ?? '',
                'back_title' => $tutor->back_title ?? '',
                'gender' => $tutor->gender,
                'birth_place' => $tutor->birth_place ?? '',
                'birth_date' => $tutor->birth_date?->toDateString() ?? '',
                'phone' => $tutor->phone ?? '',
                'email' => $tutor->email ?? '',
                'address' => $tutor->address ?? '',
                'highest_education' => $tutor->highest_education,
                'major' => $tutor->major ?? '',
                'university' => $tutor->university ?? '',
                'is_certified' => $tutor->is_certified,
                'certification_number' => $tutor->certification_number ?? '',
                'specialization' => $tutor->specialization,
                'employment_status' => $tutor->employment_status,
                'honorarium_rate_per_hour' => $canViewSensitive ? number_format($hourlyRate, 2, '.', '') : null,
                'active_weekly_hours' => $activeSemesterHours,
                'estimated_monthly_honorarium' => $canViewSensitive
                    ? number_format(round($activeSemesterHours * 4 * $hourlyRate, 2), 2, '.', '')
                    : null,
                'joined_at' => $tutor->joined_at?->toDateString() ?? '',
                'is_active' => $tutor->is_active,
                'show_on_public_web' => $tutor->show_on_public_web,
                'public_bio' => $tutor->public_bio ?? '',
                'photo_url' => $tutor->photo_public_path ? Storage::disk('public')->url($tutor->photo_public_path) : null,
                'portal_account' => $tutor->user ? [
                    'username' => $tutor->user->username,
                    'email' => $tutor->user->email,
                    'is_active' => $tutor->user->is_active,
                    'last_login_at' => $tutor->user->last_login_at?->toIso8601String(),
                ] : null,
                'homeroom_groups' => $tutor->homeroomStudyGroups->map(static fn (StudyGroup $g): array => [
                    'id' => $g->id,
                    'code' => $g->code,
                    'name' => $g->name,
                    'academic_year_name' => $g->academicYear?->name ?? '-',
                    'program_name' => $g->educationProgram?->name ?? '-',
                    'level_name' => $g->programLevel?->name ?? '-',
                    'active_students_count' => (int) $g->active_students_count,
                    'capacity' => $g->capacity,
                    'is_active' => $g->is_active,
                ])->all(),
                'teaching_assignments' => $tutor->teachingAssignments->map(static fn (TeachingAssignment $a): array => [
                    'id' => $a->id,
                    'academic_year_name' => $a->academicYear?->name ?? '-',
                    'semester_id' => $a->semester_id,
                    'semester_name' => $a->semester?->name ?? '-',
                    'semester_is_active' => (bool) ($a->semester?->is_active ?? false),
                    'study_group_id' => $a->study_group_id,
                    'study_group_name' => $a->studyGroup?->name ?? '-',
                    'program_name' => $a->studyGroup?->educationProgram?->name ?? '-',
                    'subject_code' => $a->subject?->code ?? '-',
                    'subject_name' => $a->subject?->name ?? '-',
                    'subject_category' => $a->subject?->group_category ?? 'umum',
                    'skk_weight' => $a->skk_weight,
                    'planned_weekly_hours' => (float) $a->planned_weekly_hours,
                    'learning_mode' => $a->learning_mode,
                    'notes' => $a->notes ?? '',
                    'is_active' => $a->is_active,
                ])->all(),
            ],
            'semesters' => Semester::query()
                ->with('academicYear:id,name')
                ->orderByDesc('is_active')
                ->orderByDesc('starts_on')
                ->get()
                ->map(static fn (Semester $s): array => [
                    'id' => $s->id,
                    'label' => ($s->academicYear?->name ?? '').' — '.$s->name,
                    'is_active' => $s->is_active,
                ])->all(),
            'studyGroups' => StudyGroup::query()
                ->where('is_active', true)
                ->with('educationProgram:id,name')
                ->orderBy('name')
                ->get()
                ->map(static fn (StudyGroup $g): array => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'education_program_id' => $g->education_program_id,
                    'program_name' => $g->educationProgram?->name ?? '-',
                ])->all(),
            'subjects' => Subject::query()
                ->where('is_active', true)
                ->orderBy('education_program_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'education_program_id', 'code', 'name', 'group_category', 'default_skk_weight']),
            'programs' => EducationProgram::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'code']),
            'canManage' => $request->user()->can('tutors.manage'),
            'canAssign' => $request->user()->can('tutors.assign'),
            'canViewSensitive' => $canViewSensitive,
        ]);
    }

    public function update(
        Request $request,
        Tutor $tutor,
        PublicSiteCacheService $cache,
    ): RedirectResponse {
        Gate::authorize('update', $tutor);

        $validated = $request->validate([
            'employee_number' => ['required', 'string', 'max:30', Rule::unique('tutors', 'employee_number')->ignore($tutor->id)],
            'nuptk' => ['nullable', 'string', 'max:30', Rule::unique('tutors', 'nuptk')->ignore($tutor->id)],
            'nik' => ['nullable', 'digits:16'],
            'full_name' => ['required', 'string', 'max:150'],
            'front_title' => ['nullable', 'string', 'max:30'],
            'back_title' => ['nullable', 'string', 'max:50'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'highest_education' => ['required', 'string', 'max:30'],
            'major' => ['nullable', 'string', 'max:120'],
            'university' => ['nullable', 'string', 'max:150'],
            'is_certified' => ['required', 'boolean'],
            'certification_number' => ['nullable', 'string', 'max:80'],
            'specialization' => ['required', 'string', 'max:200'],
            'employment_status' => ['required', 'string', 'in:tetap_yayasan,honorer,mitra_instruktur'],
            'honorarium_rate_per_hour' => ['nullable', 'numeric', 'min:0'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
            'show_on_public_web' => ['required', 'boolean'],
            'public_bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            if ($tutor->photo_public_path) {
                Storage::disk('public')->delete($tutor->photo_public_path);
            }
            $validated['photo_public_path'] = $request->file('photo')->store('tutors', 'public');
        }
        unset($validated['photo']);

        if (! $request->user()->can('tutors.view_sensitive')) {
            unset($validated['nik'], $validated['honorarium_rate_per_hour']);
        } elseif (! array_key_exists('honorarium_rate_per_hour', $validated) || $validated['honorarium_rate_per_hour'] === null) {
            unset($validated['honorarium_rate_per_hour']);
        }

        $tutor->update($validated);
        $cache->clear();

        return back()->with('success', "Profil Tutor {$tutor->displayName()} berhasil diperbarui.");
    }

    public function destroy(Tutor $tutor, PublicSiteCacheService $cache): RedirectResponse
    {
        Gate::authorize('delete', $tutor);

        if ($tutor->homeroomStudyGroups()->exists() || $tutor->teachingAssignments()->exists()) {
            return back()->with('error', 'Tutor masih tercatat sebagai Wali Rombel atau memiliki penugasan mengajar. Lepaskan penugasan terlebih dahulu atau ubah statusnya menjadi nonaktif.');
        }

        if ($tutor->photo_public_path) {
            Storage::disk('public')->delete($tutor->photo_public_path);
        }

        $tutor->delete();
        $cache->clear();

        return redirect()->route('admin.tutors.index')->with('success', 'Data Tutor berhasil dihapus.');
    }

    public function syncPortalAccount(Tutor $tutor): RedirectResponse
    {
        Gate::authorize('update', $tutor);

        $defaultPassword = $tutor->birth_date
            ? $tutor->birth_date->format('dmY')
            : 'KarsaTutor2026!';

        if ($tutor->user) {
            $tutor->user->update([
                'name' => $tutor->displayName(),
                'password' => Hash::make($defaultPassword),
                'is_active' => $tutor->is_active,
            ]);

            return back()->with('success', "Kata sandi akun portal {$tutor->user->username} berhasil diatur ulang.");
        }

        $baseUsername = 'tutor.'.Str::slug(Str::before($tutor->full_name, ' '));
        $username = $baseUsername;
        $counter = 2;
        while (User::query()->where('username', $username)->exists()) {
            $username = "{$baseUsername}{$counter}";
            $counter++;
        }

        $emailCandidate = $tutor->email && ! User::query()->where('email', $tutor->email)->exists()
            ? $tutor->email
            : null;

        $user = User::query()->create([
            'name' => $tutor->displayName(),
            'username' => $username,
            'email' => $emailCandidate,
            'phone' => $tutor->phone,
            'password' => Hash::make($defaultPassword),
            'is_active' => $tutor->is_active,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([UserRole::Tutor->value]);

        $tutor->update(['user_id' => $user->id]);

        return back()->with('success', "Akun portal Tutor aktif! Username: {$user->username}, kata sandi awal: ".($tutor->birth_date ? 'tanggal lahir (DDMMYYYY).' : 'KarsaTutor2026!'));
    }

    public function storeAssignment(Request $request, Tutor $tutor): RedirectResponse
    {
        Gate::authorize('assign', $tutor);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'study_group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'skk_weight' => ['required', 'integer', 'min:1', 'max:20'],
            'planned_weekly_hours' => ['required', 'numeric', 'min:0.5', 'max:40'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,campuran'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $exists = TeachingAssignment::query()
            ->where('semester_id', $validated['semester_id'])
            ->where('study_group_id', $validated['study_group_id'])
            ->where('subject_id', $validated['subject_id'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'subject_id' => 'Mata pelajaran pada rombel dan semester tersebut sudah memiliki tutor pengampu.',
            ]);
        }

        $semester = Semester::query()->findOrFail($validated['semester_id']);

        TeachingAssignment::query()->create([
            ...$validated,
            'academic_year_id' => $semester->academic_year_id,
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Penugasan mengajar berhasil ditambahkan.');
    }

    public function destroyAssignment(Tutor $tutor, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('assign', $tutor);

        if ($assignment->tutor_id !== $tutor->id) {
            abort(404);
        }

        $assignment->delete();

        return back()->with('success', 'Penugasan mengajar berhasil dihapus.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        if (! $request->user()->can('tutors.assign') && ! $request->user()->can('study_groups.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah mata pelajaran.');
        }

        $validated = $request->validate([
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'code' => ['required', 'string', 'max:30', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
            'group_category' => ['required', 'string', 'in:umum,pemberdayaan,keterampilan,keaksaraan'],
            'default_skk_weight' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        Subject::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'sort_order' => (int) Subject::query()->where('education_program_id', $validated['education_program_id'])->max('sort_order') + 1,
            'is_active' => true,
        ]);

        return back()->with('success', 'Mata pelajaran baru berhasil ditambahkan.');
    }
}
