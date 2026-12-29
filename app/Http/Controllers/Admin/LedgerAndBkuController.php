<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Finance\RecordCashReceiptAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FinanceAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Services\BkuAndBopReportPdfService;
use App\Services\BkuLedgerQueryService;
use App\Services\FinanceExcelExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LedgerAndBkuController extends Controller
{
    public function index(Request $request, BkuLedgerQueryService $bkuQuery): Response
    {
        if (! $request->user()->can('finance.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat Buku Kas Umum dan Jurnal ISAK 335.');
        }

        $requestedTab = (string) $request->string('tab', 'bku');
        $activeTab = in_array($requestedTab, ['bku', 'jurnal'], true) ? $requestedTab : 'bku';

        $fromDate = (string) $request->string('dari', now()->startOfYear()->toDateString());
        $toDate = (string) $request->string('sampai', now()->toDateString());
        $cashAccountId = $request->integer('akun_kas');

        $bku = $bkuQuery->buildBku($fromDate, $toDate, $cashAccountId ?: null);

        $accounts = FinanceAccount::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(static fn (FinanceAccount $a): array => [
                'id' => $a->id,
                'code' => $a->code,
                'name' => $a->name,
                'category' => $a->category,
                'normal_balance' => $a->normal_balance,
                'fund_restriction' => $a->fund_restriction,
                'is_cash_account' => $a->is_cash_account,
                'is_bop_cash' => $a->is_bop_cash,
                'current_balance' => (float) $a->current_balance,
            ])->all();

        $journalEntries = JournalEntry::query()
            ->whereBetween('entry_date', [$fromDate, $toDate])
            ->with(['lines.account:id,code,name', 'creator:id,name'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (JournalEntry $entry): array => [
                'id' => $entry->id,
                'entry_number' => $entry->entry_number,
                'entry_date' => $entry->entry_date->toDateString(),
                'reference_type' => $entry->reference_type,
                'description' => $entry->description,
                'total_debit' => (float) $entry->total_debit,
                'total_credit' => (float) $entry->total_credit,
                'status' => $entry->status,
                'reversal_reason' => $entry->reversal_reason,
                'creator_name' => $entry->creator?->name ?? 'Sistem',
                'lines' => $entry->lines->map(static fn (JournalLine $l): array => [
                    'id' => $l->id,
                    'account_code' => $l->account?->code ?? '-',
                    'account_name' => $l->account?->name ?? '-',
                    'debit' => (float) $l->debit,
                    'credit' => (float) $l->credit,
                    'memo' => $l->memo,
                ])->all(),
            ]);

        return Inertia::render('admin/Finance/LedgerAndBku', [
            'activeTab' => $activeTab,
            'canManage' => $request->user()->can('finance.manage'),
            'filters' => [
                'dari' => $fromDate,
                'sampai' => $toDate,
                'akun_kas' => $cashAccountId ?: '',
            ],
            'bku' => $bku,
            'accounts' => $accounts,
            'cashAccounts' => array_values(array_filter($accounts, static fn (array $a): bool => $a['is_cash_account'])),
            'operationalCashAccounts' => array_values(array_filter($accounts, static fn (array $a): bool => $a['is_cash_account'] && ! $a['is_bop_cash'])),
            'journalEntries' => $journalEntries,
            'exports' => [
                'bku_pdf_url' => route('admin.finance.ledger.bku-pdf', [
                    'dari' => $fromDate,
                    'sampai' => $toDate,
                    'akun_kas' => $cashAccountId ?: null,
                ]),
                'bku_xlsx_url' => route('admin.finance.ledger.bku-excel', [
                    'dari' => $fromDate,
                    'sampai' => $toDate,
                    'akun_kas' => $cashAccountId ?: null,
                ]),
            ],
        ]);
    }

    public function storeGeneralReceipt(Request $request, RecordCashReceiptAction $action): RedirectResponse
    {
        if (! $request->user()->can('finance.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat penerimaan kas.');
        }

        $validated = $request->validate([
            'cash_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'entry_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'description' => ['required', 'string', 'min:5', 'max:400'],
        ]);

        $cashAccount = FinanceAccount::query()->findOrFail((int) $validated['cash_account_id']);
        $donationAccount = FinanceAccount::query()->where('code', '4301')->firstOrFail();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();

        $entry = $action->recordGeneralReceipt(
            cashAccount: $cashAccount,
            creditAccount: $donationAccount,
            entryDate: $validated['entry_date'],
            amount: (float) $validated['amount'],
            description: $validated['description'],
            actor: $request->user(),
            academicYearId: $activeYear?->id,
        );

        return back()->with('success', "Penerimaan kas operasional tercatat pada Jurnal {$entry->entry_number}.");
    }

    public function bkuPdf(Request $request, BkuAndBopReportPdfService $pdfService): HttpResponse
    {
        if (! $request->user()->can('finance.view')) {
            abort(403);
        }

        $fromDate = (string) $request->string('dari', now()->startOfYear()->toDateString());
        $toDate = (string) $request->string('sampai', now()->toDateString());
        $cashAccountId = $request->integer('akun_kas') ?: null;

        return $pdfService->renderBku($fromDate, $toDate, $cashAccountId);
    }

    public function bkuExcel(Request $request, FinanceExcelExportService $excelService): BinaryFileResponse
    {
        if (! $request->user()->can('finance.view')) {
            abort(403);
        }

        $fromDate = (string) $request->string('dari', now()->startOfYear()->toDateString());
        $toDate = (string) $request->string('sampai', now()->toDateString());
        $cashAccountId = $request->integer('akun_kas') ?: null;

        return $excelService->downloadBkuWorkbook($fromDate, $toDate, $cashAccountId);
    }
}
