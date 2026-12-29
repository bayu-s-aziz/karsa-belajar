<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Finance\IssueStudentInvoicesAction;
use App\Actions\Finance\RecordOrConfirmStudentPaymentAction;
use App\Actions\Finance\ReverseStudentPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IssueStudentInvoiceRequest;
use App\Http\Requests\Admin\RecordStudentPaymentRequest;
use App\Http\Requests\Admin\StoreFeeComponentRequest;
use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\FeeComponent;
use App\Models\FinanceAccount;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\StudyGroup;
use App\Services\PaymentReceiptPdfService;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BillingAndPaymentController extends Controller
{
    public function index(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        if (! $request->user()->can('finance.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data tagihan dan pembayaran.');
        }

        $requestedTab = (string) $request->string('tab', 'tagihan');
        $activeTab = in_array($requestedTab, ['tagihan', 'pembayaran', 'komponen'], true) ? $requestedTab : 'tagihan';

        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name', 'is_active']);
        $yearId = $request->integer('academic_year_id');
        $selectedYear = $yearId > 0
            ? $academicYears->firstWhere('id', $yearId)
            : ($academicYears->firstWhere('is_active', true) ?? $academicYears->first());
        $activeYearId = $selectedYear?->id;

        $statusFilter = trim((string) $request->string('status', ''));
        $search = trim((string) $request->string('cari', ''));

        $invoicesBase = StudentInvoice::query()
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->when(in_array($statusFilter, ['belum_bayar', 'sebagian', 'lunas', 'bebas_biaya'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$search}%")->orWhere('nis_local', 'like', "%{$search}%"));
            }));

        $summary = [
            'total_net_billed' => round((float) (clone $invoicesBase)->sum('net_amount'), 2),
            'total_paid' => round((float) (clone $invoicesBase)->sum('paid_amount'), 2),
            'total_discount' => round((float) (clone $invoicesBase)->sum('discount_amount'), 2),
            'pending_verification_count' => StudentPayment::query()->where('status', 'menunggu_verifikasi')->count(),
        ];
        $summary['total_outstanding'] = round(max(0.0, $summary['total_net_billed'] - $summary['total_paid']), 2);

        $invoices = $invoicesBase
            ->with([
                'student:id,nis_local,full_name,education_program_id,current_study_group_id',
                'student.educationProgram:id,name',
                'student.currentStudyGroup:id,name',
                'feeComponent:id,code,name',
            ])
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'tagihan_page')
            ->withQueryString()
            ->through(static fn (StudentInvoice $inv): array => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'student_id' => $inv->student_id,
                'nis_local' => $inv->student?->nis_local ?? '-',
                'student_name' => $inv->student?->full_name ?? '-',
                'program_name' => $inv->student?->educationProgram?->name ?? '-',
                'study_group_name' => $inv->student?->currentStudyGroup?->name ?? '-',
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
            ]);

        $payments = StudentPayment::query()
            ->with([
                'student:id,nis_local,full_name',
                'invoice:id,invoice_number,title',
                'cashAccount:id,code,name',
                'proofDocument',
                'verification:id,verification_code,status',
                'receiver:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'bayar_page')
            ->withQueryString()
            ->through(static fn (StudentPayment $pay): array => [
                'id' => $pay->id,
                'receipt_number' => $pay->receipt_number,
                'invoice_number' => $pay->invoice?->invoice_number ?? '-',
                'invoice_title' => $pay->invoice?->title ?? '-',
                'nis_local' => $pay->student?->nis_local ?? '-',
                'student_name' => $pay->student?->full_name ?? '-',
                'cash_account_label' => $pay->cashAccount ? "{$pay->cashAccount->code} — {$pay->cashAccount->name}" : null,
                'payment_date' => $pay->payment_date->toDateString(),
                'amount' => (float) $pay->amount,
                'payment_method' => $pay->payment_method,
                'reference_number' => $pay->reference_number,
                'status' => $pay->status,
                'notes' => $pay->notes,
                'reversal_reason' => $pay->reversal_reason,
                'receiver_name' => $pay->receiver?->name,
                'proof_document' => $pay->proofDocument ? [
                    'id' => $pay->proofDocument->id,
                    'uuid' => $pay->proofDocument->uuid,
                    'category' => $pay->proofDocument->category,
                    'original_name' => $pay->proofDocument->original_name,
                    'mime_type' => $pay->proofDocument->mime_type,
                    'size_bytes' => $pay->proofDocument->size_bytes,
                    'signed_url' => (string) $privateDocuments->temporarySignedUrl($pay->proofDocument),
                ] : null,
                'verification_code' => $pay->verification?->verification_code,
                'verification_url' => $pay->verification
                    ? route('public.verification.show', ['code' => $pay->verification->verification_code])
                    : null,
                'receipt_pdf_url' => $pay->status === 'sah'
                    ? route('admin.finance.payments.receipt-pdf', $pay)
                    : null,
            ]);

        $feeComponents = FeeComponent::query()
            ->with('educationProgram:id,name')
            ->orderBy('code')
            ->get()
            ->map(static fn (FeeComponent $fc): array => [
                'id' => $fc->id,
                'code' => $fc->code,
                'name' => $fc->name,
                'education_program_id' => $fc->education_program_id,
                'program_name' => $fc->educationProgram?->name ?? 'Semua Program',
                'category' => $fc->category,
                'billing_frequency' => $fc->billing_frequency,
                'default_amount' => (float) $fc->default_amount,
                'is_mandatory' => $fc->is_mandatory,
                'is_active' => $fc->is_active,
            ])->all();

        $operationalCashAccounts = FinanceAccount::query()
            ->where('is_cash_account', true)
            ->where('is_bop_cash', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'current_balance'])
            ->map(static fn (FinanceAccount $a): array => [
                'id' => $a->id,
                'code' => $a->code,
                'name' => $a->name,
                'current_balance' => (float) $a->current_balance,
            ])->all();

        return Inertia::render('admin/Finance/BillingAndPayments', [
            'activeTab' => $activeTab,
            'canManage' => $request->user()->can('finance.manage'),
            'summary' => $summary,
            'academicYears' => $academicYears,
            'programs' => EducationProgram::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'studyGroups' => StudyGroup::query()->where('is_active', true)->withCount('activeStudents')->orderBy('name')->get(['id', 'code', 'name']),
            'activeStudents' => Student::query()
                ->where('status', 'aktif')
                ->orderBy('full_name')
                ->get(['id', 'nis_local', 'full_name'])
                ->map(static fn (Student $s): array => [
                    'id' => $s->id,
                    'label' => "{$s->nis_local} — {$s->full_name}",
                ])->all(),
            'cashAccounts' => $operationalCashAccounts,
            'feeComponents' => $feeComponents,
            'invoices' => $invoices,
            'payments' => $payments,
            'filters' => [
                'academic_year_id' => $activeYearId ?? '',
                'status' => $statusFilter,
                'cari' => $search,
            ],
        ]);
    }

    public function storeFeeComponent(StoreFeeComponentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        FeeComponent::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'education_program_id' => $validated['education_program_id'] ?: null,
            'category' => $validated['category'],
            'billing_frequency' => $validated['billing_frequency'],
            'default_amount' => round((float) $validated['default_amount'], 2),
            'is_mandatory' => (bool) ($validated['is_mandatory'] ?? true),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Komponen biaya pendidikan berhasil ditambahkan.');
    }

    public function updateFeeComponent(StoreFeeComponentRequest $request, FeeComponent $feeComponent): RedirectResponse
    {
        $validated = $request->validated();

        $feeComponent->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'education_program_id' => $validated['education_program_id'] ?: null,
            'category' => $validated['category'],
            'billing_frequency' => $validated['billing_frequency'],
            'default_amount' => round((float) $validated['default_amount'], 2),
            'is_mandatory' => (bool) ($validated['is_mandatory'] ?? $feeComponent->is_mandatory),
            'is_active' => (bool) ($validated['is_active'] ?? $feeComponent->is_active),
        ]);

        return back()->with('success', "Komponen biaya {$feeComponent->code} berhasil diperbarui.");
    }

    public function issueInvoices(IssueStudentInvoiceRequest $request, IssueStudentInvoicesAction $action): RedirectResponse
    {
        $validated = $request->validated();
        $academicYear = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $feeComponent = ! empty($validated['fee_component_id'])
            ? FeeComponent::query()->find((int) $validated['fee_component_id'])
            : null;

        $studentIds = $validated['target_mode'] === 'satuan'
            ? [(int) $validated['student_id']]
            : Student::query()
                ->where('current_study_group_id', (int) $validated['study_group_id'])
                ->where('status', 'aktif')
                ->pluck('id')
                ->all();

        $issued = $action->execute(
            academicYear: $academicYear,
            studentIds: $studentIds,
            title: $validated['title'],
            periodLabel: $validated['period_label'] ?? null,
            dueDate: $validated['due_date'],
            grossAmount: (float) $validated['gross_amount'],
            actor: $request->user(),
            feeComponent: $feeComponent,
            notes: $validated['notes'] ?? null,
        );

        $count = count($issued);

        return back()->with('success', "{$count} tagihan pendidikan berhasil diterbitkan beserta potongan beasiswa aktif dan ayat jurnal ISAK 335.");
    }

    public function recordPayment(
        RecordStudentPaymentRequest $request,
        RecordOrConfirmStudentPaymentAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $invoice = StudentInvoice::query()->findOrFail((int) $validated['student_invoice_id']);
        $cashAccount = FinanceAccount::query()->findOrFail((int) $validated['cash_account_id']);

        $payment = $action->recordAndConfirm(
            invoice: $invoice,
            cashAccount: $cashAccount,
            amount: (float) $validated['amount'],
            paymentDate: $validated['payment_date'],
            paymentMethod: $validated['payment_method'],
            actor: $request->user(),
            referenceNumber: $validated['reference_number'] ?? null,
            notes: $validated['notes'] ?? null,
            proofFile: $request->file('proof_file'),
        );

        return back()->with('success', "Pembayaran sah tercatat dengan Kuitansi {$payment->receipt_number} dan QR verifikasi publik.");
    }

    public function confirmPayment(
        Request $request,
        StudentPayment $payment,
        RecordOrConfirmStudentPaymentAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('finance.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memverifikasi pembayaran.');
        }

        $validated = $request->validate([
            'cash_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'notes' => ['nullable', 'string', 'max:400'],
        ], [
            'cash_account_id.required' => 'Pilih akun Kas/Bank Operasional penerima dana.',
        ]);

        $cashAccount = FinanceAccount::query()->findOrFail((int) $validated['cash_account_id']);
        $confirmed = $action->confirmPending($payment, $cashAccount, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Bukti pembayaran diverifikasi sah. Kuitansi {$confirmed->receipt_number} resmi diterbitkan.");
    }

    public function rejectPayment(
        Request $request,
        StudentPayment $payment,
        RecordOrConfirmStudentPaymentAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('finance.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menolak bukti pembayaran.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'reason.required' => 'Alasan penolakan bukti pembayaran wajib diisi.',
        ]);

        $action->rejectPending($payment, $validated['reason'], $request->user());

        return back()->with('success', 'Pengajuan bukti pembayaran telah ditolak dengan catatan alasan untuk Warga Belajar.');
    }

    public function reversePayment(
        Request $request,
        StudentPayment $payment,
        ReverseStudentPaymentAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('finance.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan pembayaran.');
        }

        $validated = $request->validate([
            'reversal_reason' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'reversal_reason.required' => 'Alasan pembatalan (reversal) pembayaran wajib diisi.',
        ]);

        $reversed = $action->execute($payment, $validated['reversal_reason'], $request->user());

        return back()->with('success', "Pembayaran {$reversed->receipt_number} berhasil dibatalkan melalui jurnal pembalik dan QR kuitansi dicabut.");
    }

    public function receiptPdf(StudentPayment $payment, PaymentReceiptPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadReceipt', $payment);

        return $pdfService->render($payment);
    }
}
