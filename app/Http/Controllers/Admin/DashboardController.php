<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniTracer;
use App\Models\BopBudgetItem;
use App\Models\CmsAlbum;
use App\Models\CmsDownload;
use App\Models\CmsEvent;
use App\Models\CmsPost;
use App\Models\EducationProgram;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\FinanceAccount;
use App\Models\InstitutionProfile;
use App\Models\LetterRequest;
use App\Models\PpdbApplication;
use App\Models\PublicInquiry;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\StudentScholarship;
use App\Models\StudyGroup;
use App\Models\TbmCollection;
use App\Models\TeachingJournal;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $profile = InstitutionProfile::query()->first();

        $programDistribution = EducationProgram::query()
            ->where('is_active', true)
            ->withCount([
                'students as active_count' => fn ($query) => $query->where('status', 'aktif'),
                'students as alumni_count' => fn ($query) => $query->where('status', 'lulus'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'name' => $program->name,
                'code' => $program->code,
                'aktif' => (int) $program->active_count,
                'lulusan' => (int) $program->alumni_count,
            ]);

        $activeStudentsCount = Student::query()->where('status', 'aktif')->count();
        $alumniTotalCount = Student::query()->where('status', 'lulus')->count();

        $metrics = [
            'active_students' => $activeStudentsCount,
            'alumni_total' => $alumniTotalCount,
            'active_tutors' => Tutor::query()->where('is_active', true)->count(),
            'public_tutors' => Tutor::query()->where('is_active', true)->where('show_on_public_web', true)->count(),
            'published_posts' => CmsPost::query()->published()->count(),
            'draft_posts' => CmsPost::query()->where('status', 'draft')->count(),
            'upcoming_events' => CmsEvent::query()->where('status', 'terbit')->where('ends_at', '>=', now())->count(),
            'published_albums' => CmsAlbum::query()->where('is_published', true)->count(),
            'total_downloads' => (int) CmsDownload::query()->sum('download_count'),
            'facilities_count' => Facility::query()->count(),
            'tbm_titles' => TbmCollection::query()->count(),
            'pending_bookings' => FacilityBooking::query()->where('status', 'diajukan')->count(),
            'unread_inquiries' => PublicInquiry::query()->where('status', 'baru')->count(),
            'pending_ppdb' => PpdbApplication::query()->whereIn('status', ['menunggu_verifikasi', 'perlu_revisi'])->count(),
            'active_study_groups' => StudyGroup::query()->where('is_active', true)->count(),
        ];

        // 1. Tren Kehadiran per Modus Belajar (Tatap Muka / Tutorial / Mandiri)
        $modeLabels = [
            'tatap_muka' => 'Tatap Muka',
            'tutorial' => 'Tutorial',
            'mandiri' => 'Mandiri / Daring',
        ];
        $journalAgg = TeachingJournal::query()
            ->selectRaw('learning_mode, COUNT(*) as sessions, SUM(present_count) as present_sum, SUM(excused_count + sick_count + absent_count) as non_present_sum')
            ->groupBy('learning_mode')
            ->get()
            ->keyBy('learning_mode');

        $attendanceByMode = [];
        foreach ($modeLabels as $modeKey => $modeLabel) {
            $row = $journalAgg->get($modeKey);
            $present = (int) ($row?->present_sum ?? 0);
            $nonPresent = (int) ($row?->non_present_sum ?? 0);
            $totalAtt = $present + $nonPresent;
            $attendanceByMode[] = [
                'mode' => $modeKey,
                'label' => $modeLabel,
                'sessions' => (int) ($row?->sessions ?? 0),
                'present' => $present,
                'non_present' => $nonPresent,
                'rate' => $totalAtt > 0 ? round(($present / $totalAtt) * 100, 1) : 0.0,
            ];
        }

        // 2. Kesiapan Sinkronisasi Dapodik PKBM (WB Aktif)
        $syncCounts = Student::query()
            ->where('status', 'aktif')
            ->selectRaw('dapodik_sync_status, COUNT(*) as total')
            ->groupBy('dapodik_sync_status')
            ->pluck('total', 'dapodik_sync_status')
            ->all();

        $syncedActive = (int) ($syncCounts['sinkron'] ?? 0);
        $dapodikReadiness = [
            'total' => $activeStudentsCount,
            'synced' => $syncedActive,
            'needs_update' => (int) ($syncCounts['perlu_pemutakhiran'] ?? 0),
            'not_synced' => (int) ($syncCounts['belum_sinkron'] ?? 0),
            'readiness_pct' => $activeStudentsCount > 0 ? round(($syncedActive / $activeStudentsCount) * 100, 1) : 0.0,
        ];

        // 3. Progres e-Rapor Semester Aktif
        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();
        $eraporPublished = $activeSemester
            ? SemesterReport::query()->where('semester_id', $activeSemester->id)->where('status', 'terbit')->count()
            : 0;
        $eraporDraft = $activeSemester
            ? SemesterReport::query()->where('semester_id', $activeSemester->id)->where('status', 'draft')->count()
            : 0;
        $eraporCompiled = $eraporPublished + $eraporDraft;
        $eraporProgress = [
            'semester_label' => $activeSemester
                ? (($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name)
                : 'Belum ada semester aktif',
            'total_active_wb' => $activeStudentsCount,
            'compiled_count' => $eraporCompiled,
            'published_count' => $eraporPublished,
            'draft_count' => $eraporDraft,
            'completion_pct' => $activeStudentsCount > 0 ? round(($eraporPublished / $activeStudentsCount) * 100, 1) : 0.0,
        ];

        // 4. Serapan BOP Kesetaraan vs Pagu RKAS (Hanya bagi peran berizin BOP/Keuangan)
        $bopComparison = null;
        if ($user->can('bop.view') || $user->can('finance.view')) {
            $bopFiscalYear = (int) (BopBudgetItem::query()->max('fiscal_year') ?: now()->year);
            $categoryLabels = [
                'standar_isi_kurikulum' => 'Kurikulum & Perpustakaan',
                'penyelenggaraan_pembelajaran' => 'Pembelajaran & Tutorial',
                'evaluasi_upk' => 'Evaluasi & UPK',
                'sarana_tbm_praktik' => 'Sarana, Praktik & TBM',
                'daya_jasa_pelaporan' => 'Daya/Jasa & Dapodik',
            ];

            $bopRows = BopBudgetItem::query()
                ->where('fiscal_year', $bopFiscalYear)
                ->selectRaw('juknis_category, SUM(allocated_amount) as pagu, SUM(realized_amount) as realisasi')
                ->groupBy('juknis_category')
                ->get();

            $totalAllocated = round((float) $bopRows->sum('pagu'), 2);
            $totalRealized = round((float) $bopRows->sum('realisasi'), 2);

            $bopComparison = [
                'fiscal_year' => $bopFiscalYear,
                'total_allocated' => $totalAllocated,
                'total_realized' => $totalRealized,
                'absorption_pct' => $totalAllocated > 0.0 ? round(($totalRealized / $totalAllocated) * 100, 1) : 0.0,
                'by_category' => $bopRows->map(static fn ($r): array => [
                    'category' => (string) $r->juknis_category,
                    'label' => $categoryLabels[(string) $r->juknis_category] ?? (string) $r->juknis_category,
                    'pagu' => round((float) $r->pagu, 2),
                    'realisasi' => round((float) $r->realisasi, 2),
                ])->values()->all(),
            ];
        }

        // 5. Ringkasan Arus Kas & Tagihan ISAK 335 (Hanya bagi peran berizin Keuangan)
        $financeSummary = null;
        if ($user->can('finance.view')) {
            $cashAccounts = FinanceAccount::query()
                ->where('is_active', true)
                ->where('is_cash_account', true)
                ->get(['is_bop_cash', 'current_balance']);

            $bopCash = round((float) $cashAccounts->where('is_bop_cash', true)->sum('current_balance'), 2);
            $nonBopCash = round((float) $cashAccounts->where('is_bop_cash', false)->sum('current_balance'), 2);

            $openInvoices = StudentInvoice::query()
                ->whereIn('status', ['belum_bayar', 'sebagian'])
                ->get(['net_amount', 'paid_amount']);
            $receivableTotal = round((float) $openInvoices->sum(static fn (StudentInvoice $i): float => max(0.0, (float) $i->net_amount - (float) $i->paid_amount)), 2);

            $financeSummary = [
                'cash_total' => round($bopCash + $nonBopCash, 2),
                'bop_cash' => $bopCash,
                'non_bop_cash' => $nonBopCash,
                'receivable_total' => $receivableTotal,
                'pending_payment_proofs' => StudentPayment::query()->where('status', 'menunggu_verifikasi')->count(),
                'active_scholarships' => StudentScholarship::query()->where('status', 'disetujui')->count(),
            ];
        }

        // 6. Ringkasan Tracer Study Alumni
        $tracerRaw = AlumniTracer::query()
            ->selectRaw('activity_status, COUNT(*) as total')
            ->groupBy('activity_status')
            ->pluck('total', 'activity_status')
            ->all();

        $tracerLabels = [
            'lanjut_pendidikan' => 'Lanjut Pendidikan',
            'bekerja' => 'Bekerja',
            'wirausaha' => 'Wirausaha',
            'mencari_kerja' => 'Mencari Kerja',
            'lainnya' => 'Lainnya',
        ];
        $tracerDistribution = [];
        foreach ($tracerLabels as $k => $lbl) {
            $tracerDistribution[] = [
                'status' => $k,
                'label' => $lbl,
                'count' => (int) ($tracerRaw[$k] ?? 0),
            ];
        }

        // 7. Antrean Tindak Lanjut Lintas Modul (terfilter izin RBAC)
        $pendingQueues = [
            'letter_requests' => $user->can('letters.view')
                ? LetterRequest::query()->where('status', 'diajukan')->count()
                : null,
            'scholarship_proposals' => $user->can('scholarships.view')
                ? StudentScholarship::query()->where('status', 'diajukan')->count()
                : null,
            'payment_verifications' => $user->can('finance.view')
                ? StudentPayment::query()->where('status', 'menunggu_verifikasi')->count()
                : null,
            'ppdb_pending' => $user->can('ppdb.view')
                ? $metrics['pending_ppdb']
                : null,
        ];

        $recentInquiries = $user->can('inquiries.manage')
            ? PublicInquiry::query()
                ->latest()
                ->limit(5)
                ->get(['id', 'ticket_code', 'sender_name', 'subject', 'status', 'created_at'])
                ->map(static fn (PublicInquiry $inquiry): array => [
                    'id' => $inquiry->id,
                    'ticket_code' => $inquiry->ticket_code,
                    'sender_name' => $inquiry->sender_name,
                    'subject' => $inquiry->subject,
                    'status' => $inquiry->status,
                    'created_at' => $inquiry->created_at?->toIso8601String(),
                ])
            : [];

        $recentActivities = $user->can('audit.view')
            ? Activity::query()
                ->with('causer:id,name')
                ->latest()
                ->limit(6)
                ->get()
                ->map(static fn (Activity $activity): array => [
                    'id' => $activity->id,
                    'log_name' => $activity->log_name,
                    'description' => $activity->description,
                    'event' => $activity->event,
                    'causer_name' => $activity->causer?->name ?? 'Sistem',
                    'created_at' => $activity->created_at?->toIso8601String(),
                ])
            : [];

        return Inertia::render('admin/Dashboard', [
            'metrics' => $metrics,
            'programDistribution' => $programDistribution,
            'attendanceByMode' => $attendanceByMode,
            'dapodikReadiness' => $dapodikReadiness,
            'eraporProgress' => $eraporProgress,
            'bopComparison' => $bopComparison,
            'financeSummary' => $financeSummary,
            'tracerSummary' => [
                'total_alumni' => $alumniTotalCount,
                'total_tracked' => (int) array_sum($tracerRaw),
                'distribution' => $tracerDistribution,
            ],
            'pendingQueues' => $pendingQueues,
            'legalityStatus' => $profile ? [
                'npsn' => $profile->npsn,
                'accreditation_grade' => $profile->accreditation_grade,
                'accreditation_valid_until' => $profile->accreditation_valid_until?->toDateString(),
                'operational_permit_number' => $profile->operational_permit_number,
                'operational_permit_valid_until' => $profile->operational_permit_valid_until?->toDateString(),
                'ppdb_is_open' => $profile->ppdb_is_open,
                'ppdb_active_wave_label' => $profile->ppdb_active_wave_label,
            ] : null,
            'recentInquiries' => $recentInquiries,
            'recentActivities' => $recentActivities,
        ]);
    }
}
