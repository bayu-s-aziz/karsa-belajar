<?php

namespace App\Http\Controllers\Belajar;

use App\Actions\Finance\RecordOrConfirmStudentPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Belajar\SubmitPaymentProofRequest;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\StudentScholarship;
use App\Services\PaymentReceiptPdfService;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FinancePortalController extends Controller
{
    public function index(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        $linkedStudents = $this->resolveLinkedStudents($request);
        $requestedWbId = $request->integer('wb');
        $selectedStudent = $requestedWbId > 0
            ? ($linkedStudents->firstWhere('id', $requestedWbId) ?? $linkedStudents->first())
            : $linkedStudents->first();

        $activeScholarships = [];
        $invoices = [];
        $payments = [];
        $summary = [
            'total_net' => 0.0,
            'total_paid' => 0.0,
            'total_outstanding' => 0.0,
            'total_subsidy' => 0.0,
        ];

        if ($selectedStudent) {
            // HANYA tampilkan label ramah privasi (public_friendly_label), JANGAN pernah kirim aid_category internal!
            $activeScholarships = StudentScholarship::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', 'disetujui')
                ->with(['academicYear:id,name', 'feeComponent:id,name'])
                ->orderByDesc('approved_at')
                ->get()
                ->map(static fn (StudentScholarship $sc): array => [
                    'id' => $sc->id,
                    'public_friendly_label' => $sc->public_friendly_label,
                    'discount_type' => $sc->discount_type,
                    'discount_value' => (float) $sc->discount_value,
                    'academic_year_name' => $sc->academicYear?->name ?? '-',
                    'scope_label' => $sc->feeComponent?->name ?? 'Seluruh Komponen Biaya Pendidikan',
                ])->all();

            $invoiceModels = StudentInvoice::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', '!=', 'dibatalkan')
                ->orderByDesc('due_date')
                ->orderByDesc('id')
                ->get();

            $summary = [
                'total_net' => round((float) $invoiceModels->sum('net_amount'), 2),
                'total_paid' => round((float) $invoiceModels->sum('paid_amount'), 2),
                'total_subsidy' => round((float) $invoiceModels->sum('discount_amount'), 2),
                'total_outstanding' => round((float) $invoiceModels->sum(static fn (StudentInvoice $i): float => $i->remainingAmount()), 2),
            ];

            $invoices = $invoiceModels->map(static fn (StudentInvoice $inv): array => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'title' => $inv->title,
                'period_label' => $inv->period_label,
                'due_date' => $inv->due_date->toDateString(),
                'gross_amount' => (float) $inv->gross_amount,
                'discount_amount' => (float) $inv->discount_amount,
                'scholarship_public_label' => $inv->scholarship_public_label,
                'net_amount' => (float) $inv->net_amount,
                'paid_amount' => (float) $inv->paid_amount,
                'remaining_amount' => $inv->remainingAmount(),
                'status' => $inv->status,
            ])->all();

            $payments = StudentPayment::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['invoice:id,invoice_number,title', 'proofDocument', 'verification:id,verification_code,status'])
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->get()
                ->map(static fn (StudentPayment $pay): array => [
                    'id' => $pay->id,
                    'receipt_number' => $pay->receipt_number,
                    'invoice_number' => $pay->invoice?->invoice_number ?? '-',
                    'invoice_title' => $pay->invoice?->title ?? '-',
                    'payment_date' => $pay->payment_date->toDateString(),
                    'amount' => (float) $pay->amount,
                    'payment_method' => $pay->payment_method,
                    'reference_number' => $pay->reference_number,
                    'status' => $pay->status,
                    'reversal_reason' => $pay->reversal_reason,
                    'proof_document' => $pay->proofDocument ? [
                        'id' => $pay->proofDocument->id,
                        'uuid' => $pay->proofDocument->uuid,
                        'category' => $pay->proofDocument->category,
                        'original_name' => $pay->proofDocument->original_name,
                        'mime_type' => $pay->proofDocument->mime_type,
                        'size_bytes' => $pay->proofDocument->size_bytes,
                        'signed_url' => (string) $privateDocuments->temporarySignedUrl($pay->proofDocument),
                    ] : null,
                    'verification_code' => $pay->status === 'sah' ? $pay->verification?->verification_code : null,
                    'verification_url' => ($pay->status === 'sah' && $pay->verification)
                        ? route('public.verification.show', ['code' => $pay->verification->verification_code])
                        : null,
                    'receipt_pdf_url' => $pay->status === 'sah'
                        ? route('belajar.finance.receipt-pdf', $pay)
                        : null,
                ])->all();
        }

        return Inertia::render('belajar/FinanceAndReceipts', [
            'linkedStudents' => $linkedStudents->map(static fn (Student $s): array => [
                'id' => $s->id,
                'nis_local' => $s->nis_local,
                'full_name' => $s->full_name,
                'program_name' => $s->educationProgram?->name ?? '-',
                'study_group_name' => $s->currentStudyGroup?->name,
            ])->all(),
            'selectedStudentId' => $selectedStudent?->id,
            'summary' => $summary,
            'activeScholarships' => $activeScholarships,
            'invoices' => $invoices,
            'payments' => $payments,
        ]);
    }

    public function submitProof(
        SubmitPaymentProofRequest $request,
        RecordOrConfirmStudentPaymentAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $invoice = StudentInvoice::query()->findOrFail((int) $validated['student_invoice_id']);

        $linkedStudentIds = $this->resolveLinkedStudents($request)->pluck('id')->all();
        if (! in_array($invoice->student_id, $linkedStudentIds, true)) {
            abort(403, 'Anda tidak berhak mengirimkan bukti pembayaran untuk tagihan Warga Belajar lain.');
        }

        $action->submitProofFromPortal(
            invoice: $invoice,
            amount: (float) $validated['amount'],
            paymentDate: $validated['payment_date'],
            paymentMethod: $validated['payment_method'],
            referenceNumber: $validated['reference_number'] ?? null,
            proofFile: $request->file('proof_file'),
            actor: $request->user(),
            notes: $validated['notes'] ?? null,
        );

        return back()->with('success', 'Bukti pembayaran berhasil dikirim ke Bendahara PKBM untuk diverifikasi. Kuitansi resmi akan terbit setelah diverifikasi.');
    }

    public function receiptPdf(StudentPayment $payment, PaymentReceiptPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadReceipt', $payment);

        return $pdfService->render($payment);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveLinkedStudents(Request $request): Collection
    {
        $user = $request->user();
        if ($user->student) {
            return collect([$user->student->load(['educationProgram:id,name', 'currentStudyGroup:id,name'])]);
        }

        return $user->guardianLinks()
            ->with(['student.educationProgram:id,name', 'student.currentStudyGroup:id,name'])
            ->get()
            ->pluck('student')
            ->filter()
            ->values();
    }
}
