<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Finance\RecordBopExpenditureAction;
use App\Actions\Finance\RecordCashReceiptAction;
use App\Actions\Finance\ReverseBopExpenditureAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordBopExpenditureRequest;
use App\Http\Requests\Admin\StoreBopBudgetItemRequest;
use App\Models\AcademicYear;
use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use App\Models\BopGrantReceipt;
use App\Models\FinanceAccount;
use App\Services\BkuAndBopReportPdfService;
use App\Services\FinanceExcelExportService;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BopManagementController extends Controller
{
    public function index(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        if (! $request->user()->can('bop.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola atau melihat Dana BOP Kesetaraan.');
        }

        $requestedTab = (string) $request->string('tab', 'rkas');
        $activeTab = in_array($requestedTab, ['rkas', 'belanja', 'pencairan'], true) ? $requestedTab : 'rkas';

        $fiscalYear = $request->integer('tahun', (int) now()->year);
        $bopCashAccount = FinanceAccount::query()->where('is_bop_cash', true)->first();

        $budgetItems = BopBudgetItem::query()
            ->where('fiscal_year', $fiscalYear)
            ->with('expenseAccount:id,code,name')
            ->orderBy('component_code')
            ->get()
            ->map(static fn (BopBudgetItem $item): array => [
                'id' => $item->id,
                'academic_year_id' => $item->academic_year_id,
                'fiscal_year' => $item->fiscal_year,
                'component_code' => $item->component_code,
                'juknis_category' => $item->juknis_category,
                'component_name' => $item->component_name,
                'expense_account_id' => $item->expense_account_id,
                'expense_account_label' => ($item->expenseAccount?->code ?? '-').' — '.($item->expenseAccount?->name ?? '-'),
                'unit_label' => $item->unit_label,
                'allocated_amount' => (float) $item->allocated_amount,
                'realized_amount' => (float) $item->realized_amount,
                'remaining_budget' => $item->remainingBudget(),
                'absorption_percent' => (float) $item->allocated_amount > 0.0
                    ? min(100, round(((float) $item->realized_amount / (float) $item->allocated_amount) * 100, 1))
                    : 0.0,
                'notes' => $item->notes,
            ])->all();

        $totalAllocated = round(array_sum(array_column($budgetItems, 'allocated_amount')), 2);
        $totalRealized = round(array_sum(array_column($budgetItems, 'realized_amount')), 2);
        $totalRemaining = round(max(0.0, $totalAllocated - $totalRealized), 2);

        $expenditures = BopExpenditure::query()
            ->whereHas('budgetItem', fn ($q) => $q->where('fiscal_year', $fiscalYear))
            ->with([
                'budgetItem:id,component_code,component_name,juknis_category',
                'cashAccount:id,code,name',
                'proofDocument',
                'recorder:id,name',
            ])
            ->orderByDesc('expenditure_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (BopExpenditure $exp): array => [
                'id' => $exp->id,
                'voucher_number' => $exp->voucher_number,
                'expenditure_date' => $exp->expenditure_date->toDateString(),
                'component_code' => $exp->budgetItem?->component_code ?? '-',
                'component_name' => $exp->budgetItem?->component_name ?? '-',
                'juknis_category' => $exp->budgetItem?->juknis_category ?? '-',
                'recipient_name' => $exp->recipient_name,
                'description' => $exp->description,
                'amount' => (float) $exp->amount,
                'payment_method' => $exp->payment_method,
                'status' => $exp->status,
                'reversal_reason' => $exp->reversal_reason,
                'recorder_name' => $exp->recorder?->name ?? '-',
                'proof_document' => $exp->proofDocument ? [
                    'id' => $exp->proofDocument->id,
                    'uuid' => $exp->proofDocument->uuid,
                    'category' => $exp->proofDocument->category,
                    'original_name' => $exp->proofDocument->original_name,
                    'mime_type' => $exp->proofDocument->mime_type,
                    'size_bytes' => $exp->proofDocument->size_bytes,
                    'signed_url' => (string) $privateDocuments->temporarySignedUrl($exp->proofDocument),
                ] : null,
            ]);

        $grantReceipts = BopGrantReceipt::query()
            ->where('fiscal_year', $fiscalYear)
            ->with(['cashAccount:id,code,name', 'recorder:id,name'])
            ->orderByDesc('received_date')
            ->get()
            ->map(static fn (BopGrantReceipt $g): array => [
                'id' => $g->id,
                'receipt_code' => $g->receipt_code,
                'stage_label' => $g->stage_label,
                'received_date' => $g->received_date->toDateString(),
                'amount' => (float) $g->amount,
                'sp2d_or_reference_number' => $g->sp2d_or_reference_number,
                'cash_account_label' => ($g->cashAccount?->code ?? '-').' — '.($g->cashAccount?->name ?? '-'),
                'recorder_name' => $g->recorder?->name ?? '-',
                'notes' => $g->notes,
            ])->all();

        $bopExpenseAccounts = FinanceAccount::query()
            ->where('category', 'beban')
            ->where('code', 'like', '52%')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return Inertia::render('admin/Finance/BopManagement', [
            'activeTab' => $activeTab,
            'fiscalYear' => $fiscalYear,
            'canManage' => $request->user()->can('bop.manage'),
            'summary' => [
                'bop_cash_balance' => (float) ($bopCashAccount?->current_balance ?? 0.0),
                'bop_cash_account_id' => $bopCashAccount?->id,
                'total_grants' => round(array_sum(array_column($grantReceipts, 'amount')), 2),
                'total_allocated' => $totalAllocated,
                'total_realized' => $totalRealized,
                'total_remaining' => $totalRemaining,
                'absorption_percent' => $totalAllocated > 0.0 ? round(($totalRealized / $totalAllocated) * 100, 1) : 0.0,
            ],
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name', 'is_active']),
            'bopExpenseAccounts' => $bopExpenseAccounts,
            'budgetItems' => $budgetItems,
            'expenditures' => $expenditures,
            'grantReceipts' => $grantReceipts,
            'exports' => [
                'spj_pdf_url' => route('admin.finance.bop.spj-pdf', ['tahun' => $fiscalYear]),
                'spj_xlsx_url' => route('admin.finance.bop.spj-excel', ['tahun' => $fiscalYear]),
            ],
        ]);
    }

    public function storeBudgetItem(StoreBopBudgetItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        BopBudgetItem::query()->create([
            'academic_year_id' => (int) $validated['academic_year_id'],
            'fiscal_year' => (int) $validated['fiscal_year'],
            'component_code' => strtoupper(trim($validated['component_code'])),
            'juknis_category' => $validated['juknis_category'],
            'component_name' => trim($validated['component_name']),
            'expense_account_id' => (int) $validated['expense_account_id'],
            'unit_label' => $validated['unit_label'] ?: 'Paket Kegiatan',
            'allocated_amount' => round((float) $validated['allocated_amount'], 2),
            'realized_amount' => 0.00,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pos anggaran RKAS BOP Kesetaraan berhasil ditambahkan.');
    }

    public function updateBudgetItem(StoreBopBudgetItemRequest $request, BopBudgetItem $budgetItem): RedirectResponse
    {
        $validated = $request->validated();
        $newAllocated = round((float) $validated['allocated_amount'], 2);

        if ($newAllocated < (float) $budgetItem->realized_amount) {
            $realLabel = 'Rp '.number_format((float) $budgetItem->realized_amount, 0, ',', '.');
            throw ValidationException::withMessages([
                'allocated_amount' => "Pagu RKAS tidak boleh lebih rendah dari realisasi yang sudah dibelanjakan ({$realLabel}).",
            ]);
        }

        $budgetItem->update([
            'component_code' => strtoupper(trim($validated['component_code'])),
            'juknis_category' => $validated['juknis_category'],
            'component_name' => trim($validated['component_name']),
            'expense_account_id' => (int) $validated['expense_account_id'],
            'unit_label' => $validated['unit_label'] ?: $budgetItem->unit_label,
            'allocated_amount' => $newAllocated,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Pos RKAS BOP {$budgetItem->component_code} berhasil diperbarui.");
    }

    public function storeGrantReceipt(Request $request, RecordCashReceiptAction $action): RedirectResponse
    {
        if (! $request->user()->can('bop.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat pencairan dana BOP.');
        }

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'stage_label' => ['required', 'string', 'max:80'],
            'received_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'sp2d_or_reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $academicYear = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $bopCashAccount = FinanceAccount::query()->where('is_bop_cash', true)->firstOrFail();

        $grant = $action->recordBopGrant(
            academicYear: $academicYear,
            fiscalYear: (int) $validated['fiscal_year'],
            stageLabel: $validated['stage_label'],
            receivedDate: $validated['received_date'],
            amount: (float) $validated['amount'],
            cashAccount: $bopCashAccount,
            actor: $request->user(),
            sp2dNumber: $validated['sp2d_or_reference_number'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        return back()->with('success', "Pencairan Dana BOP {$grant->receipt_code} berhasil dicatat dan saldo Rekening BOP bertambah.");
    }

    public function storeExpenditure(
        RecordBopExpenditureRequest $request,
        RecordBopExpenditureAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $budgetItem = BopBudgetItem::query()->findOrFail((int) $validated['bop_budget_item_id']);
        $cashAccount = FinanceAccount::query()->findOrFail((int) $validated['cash_account_id']);

        $exp = $action->execute(
            budgetItem: $budgetItem,
            cashAccount: $cashAccount,
            expenditureDate: $validated['expenditure_date'],
            recipientName: $validated['recipient_name'],
            description: $validated['description'],
            amount: (float) $validated['amount'],
            paymentMethod: $validated['payment_method'],
            actor: $request->user(),
            proofFile: $request->file('proof_file'),
        );

        return back()->with('success', "Realisasi belanja BOP {$exp->voucher_number} tersimpan beserta bukti nota di penyimpanan privat.");
    }

    public function reverseExpenditure(
        Request $request,
        BopExpenditure $expenditure,
        ReverseBopExpenditureAction $action,
    ): RedirectResponse {
        if (! $request->user()->can('bop.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan realisasi BOP.');
        }

        $validated = $request->validate([
            'reversal_reason' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'reversal_reason.required' => 'Alasan koreksi/pembatalan belanja BOP wajib diisi.',
        ]);

        $reversed = $action->execute($expenditure, $validated['reversal_reason'], $request->user());

        return back()->with('success', "Belanja BOP {$reversed->voucher_number} berhasil dibatalkan melalui jurnal pembalik dan pagu RKAS dipulihkan.");
    }

    public function spjPdf(Request $request, BkuAndBopReportPdfService $pdfService): HttpResponse
    {
        if (! $request->user()->can('bop.view')) {
            abort(403);
        }

        $fiscalYear = $request->integer('tahun', (int) now()->year);

        return $pdfService->renderBopSpj($fiscalYear);
    }

    public function spjExcel(Request $request, FinanceExcelExportService $excelService): BinaryFileResponse
    {
        if (! $request->user()->can('bop.view')) {
            abort(403);
        }

        $fiscalYear = $request->integer('tahun', (int) now()->year);

        return $excelService->downloadBopSpjWorkbook($fiscalYear);
    }
}
