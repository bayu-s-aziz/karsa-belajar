<?php

namespace App\Services;

use App\Actions\Alumni\SaveAlumniTracerAction;
use App\Models\AcademicYear;
use App\Models\AlumniTracer;
use App\Models\BopBudgetItem;
use App\Models\EducationProgram;
use App\Models\Facility;
use App\Models\GraduationRecord;
use App\Models\InstitutionProfile;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TbmCollection;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Models\Tutor;
use App\Models\UpkExamRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InstitutionalExportService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    public function exportDapodikWorkbook(): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_dapodik_').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($tempPath);

        // Sheet 1: Peserta Didik (WB) Lengkap Format Bantu Dapodik PKBM
        $writer->getCurrentSheet()->setName('Peserta Didik WB');
        $writer->addRow(Row::fromValues([
            'NIS Lokal',
            'NISN',
            'NIK',
            'No. KK',
            'Nama Lengkap',
            'L/P',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Agama',
            'Alamat',
            'Kecamatan',
            'Kota/Kabupaten',
            'Program Kesetaraan',
            'Tingkatan / Fase',
            'Rombel Aktif',
            'Modus Belajar',
            'Status WB',
            'Status Dapodik',
        ], detectFormulas: false));

        $students = Student::query()
            ->with(['educationProgram:id,name', 'currentProgramLevel:id,name', 'currentStudyGroup:id,code,name'])
            ->orderBy('education_program_id')
            ->orderBy('full_name')
            ->get();

        foreach ($students as $st) {
            $writer->addRow(Row::fromValues([
                $st->nis_local,
                $st->nisn ?: '-',
                $st->nik ?: '-',
                $st->kk_number ?: '-',
                $st->full_name,
                $st->gender,
                $st->birth_place,
                $st->birth_date->toDateString(),
                $st->religion ?: '-',
                $st->address,
                $st->district ?: '-',
                $st->city,
                $st->educationProgram?->name ?? '-',
                $st->currentProgramLevel?->name ?? '-',
                $st->currentStudyGroup?->name ?? '-',
                $st->preferred_learning_mode,
                $st->status,
                $st->dapodik_sync_status,
            ], detectFormulas: false));
        }

        // Sheet 2: PTK & Tutor
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('PTK dan Tutor');
        $writer->addRow(Row::fromValues([
            'No. Pegawai',
            'NUPTK',
            'NIK',
            'Nama Lengkap & Gelar',
            'L/P',
            'Pendidikan Terakhir',
            'Jurusan',
            'Sertifikasi',
            'Status Kepegawaian',
            'Bidang Spesialisasi',
            'Status Aktif',
        ], detectFormulas: false));

        $tutors = Tutor::query()->orderBy('employee_number')->get();
        foreach ($tutors as $t) {
            $writer->addRow(Row::fromValues([
                $t->employee_number,
                $t->nuptk ?: '-',
                $t->nik ?: '-',
                $t->displayName(),
                $t->gender,
                $t->highest_education,
                $t->major ?: '-',
                $t->is_certified ? 'Bersertifikasi' : 'Belum',
                $t->employment_status,
                $t->specialization,
                $t->is_active ? 'Aktif' : 'Nonaktif',
            ], detectFormulas: false));
        }

        // Sheet 3: Rombongan Belajar & Beban SKK
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Rombel dan SKK');
        $writer->addRow(Row::fromValues([
            'Kode Rombel',
            'Nama Rombel',
            'Program',
            'Tingkatan / Fase',
            'Wali Rombel',
            'Modus Utama',
            'WB Aktif',
            'Kapasitas',
            'Total SKK Mapel Aktif',
        ], detectFormulas: false));

        $groups = StudyGroup::query()
            ->where('is_active', true)
            ->with(['educationProgram:id,name', 'programLevel:id,name', 'homeroomTutor:id,full_name,front_title,back_title'])
            ->withCount('activeStudents')
            ->withSum(['teachingAssignments as total_skk' => fn ($q) => $q->where('is_active', true)], 'skk_weight')
            ->orderBy('code')
            ->get();

        foreach ($groups as $g) {
            $writer->addRow(Row::fromValues([
                $g->code,
                $g->name,
                $g->educationProgram?->name ?? '-',
                $g->programLevel?->name ?? '-',
                $g->homeroomTutor?->displayName() ?? '-',
                $g->default_learning_mode,
                (int) $g->active_students_count,
                $g->capacity,
                (int) ($g->total_skk ?? 0),
            ], detectFormulas: false));
        }

        $writer->close();

        return response()->download($tempPath, 'format-bantu-dapodik-pkbm-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportDapodikStudentsCsv(): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_dapodik_pd_').'.csv';
        $writer = new CsvWriter;
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues([
            'NIS_LOKAL', 'NISN', 'NIK', 'NAMA_LENGKAP', 'JK', 'TEMPAT_LAHIR', 'TANGGAL_LAHIR',
            'PROGRAM', 'FASE', 'ROMBEL', 'STATUS', 'STATUS_DAPODIK',
        ], detectFormulas: false));

        $students = Student::query()
            ->with(['educationProgram:id,name', 'currentProgramLevel:id,name', 'currentStudyGroup:id,name'])
            ->orderBy('nis_local')
            ->get();

        foreach ($students as $st) {
            $writer->addRow(Row::fromValues([
                $st->nis_local,
                $st->nisn ?: '',
                $st->nik ?: '',
                $st->full_name,
                $st->gender,
                $st->birth_place,
                $st->birth_date->toDateString(),
                $st->educationProgram?->name ?? '',
                $st->currentProgramLevel?->name ?? '',
                $st->currentStudyGroup?->name ?? '',
                $st->status,
                $st->dapodik_sync_status,
            ], detectFormulas: false));
        }

        $writer->close();

        return response()->download($tempPath, 'dapodik-peserta-didik-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildUpkParticipantsData(int $academicYearId): array
    {
        $upkGrouped = UpkExamRecord::query()
            ->where('academic_year_id', $academicYearId)
            ->with(['student.educationProgram', 'student.currentStudyGroup', 'student.graduationRecord'])
            ->get()
            ->groupBy('student_id');

        $rows = [];
        foreach ($upkGrouped as $studentId => $records) {
            /** @var UpkExamRecord $first */
            $first = $records->first();
            $st = $first->student;
            if (! $st) {
                continue;
            }

            $reportAvg = round((float) SubjectAssessment::query()->where('student_id', $studentId)->avg('final_score'), 2);
            $skkEarned = (int) SubjectAssessment::query()->where('student_id', $studentId)->where('is_skk_achieved', true)->sum('skk_earned');
            $upkAvg = round((float) $records->avg('final_upk_score'), 2);
            $passedSubjects = $records->where('is_passed', true)->count();

            $rows[] = [
                'exam_number' => $records->firstWhere('exam_number', '!=', null)?->exam_number ?? '-',
                'nis_local' => $st->nis_local,
                'nisn' => $st->nisn ?: '-',
                'full_name' => $st->full_name,
                'birth_info' => "{$st->birth_place}, ".$st->birth_date->toDateString(),
                'program_name' => $st->educationProgram?->name ?? '-',
                'study_group_name' => $st->currentStudyGroup?->name ?? 'Alumni / Lulus',
                'subjects_count' => $records->count(),
                'passed_subjects' => $passedSubjects,
                'report_avg' => $reportAvg,
                'upk_avg' => $upkAvg,
                'skk_earned' => $skkEarned,
                'graduation_status' => $st->graduationRecord ? 'LULUS ('.$st->graduationRecord->skl_number.')' : 'Peserta Aktif UPK',
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['exam_number'], (string) $b['exam_number']));

        return $rows;
    }

    public function exportUpkParticipantsWorkbook(int $academicYearId): BinaryFileResponse
    {
        $year = AcademicYear::query()->find($academicYearId);
        $rows = $this->buildUpkParticipantsData($academicYearId);
        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_upk_').'.xlsx';

        $writer = new XlsxWriter;
        $writer->openToFile($tempPath);
        $writer->getCurrentSheet()->setName('Daftar Peserta UPK');
        $writer->addRow(Row::fromValues(['DAFTAR NOMINASI & HASIL PESERTA UJIAN PENDIDIKAN KESETARAAN (UPK)'], detectFormulas: false));
        $writer->addRow(Row::fromValues(['Tahun Ajaran: '.($year?->name ?? '-')], detectFormulas: false));
        $writer->addRow(Row::fromValues([], detectFormulas: false));
        $writer->addRow(Row::fromValues([
            'No. Peserta UPK', 'NIS Lokal', 'NISN', 'Nama Warga Belajar', 'Tempat, Tgl Lahir',
            'Program', 'Rombel', 'Mapel Diuji', 'Lulus Mapel', 'Rata-Rata Rapor', 'Rata-Rata UPK', 'SKK Tuntas', 'Status',
        ], detectFormulas: false));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues([
                $row['exam_number'], $row['nis_local'], $row['nisn'], $row['full_name'], $row['birth_info'],
                $row['program_name'], $row['study_group_name'], $row['subjects_count'], $row['passed_subjects'],
                $row['report_avg'], $row['upk_avg'], $row['skk_earned'], $row['graduation_status'],
            ], detectFormulas: false));
        }

        $writer->close();

        return response()->download($tempPath, 'daftar-peserta-upk-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportUpkParticipantsPdf(int $academicYearId): Response
    {
        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();
        $year = AcademicYear::query()->find($academicYearId);
        $rows = $this->buildUpkParticipantsData($academicYearId);

        $pdf = Pdf::loadView('pdf.upk-nomination-report', [
            'profile' => $profile,
            'logoDataUri' => $this->readLogoDataUri($profile),
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'academicYearName' => $year?->name ?? 'Tahun Ajaran Aktif',
            'rows' => $rows,
            'printedAtLabel' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('daftar-peserta-upk-'.now()->format('Ymd').'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildBanPdmSummary(int $fiscalYear): array
    {
        $profile = InstitutionProfile::query()->first();
        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->withCount([
                'students as active_students_count' => fn ($q) => $q->where('status', 'aktif'),
                'students as alumni_count' => fn ($q) => $q->where('status', 'lulus'),
                'studyGroups as active_groups_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('sort_order')
            ->get();

        $totalActiveWb = (int) $programs->sum('active_students_count');
        $totalAlumni = (int) $programs->sum('alumni_count');
        $totalTutors = Tutor::query()->where('is_active', true)->count();
        $certifiedTutors = Tutor::query()->where('is_active', true)->where('is_certified', true)->count();
        $s1PlusTutors = Tutor::query()->where('is_active', true)->whereIn('highest_education', ['S1', 'S2', 'S3'])->count();

        $journalsTotal = TeachingJournal::query()->count();
        $presentSum = (int) TeachingJournal::query()->sum('present_count');
        $totalAttSum = $presentSum
            + (int) TeachingJournal::query()->sum('excused_count')
            + (int) TeachingJournal::query()->sum('sick_count')
            + (int) TeachingJournal::query()->sum('absent_count');
        $attendanceRate = $totalAttSum > 0 ? round(($presentSum / $totalAttSum) * 100, 1) : 0.0;

        $publishedReports = SemesterReport::query()->where('status', 'terbit')->count();
        $graduationCount = GraduationRecord::query()->where('decision', 'lulus')->count();
        $facilitiesTotal = Facility::query()->count();
        $facilitiesGood = Facility::query()->where('condition', 'baik')->count();
        $tbmTitles = TbmCollection::query()->count();
        $tbmStock = (int) TbmCollection::query()->sum('stock_total');

        $bopAllocated = round((float) BopBudgetItem::query()->where('fiscal_year', $fiscalYear)->sum('allocated_amount'), 2);
        $bopRealized = round((float) BopBudgetItem::query()->where('fiscal_year', $fiscalYear)->sum('realized_amount'), 2);

        $tracerCounts = AlumniTracer::query()
            ->selectRaw('activity_status, COUNT(*) as total')
            ->groupBy('activity_status')
            ->pluck('total', 'activity_status')
            ->all();

        return [
            'profile' => $profile,
            'fiscal_year' => $fiscalYear,
            'programs' => $programs,
            'total_active_wb' => $totalActiveWb,
            'total_alumni' => $totalAlumni,
            'total_tutors' => $totalTutors,
            'certified_tutors' => $certifiedTutors,
            's1_plus_tutors' => $s1PlusTutors,
            'active_assignments' => TeachingAssignment::query()->where('is_active', true)->count(),
            'journals_total' => $journalsTotal,
            'attendance_rate' => $attendanceRate,
            'published_reports' => $publishedReports,
            'graduation_count' => $graduationCount,
            'facilities_total' => $facilitiesTotal,
            'facilities_good' => $facilitiesGood,
            'tbm_titles' => $tbmTitles,
            'tbm_stock' => $tbmStock,
            'bop_allocated' => $bopAllocated,
            'bop_realized' => $bopRealized,
            'bop_absorption_pct' => $bopAllocated > 0.0 ? round(($bopRealized / $bopAllocated) * 100, 1) : 0.0,
            'tracer_counts' => $tracerCounts,
            'tracer_total' => array_sum($tracerCounts),
        ];
    }

    public function exportBanPdmAccreditationWorkbook(int $fiscalYear): BinaryFileResponse
    {
        $summary = $this->buildBanPdmSummary($fiscalYear);
        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_banpdm_').'.xlsx';

        $writer = new XlsxWriter;
        $writer->openToFile($tempPath);

        // Sheet 1: 8 Indikator Akreditasi BAN-PDM
        $writer->getCurrentSheet()->setName('Rekap Akreditasi BAN-PDM');
        $writer->addRow(Row::fromValues(["DOKUMEN REKAPITULASI DATA AKREDITASI BAN-PDM PKBM (TA {$fiscalYear})"], detectFormulas: false));
        $writer->addRow(Row::fromValues([
            'Lembaga: '.($summary['profile']?->name ?? 'PKBM'),
            'NPSN: '.($summary['profile']?->npsn ?? '-'),
            'Akreditasi Saat Ini: '.($summary['profile']?->accreditation_grade ?? '-'),
        ], detectFormulas: false));
        $writer->addRow(Row::fromValues([], detectFormulas: false));
        $writer->addRow(Row::fromValues(['Komponen Standar Nasional', 'Indikator Terukur', 'Capaian Riil Database'], detectFormulas: false));

        $indicators = [
            ['1. Legalitas & Tata Kelola', 'Izin Operasional & NPSN', ($summary['profile']?->operational_permit_number ?? '-').' / NPSN '.($summary['profile']?->npsn ?? '-')],
            ['2. Peserta Didik Kesetaraan', 'Warga Belajar Aktif & Alumni', "{$summary['total_active_wb']} WB aktif & {$summary['total_alumni']} alumni lulusan"],
            ['3. Pendidik & Tenaga Kependidikan', 'Kualifikasi S1/S2 & Sertifikasi', "{$summary['s1_plus_tutors']}/{$summary['total_tutors']} S1/S2, {$summary['certified_tutors']} bersertifikasi"],
            ['4. Kurikulum & Proses Belajar', 'Penugasan SKK & Jurnal 3 Modus', "{$summary['active_assignments']} kelas mapel SKK, {$summary['journals_total']} sesi jurnal (kehadiran {$summary['attendance_rate']}%)"],
            ['5. Penilaian & Kelulusan', 'e-Rapor Terbit QR & SKL Resmi', "{$summary['published_reports']} e-Rapor terbit resmi, {$summary['graduation_count']} SKL terverifikasi QR"],
            ['6. Sarana Prasarana & TBM', 'Kondisi Aset & Koleksi TBM', "{$summary['facilities_good']}/{$summary['facilities_total']} sarpras kondisi baik, {$summary['tbm_titles']} judul ({$summary['tbm_stock']} eks.) buku TBM"],
            ['7. Pembiayaan & Akuntabilitas BOP', 'Realisasi RKAS BOP Kesetaraan', 'Rp '.number_format($summary['bop_realized'], 0, ',', '.').' / Rp '.number_format($summary['bop_allocated'], 0, ',', '.')." ({$summary['bop_absorption_pct']}%)"],
            ['8. Dampak Lulusan (Tracer Study)', 'Alumni Terlacak Pasca-Lulus', "{$summary['tracer_total']} alumni terdata pada Tracer Study"],
        ];

        foreach ($indicators as $ind) {
            $writer->addRow(Row::fromValues($ind, detectFormulas: false));
        }

        // Sheet 2: Sebaran Program & Tracer Alumni
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Sebaran Program & Alumni');
        $writer->addRow(Row::fromValues(['Kode Program', 'Nama Program', 'Rombel Aktif', 'WB Aktif', 'Alumni Lulusan'], detectFormulas: false));
        foreach ($summary['programs'] as $prog) {
            $writer->addRow(Row::fromValues([
                $prog->code,
                $prog->name,
                (int) $prog->active_groups_count,
                (int) $prog->active_students_count,
                (int) $prog->alumni_count,
            ], detectFormulas: false));
        }

        $writer->addRow(Row::fromValues([], detectFormulas: false));
        $writer->addRow(Row::fromValues(['REKAP TRACER STUDY ALUMNI', 'Jumlah Alumni'], detectFormulas: false));
        foreach ($summary['tracer_counts'] as $status => $count) {
            $writer->addRow(Row::fromValues([SaveAlumniTracerAction::activityLabel((string) $status), (int) $count], detectFormulas: false));
        }

        $writer->close();

        return response()->download($tempPath, "rekap-akreditasi-banpdm-{$fiscalYear}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportBanPdmAccreditationPdf(int $fiscalYear): Response
    {
        $summary = $this->buildBanPdmSummary($fiscalYear);
        /** @var InstitutionProfile|null $profile */
        $profile = $summary['profile'];
        $profile?->loadMissing(['headmasterSignature', 'institutionStamp']);

        $pdf = Pdf::loadView('pdf.banpdm-accreditation-report', [
            'summary' => $summary,
            'profile' => $profile,
            'logoDataUri' => $this->readLogoDataUri($profile),
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'printedAtLabel' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("rekap-akreditasi-banpdm-{$fiscalYear}.pdf");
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
