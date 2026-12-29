<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Finance\DecideStudentScholarshipAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentScholarshipRequest;
use App\Models\AcademicYear;
use App\Models\FeeComponent;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentScholarship;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScholarshipController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StudentScholarship::class);

        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name', 'is_active']);
        $yearId = $request->integer('academic_year_id');
        $selectedYear = $yearId > 0
            ? $academicYears->firstWhere('id', $yearId)
            : ($academicYears->firstWhere('is_active', true) ?? $academicYears->first());
        $activeYearId = $selectedYear?->id;

        $statusFilter = trim((string) $request->string('status', ''));

        $query = StudentScholarship::query()
            ->with([
                'student:id,nis_local,full_name,education_program_id',
                'student.educationProgram:id,name',
                'academicYear:id,name',
                'feeComponent:id,code,name',
                'proposer:id,name',
                'approver:id,name',
            ])
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->when(in_array($statusFilter, ['diajukan', 'disetujui', 'ditolak'], true), fn ($q) => $q->where('status', $statusFilter));

        $summary = [
            'approved_count' => StudentScholarship::query()->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))->where('status', 'disetujui')->count(),
            'pending_count' => StudentScholarship::query()->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))->where('status', 'diajukan')->count(),
            'total_subsidy_applied' => round((float) StudentInvoice::query()->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))->sum('discount_amount'), 2),
        ];

        $scholarships = $query
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (StudentScholarship $sc): array => [
                'id' => $sc->id,
                'scholarship_code' => $sc->scholarship_code,
                'student_id' => $sc->student_id,
                'nis_local' => $sc->student?->nis_local ?? '-',
                'student_name' => $sc->student?->full_name ?? '-',
                'program_name' => $sc->student?->educationProgram?->name ?? '-',
                'academic_year_name' => $sc->academicYear?->name ?? '-',
                'fee_component_name' => $sc->feeComponent?->name ?? 'Semua Komponen Biaya',
                'aid_category' => $sc->aid_category,
                'public_friendly_label' => $sc->public_friendly_label,
                'discount_type' => $sc->discount_type,
                'discount_value' => (float) $sc->discount_value,
                'status' => $sc->status,
                'submission_notes' => $sc->submission_notes,
                'proposer_name' => $sc->proposer?->name ?? '-',
                'approver_name' => $sc->approver?->name,
                'approved_at' => $sc->approved_at?->toIso8601String(),
                'approval_notes' => $sc->approval_notes,
            ]);

        return Inertia::render('admin/Finance/Scholarships', [
            'summary' => $summary,
            'scholarships' => $scholarships,
            'academicYears' => $academicYears,
            'feeComponents' => FeeComponent::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'activeStudents' => Student::query()
                ->where('status', 'aktif')
                ->with('educationProgram:id,name')
                ->orderBy('full_name')
                ->get(['id', 'nis_local', 'full_name', 'education_program_id'])
                ->map(static fn (Student $s): array => [
                    'id' => $s->id,
                    'label' => "{$s->nis_local} — {$s->full_name} (".($s->educationProgram?->name ?? '-').')',
                ])->all(),
            'canManage' => $request->user()->can('scholarships.manage'),
            'canApprove' => $request->user()->can('scholarships.approve'),
            'filters' => [
                'academic_year_id' => $activeYearId ?? '',
                'status' => $statusFilter,
            ],
        ]);
    }

    public function store(
        StoreStudentScholarshipRequest $request,
        SequenceGeneratorService $sequence,
    ): RedirectResponse {
        Gate::authorize('create', StudentScholarship::class);

        $validated = $request->validated();
        $yearPart = now()->format('Y');
        do {
            $code = $sequence->nextCode('SCH', $yearPart, 4);
        } while (StudentScholarship::query()->where('scholarship_code', $code)->exists());

        $discountValue = $validated['discount_type'] === 'pembebasan_penuh'
            ? 100.0
            : round((float) $validated['discount_value'], 2);

        StudentScholarship::query()->create([
            'scholarship_code' => $code,
            'student_id' => (int) $validated['student_id'],
            'academic_year_id' => (int) $validated['academic_year_id'],
            'fee_component_id' => ! empty($validated['fee_component_id']) ? (int) $validated['fee_component_id'] : null,
            'aid_category' => $validated['aid_category'],
            'public_friendly_label' => trim($validated['public_friendly_label']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $discountValue,
            'status' => 'diajukan',
            'submission_notes' => $validated['submission_notes'] ?? null,
            'proposed_by' => $request->user()->id,
        ]);

        return back()->with('success', "Pengajuan beasiswa {$code} berhasil disimpan dan menunggu persetujuan Ketua PKBM.");
    }

    public function decide(
        Request $request,
        StudentScholarship $scholarship,
        DecideStudentScholarshipAction $action,
    ): RedirectResponse {
        Gate::authorize('approve', StudentScholarship::class);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:disetujui,ditolak'],
            'approval_notes' => ['nullable', 'string', 'max:400'],
            'apply_to_open_invoices' => ['sometimes', 'boolean'],
        ]);

        $result = $action->decide(
            scholarship: $scholarship,
            decision: $validated['decision'],
            approvalNotes: $validated['approval_notes'] ?? null,
            approver: $request->user(),
            applyToOpenInvoices: (bool) ($validated['apply_to_open_invoices'] ?? true),
        );

        if ($validated['decision'] === 'disetujui') {
            $applied = $result['applied_invoices_count'];

            return back()->with('success', "Beasiswa {$scholarship->scholarship_code} resmi disetujui Ketua PKBM (otomatis diterapkan pada {$applied} tagihan terbuka).");
        }

        return back()->with('success', "Pengajuan beasiswa {$scholarship->scholarship_code} telah ditolak.");
    }

    public function applyToOpenInvoices(
        Request $request,
        StudentScholarship $scholarship,
        DecideStudentScholarshipAction $action,
    ): RedirectResponse {
        Gate::authorize('approve', StudentScholarship::class);

        $openInvoices = StudentInvoice::query()
            ->where('student_id', $scholarship->student_id)
            ->where('academic_year_id', $scholarship->academic_year_id)
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->when($scholarship->fee_component_id !== null, fn ($q) => $q->where('fee_component_id', $scholarship->fee_component_id))
            ->get();

        $applied = 0;
        foreach ($openInvoices as $invoice) {
            $before = (float) $invoice->discount_amount;
            $updated = $action->applyToInvoice($scholarship, $invoice, $request->user());
            if ((float) $updated->discount_amount > $before) {
                $applied++;
            }
        }

        return back()->with('success', "Beasiswa {$scholarship->scholarship_code} berhasil diterapkan pada {$applied} tagihan terbuka.");
    }
}
