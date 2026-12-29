<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BopBudgetItem;
use App\Models\EducationProgram;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Tutor;
use App\Services\InstitutionalExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportCenterController extends Controller
{
    public function index(Request $request, InstitutionalExportService $exportService): Response
    {
        if (! $request->user()->can('exports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka Pusat Ekspor dan Pelaporan Lembaga.');
        }

        $academicYears = AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get(['id', 'name', 'is_active']);

        $requestedYearId = $request->integer('tahun_ajaran');
        $selectedYear = $requestedYearId > 0
            ? ($academicYears->firstWhere('id', $requestedYearId) ?? $academicYears->first())
            : ($academicYears->firstWhere('is_active', true) ?? $academicYears->first());
        $selectedYearId = (int) ($selectedYear?->id ?? 0);

        $availableFiscalYears = BopBudgetItem::query()
            ->select('fiscal_year')
            ->distinct()
            ->orderByDesc('fiscal_year')
            ->pluck('fiscal_year')
            ->map(static fn ($y): int => (int) $y)
            ->values()
            ->all();

        $defaultFiscalYear = $availableFiscalYears[0] ?? (int) now()->year;
        $fiscalYear = $request->integer('tahun_anggaran') ?: $defaultFiscalYear;
        if (! in_array($fiscalYear, $availableFiscalYears, true)) {
            $availableFiscalYears[] = $fiscalYear;
            rsort($availableFiscalYears);
        }

        $canExportDapodik = $request->user()->can('exports.dapodik');

        $syncCounts = Student::query()
            ->selectRaw('dapodik_sync_status, COUNT(*) as total')
            ->groupBy('dapodik_sync_status')
            ->pluck('total', 'dapodik_sync_status')
            ->all();

        $totalStudents = (int) array_sum($syncCounts);
        $syncedCount = (int) ($syncCounts['sinkron'] ?? 0);
        $needsUpdateCount = (int) ($syncCounts['perlu_pemutakhiran'] ?? 0);
        $notSyncedCount = (int) ($syncCounts['belum_sinkron'] ?? 0);

        $upkRows = $selectedYearId > 0 ? $exportService->buildUpkParticipantsData($selectedYearId) : [];
        $banPdmRaw = $exportService->buildBanPdmSummary($fiscalYear);

        return Inertia::render('admin/Exports/Index', [
            'canExportDapodik' => $canExportDapodik,
            'academicYears' => $academicYears->all(),
            'selectedAcademicYearId' => $selectedYearId,
            'fiscalYear' => $fiscalYear,
            'availableFiscalYears' => $availableFiscalYears,
            'dapodikStats' => [
                'total_students' => $totalStudents,
                'active_students' => Student::query()->where('status', 'aktif')->count(),
                'synced_students' => $syncedCount,
                'needs_update_students' => $needsUpdateCount,
                'not_synced_students' => $notSyncedCount,
                'readiness_pct' => $totalStudents > 0 ? round(($syncedCount / $totalStudents) * 100, 1) : 0.0,
                'active_tutors' => Tutor::query()->where('is_active', true)->count(),
                'active_study_groups' => StudyGroup::query()->where('is_active', true)->count(),
            ],
            'upkStats' => [
                'participants_count' => count($upkRows),
                'academic_year_name' => $selectedYear?->name ?? '-',
                'preview_rows' => array_slice($upkRows, 0, 8),
            ],
            'banPdmSummary' => [
                'fiscal_year' => $fiscalYear,
                'npsn' => $banPdmRaw['profile']?->npsn ?? '-',
                'accreditation_grade' => $banPdmRaw['profile']?->accreditation_grade ?? '-',
                'total_active_wb' => $banPdmRaw['total_active_wb'],
                'total_alumni' => $banPdmRaw['total_alumni'],
                'total_tutors' => $banPdmRaw['total_tutors'],
                'certified_tutors' => $banPdmRaw['certified_tutors'],
                's1_plus_tutors' => $banPdmRaw['s1_plus_tutors'],
                'active_assignments' => $banPdmRaw['active_assignments'],
                'journals_total' => $banPdmRaw['journals_total'],
                'attendance_rate' => $banPdmRaw['attendance_rate'],
                'published_reports' => $banPdmRaw['published_reports'],
                'graduation_count' => $banPdmRaw['graduation_count'],
                'facilities_total' => $banPdmRaw['facilities_total'],
                'facilities_good' => $banPdmRaw['facilities_good'],
                'tbm_titles' => $banPdmRaw['tbm_titles'],
                'tbm_stock' => $banPdmRaw['tbm_stock'],
                'bop_allocated' => $banPdmRaw['bop_allocated'],
                'bop_realized' => $banPdmRaw['bop_realized'],
                'bop_absorption_pct' => $banPdmRaw['bop_absorption_pct'],
                'tracer_total' => $banPdmRaw['tracer_total'],
                'programs' => $banPdmRaw['programs']->map(static fn (EducationProgram $p): array => [
                    'code' => $p->code,
                    'name' => $p->name,
                    'active_groups_count' => (int) $p->active_groups_count,
                    'active_students_count' => (int) $p->active_students_count,
                    'alumni_count' => (int) $p->alumni_count,
                ])->all(),
            ],
            'downloadUrls' => [
                'dapodik_excel' => $canExportDapodik ? route('admin.exports.dapodik-excel') : null,
                'dapodik_csv' => $canExportDapodik ? route('admin.exports.dapodik-csv') : null,
                'upk_excel' => route('admin.exports.upk-excel', ['tahun_ajaran' => $selectedYearId]),
                'upk_pdf' => route('admin.exports.upk-pdf', ['tahun_ajaran' => $selectedYearId]),
                'accreditation_excel' => route('admin.exports.accreditation-excel', ['tahun_anggaran' => $fiscalYear]),
                'accreditation_pdf' => route('admin.exports.accreditation-pdf', ['tahun_anggaran' => $fiscalYear]),
            ],
        ]);
    }

    public function dapodikExcel(Request $request, InstitutionalExportService $exportService): BinaryFileResponse
    {
        if (! $request->user()->can('exports.dapodik')) {
            abort(403, 'Ekspor format bantu Dapodik PKBM (berisi NIK & NUPTK lengkap) hanya diizinkan bagi Ketua PKBM dan Operator Dapodik.');
        }

        return $exportService->exportDapodikWorkbook();
    }

    public function dapodikCsv(Request $request, InstitutionalExportService $exportService): BinaryFileResponse
    {
        if (! $request->user()->can('exports.dapodik')) {
            abort(403, 'Ekspor CSV Peserta Didik Dapodik hanya diizinkan bagi Ketua PKBM dan Operator Dapodik.');
        }

        return $exportService->exportDapodikStudentsCsv();
    }

    public function upkExcel(Request $request, InstitutionalExportService $exportService): BinaryFileResponse
    {
        if (! $request->user()->can('exports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh daftar nominasi peserta UPK.');
        }

        $yearId = $this->resolveAcademicYearId($request);

        return $exportService->exportUpkParticipantsWorkbook($yearId);
    }

    public function upkPdf(Request $request, InstitutionalExportService $exportService): HttpResponse
    {
        if (! $request->user()->can('exports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak daftar peserta UPK.');
        }

        $yearId = $this->resolveAcademicYearId($request);

        return $exportService->exportUpkParticipantsPdf($yearId);
    }

    public function accreditationExcel(Request $request, InstitutionalExportService $exportService): BinaryFileResponse
    {
        if (! $request->user()->can('exports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh rekap Akreditasi BAN-PDM.');
        }

        $fiscalYear = $request->integer('tahun_anggaran') ?: (int) now()->year;

        return $exportService->exportBanPdmAccreditationWorkbook($fiscalYear);
    }

    public function accreditationPdf(Request $request, InstitutionalExportService $exportService): HttpResponse
    {
        if (! $request->user()->can('exports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak rekap Akreditasi BAN-PDM.');
        }

        $fiscalYear = $request->integer('tahun_anggaran') ?: (int) now()->year;

        return $exportService->exportBanPdmAccreditationPdf($fiscalYear);
    }

    private function resolveAcademicYearId(Request $request): int
    {
        $requested = $request->integer('tahun_ajaran');
        if ($requested > 0) {
            return $requested;
        }

        return (int) (AcademicYear::query()->where('is_active', true)->value('id')
            ?? AcademicYear::query()->latest('id')->value('id')
            ?? 0);
    }
}
