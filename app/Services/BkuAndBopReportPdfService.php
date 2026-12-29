<?php

namespace App\Services;

use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use App\Models\BopGrantReceipt;
use App\Models\FinanceAccount;
use App\Models\InstitutionProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class BkuAndBopReportPdfService
{
    public function __construct(
        private readonly BkuLedgerQueryService $bkuQuery,
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    public function renderBku(string $fromDate, string $toDate, ?int $cashAccountId = null, bool $bopOnly = false): Response
    {
        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();
        $bku = $this->bkuQuery->buildBku($fromDate, $toDate, $cashAccountId, $bopOnly);
        $accountFilter = $cashAccountId ? FinanceAccount::query()->find($cashAccountId) : null;

        $pdf = Pdf::loadView('pdf.bku-report', [
            'profile' => $profile,
            'logoDataUri' => $this->readLogoDataUri($profile),
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'accountLabel' => $accountFilter
                ? "{$accountFilter->code} — {$accountFilter->name}"
                : ($bopOnly ? 'Khusus Rekening Dana BOP Kesetaraan' : 'Seluruh Kas & Bank PKBM'),
            'bku' => $bku,
            'printedAtLabel' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("bku-{$fromDate}-sd-{$toDate}.pdf");
    }

    public function renderBopSpj(int $fiscalYear): Response
    {
        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();

        $budgetItems = BopBudgetItem::query()
            ->where('fiscal_year', $fiscalYear)
            ->with('expenseAccount:id,code,name')
            ->orderBy('component_code')
            ->get();

        $grants = BopGrantReceipt::query()
            ->where('fiscal_year', $fiscalYear)
            ->orderBy('received_date')
            ->get();

        $expenditures = BopExpenditure::query()
            ->whereHas('budgetItem', fn ($q) => $q->where('fiscal_year', $fiscalYear))
            ->where('status', 'sah')
            ->with(['budgetItem:id,component_code,component_name,juknis_category'])
            ->orderBy('expenditure_date')
            ->orderBy('voucher_number')
            ->get();

        $totalAllocated = round((float) $budgetItems->sum('allocated_amount'), 2);
        $totalRealized = round((float) $budgetItems->sum('realized_amount'), 2);
        $totalGrants = round((float) $grants->sum('amount'), 2);

        $pdf = Pdf::loadView('pdf.bop-spj-report', [
            'profile' => $profile,
            'logoDataUri' => $this->readLogoDataUri($profile),
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'fiscalYear' => $fiscalYear,
            'budgetItems' => $budgetItems,
            'grants' => $grants,
            'expenditures' => $expenditures,
            'totalAllocated' => $totalAllocated,
            'totalRealized' => $totalRealized,
            'totalRemaining' => round(max(0.0, $totalAllocated - $totalRealized), 2),
            'totalGrants' => $totalGrants,
            'absorptionPercent' => $totalAllocated > 0.0 ? round(($totalRealized / $totalAllocated) * 100, 2) : 0.0,
            'printedAtLabel' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("rekap-spj-bop-{$fiscalYear}.pdf");
    }

    private function readLogoDataUri(?InstitutionProfile $profile): ?string
    {
        if (! $profile?->logo_public_path) {
            return null;
        }

        $logoPath = storage_path('app/public/'.$profile->logo_public_path);
        if (! is_file($logoPath)) {
            return null;
        }

        $mime = mime_content_type($logoPath) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
    }
}
