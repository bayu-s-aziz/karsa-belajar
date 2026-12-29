<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Letters\IssueOfficialLetterAction;
use App\Actions\Letters\ReviewLetterRequestAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOfficialLetterRequest;
use App\Models\AcademicYear;
use App\Models\LetterRequest;
use App\Models\OfficialLetter;
use App\Models\Student;
use App\Models\Tutor;
use App\Services\OfficialLetterPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OfficialLetterController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('letters.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat arsip persuratan resmi PKBM.');
        }

        $requestedTab = (string) $request->string('tab', 'arsip');
        $activeTab = in_array($requestedTab, ['arsip', 'pengajuan'], true) ? $requestedTab : 'arsip';

        $typeFilter = (string) $request->string('jenis', '');
        $statusFilter = (string) $request->string('status', '');
        $search = trim((string) $request->string('cari', ''));

        $letters = OfficialLetter::query()
            ->with(['verification:id,verification_code,status', 'issuer:id,name', 'academicYear:id,name'])
            ->when($typeFilter !== '', fn ($q) => $q->where('letter_type', $typeFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('letter_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (OfficialLetter $letter): array => [
                'id' => $letter->id,
                'letter_number' => $letter->letter_number,
                'letter_type' => $letter->letter_type,
                'recipient_name' => $letter->recipient_name,
                'recipient_subtitle' => $letter->recipient_subtitle,
                'subject' => $letter->subject,
                'purpose' => $letter->purpose,
                'destination_institution' => $letter->destination_institution,
                'issued_date' => $letter->issued_date->toDateString(),
                'status' => $letter->status,
                'revoked_reason' => $letter->revoked_reason,
                'issuer_name' => $letter->issuer?->name ?? 'Sistem',
                'academic_year_name' => $letter->academicYear?->name,
                'verification_code' => $letter->verification?->verification_code,
                'verification_url' => $letter->verification
                    ? route('public.verification.show', ['code' => $letter->verification->verification_code])
                    : null,
                'pdf_url' => route('admin.letters.pdf', $letter),
            ]);

        $requests = LetterRequest::query()
            ->with([
                'student:id,nis_local,full_name,status,education_program_id',
                'student.educationProgram:id,name',
                'requester:id,name',
                'reviewer:id,name',
                'officialLetter:id,letter_number,status,document_verification_id',
                'officialLetter.verification:id,verification_code',
            ])
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15, ['*'], 'req_page')
            ->withQueryString()
            ->through(static fn (LetterRequest $req): array => [
                'id' => $req->id,
                'request_code' => $req->request_code,
                'letter_type' => $req->letter_type,
                'purpose' => $req->purpose,
                'destination_institution' => $req->destination_institution,
                'notes' => $req->notes,
                'status' => $req->status,
                'review_notes' => $req->review_notes,
                'reviewed_at' => $req->reviewed_at?->toIso8601String(),
                'created_at' => $req->created_at?->toIso8601String(),
                'student_name' => $req->student?->full_name ?? '-',
                'student_nis' => $req->student?->nis_local ?? '-',
                'student_status' => $req->student?->status ?? 'aktif',
                'program_name' => $req->student?->educationProgram?->name ?? '-',
                'requester_name' => $req->requester?->name ?? '-',
                'reviewer_name' => $req->reviewer?->name,
                'official_letter_number' => $req->officialLetter?->letter_number,
                'official_letter_pdf_url' => $req->officialLetter
                    ? route('admin.letters.pdf', $req->officialLetter)
                    : null,
                'verification_code' => $req->officialLetter?->verification?->verification_code,
            ]);

        $summary = [
            'total_issued' => OfficialLetter::query()->where('status', 'terbit')->count(),
            'total_revoked' => OfficialLetter::query()->where('status', 'dicabut')->count(),
            'pending_requests' => LetterRequest::query()->where('status', 'diajukan')->count(),
            'issued_this_month' => OfficialLetter::query()
                ->where('status', 'terbit')
                ->whereYear('issued_date', now()->year)
                ->whereMonth('issued_date', now()->month)
                ->count(),
        ];

        $canManage = $request->user()->can('letters.manage');

        return Inertia::render('admin/Letters/Index', [
            'activeTab' => $activeTab,
            'canManage' => $canManage,
            'filters' => [
                'jenis' => $typeFilter,
                'status' => $statusFilter,
                'cari' => $search,
            ],
            'summary' => $summary,
            'letters' => $letters,
            'letterRequests' => $requests,
            'academicYears' => AcademicYear::query()
                ->orderByDesc('is_active')
                ->orderByDesc('starts_on')
                ->get(['id', 'name', 'is_active'])
                ->all(),
            'students' => $canManage
                ? Student::query()
                    ->with('educationProgram:id,name')
                    ->orderBy('full_name')
                    ->get(['id', 'nis_local', 'full_name', 'status', 'education_program_id'])
                    ->map(static fn (Student $s): array => [
                        'id' => $s->id,
                        'nis_local' => $s->nis_local,
                        'full_name' => $s->full_name,
                        'status' => $s->status,
                        'program_name' => $s->educationProgram?->name ?? '-',
                    ])->all()
                : [],
            'tutors' => $canManage
                ? Tutor::query()
                    ->where('is_active', true)
                    ->orderBy('full_name')
                    ->get(['id', 'employee_number', 'full_name', 'front_title', 'back_title', 'specialization'])
                    ->map(static fn (Tutor $t): array => [
                        'id' => $t->id,
                        'employee_number' => $t->employee_number,
                        'display_name' => $t->displayName(),
                        'specialization' => $t->specialization,
                    ])->all()
                : [],
        ]);
    }

    public function store(
        StoreOfficialLetterRequest $request,
        IssueOfficialLetterAction $action,
    ): RedirectResponse {
        $letter = $action->execute($request->validated(), $request->user());

        return back()->with(
            'success',
            "Surat resmi {$letter->letter_number} berhasil diterbitkan dengan kode verifikasi QR {$letter->verification?->verification_code}.",
        );
    }

    public function reviewRequest(
        Request $request,
        LetterRequest $letterRequest,
        ReviewLetterRequestAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('letters.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memproses pengajuan surat Warga Belajar.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'decision.required' => 'Keputusan verifikasi surat wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
        ]);

        $updated = $action->execute(
            letterRequest: $letterRequest,
            decision: $validated['decision'],
            reviewNotes: $validated['review_notes'] ?? null,
            reviewer: $request->user(),
        );

        if ($updated->status === 'disetujui') {
            return back()->with(
                'success',
                "Pengajuan {$updated->request_code} disetujui dan surat resmi {$updated->officialLetter?->letter_number} otomatis diterbitkan.",
            );
        }

        return back()->with('success', "Pengajuan surat {$updated->request_code} telah ditolak beserta catatan untuk Warga Belajar.");
    }

    public function revoke(
        Request $request,
        OfficialLetter $letter,
        IssueOfficialLetterAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('letters.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencabut surat resmi.');
        }

        $validated = $request->validate([
            'revoked_reason' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'revoked_reason.required' => 'Alasan pencabutan surat resmi wajib diisi.',
            'revoked_reason.min' => 'Tuliskan alasan pencabutan minimal 5 karakter.',
        ]);

        $action->revoke($letter, $validated['revoked_reason']);

        return back()->with(
            'success',
            "Surat resmi {$letter->letter_number} berhasil dicabut. Pemindaian QR publik kini menampilkan status Dicabut.",
        );
    }

    public function pdf(OfficialLetter $letter, OfficialLetterPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $letter);

        return $pdfService->render($letter);
    }
}
