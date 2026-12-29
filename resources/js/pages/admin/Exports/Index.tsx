import { router } from '@inertiajs/react';
import {
    Award,
    Database,
    FileDown,
    FileSpreadsheet,
    Lock,
    ShieldCheck,
} from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatRupiah } from '@/lib/utils';

interface UpkPreviewRow {
    exam_number: string;
    nis_local: string;
    nisn: string;
    full_name: string;
    program_name: string;
    subjects_count: number;
    passed_subjects: number;
    upk_avg: number;
    skk_earned: number;
    graduation_status: string;
}

interface Props {
    canExportDapodik: boolean;
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    selectedAcademicYearId: number;
    fiscalYear: number;
    availableFiscalYears: number[];
    dapodikStats: {
        total_students: number;
        active_students: number;
        synced_students: number;
        needs_update_students: number;
        not_synced_students: number;
        readiness_pct: number;
        active_tutors: number;
        active_study_groups: number;
    };
    upkStats: {
        participants_count: number;
        academic_year_name: string;
        preview_rows: UpkPreviewRow[];
    };
    banPdmSummary: {
        fiscal_year: number;
        npsn: string;
        accreditation_grade: string;
        total_active_wb: number;
        total_alumni: number;
        total_tutors: number;
        certified_tutors: number;
        s1_plus_tutors: number;
        active_assignments: number;
        journals_total: number;
        attendance_rate: number;
        published_reports: number;
        graduation_count: number;
        facilities_total: number;
        facilities_good: number;
        tbm_titles: number;
        tbm_stock: number;
        bop_allocated: number;
        bop_realized: number;
        bop_absorption_pct: number;
        tracer_total: number;
        programs: Array<{
            code: string;
            name: string;
            active_groups_count: number;
            active_students_count: number;
            alumni_count: number;
        }>;
    };
    downloadUrls: {
        dapodik_excel: string | null;
        dapodik_csv: string | null;
        upk_excel: string;
        upk_pdf: string;
        accreditation_excel: string;
        accreditation_pdf: string;
    };
}

export default function AdminExportsIndex({
    canExportDapodik,
    academicYears,
    selectedAcademicYearId,
    fiscalYear,
    availableFiscalYears,
    dapodikStats,
    upkStats,
    banPdmSummary,
    downloadUrls,
}: Props) {
    const updatePeriod = (nextAcademicYearId: number, nextFiscalYear: number): void => {
        router.get(
            '/admin/ekspor',
            { tahun_ajaran: nextAcademicYearId, tahun_anggaran: nextFiscalYear },
            { preserveState: true, replace: true },
        );
    };

    const banPdmIndicators = [
        {
            standard: '1. Legalitas & Tata Kelola',
            value: `NPSN ${banPdmSummary.npsn} • Peringkat ${banPdmSummary.accreditation_grade}`,
        },
        {
            standard: '2. Peserta Didik Kesetaraan',
            value: `${banPdmSummary.total_active_wb} WB aktif & ${banPdmSummary.total_alumni} alumni lulusan`,
        },
        {
            standard: '3. Pendidik & PTK',
            value: `${banPdmSummary.s1_plus_tutors}/${banPdmSummary.total_tutors} S1/S2 • ${banPdmSummary.certified_tutors} bersertifikasi`,
        },
        {
            standard: '4. Kurikulum & Proses Belajar',
            value: `${banPdmSummary.active_assignments} kelas SKK • ${banPdmSummary.journals_total} sesi jurnal (${banPdmSummary.attendance_rate}% hadir)`,
        },
        {
            standard: '5. Penilaian & Kelulusan',
            value: `${banPdmSummary.published_reports} e-Rapor terbit QR • ${banPdmSummary.graduation_count} SKL lulus`,
        },
        {
            standard: '6. Sarpras & TBM',
            value: `${banPdmSummary.facilities_good}/${banPdmSummary.facilities_total} sarpras baik • ${banPdmSummary.tbm_titles} judul (${banPdmSummary.tbm_stock} eks.)`,
        },
        {
            standard: '7. Pembiayaan & Serapan BOP',
            value: `${formatRupiah(banPdmSummary.bop_realized)} / ${formatRupiah(banPdmSummary.bop_allocated)} (${banPdmSummary.bop_absorption_pct}%)`,
        },
        {
            standard: '8. Dampak Lulusan (Tracer Study)',
            value: `${banPdmSummary.tracer_total} alumni terdata aktivitas pasca-lulus`,
        },
    ];

    return (
        <AdminLayout>
            <SeoHead title="Pusat Ekspor Dapodik, UPK & Akreditasi BAN-PDM" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Pusat Ekspor Dapodik, UPK &amp; Akreditasi BAN-PDM
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Unduh paket laporan siap pakai bersumber langsung dari database MySQL dalam format Excel (`.xlsx`), CSV, dan PDF resmi berkop lembaga.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <SelectNative
                            value={String(selectedAcademicYearId)}
                            onChange={(e) => updatePeriod(Number(e.target.value), fiscalYear)}
                            aria-label="Pilih Tahun Ajaran"
                            className="w-44"
                        >
                            {academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    TA {y.name} {y.is_active ? '(Aktif)' : ''}
                                </option>
                            ))}
                        </SelectNative>
                        <SelectNative
                            value={String(fiscalYear)}
                            onChange={(e) => updatePeriod(selectedAcademicYearId, Number(e.target.value))}
                            aria-label="Pilih Tahun Anggaran BOP"
                            className="w-40"
                        >
                            {availableFiscalYears.map((fy) => (
                                <option key={fy} value={fy}>
                                    Anggaran {fy}
                                </option>
                            ))}
                        </SelectNative>
                    </div>
                </div>

                {/* 3 Export Pillar Cards */}
                <div className="grid gap-6 lg:grid-cols-3">
                    {/* 1. Dapodik PKBM */}
                    <Card className="p-6 flex flex-col justify-between space-y-5">
                        <div className="space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#E9F3EE] text-[#14533D]">
                                    <Database className="h-5 w-5" aria-hidden="true" />
                                </div>
                                <Badge tone={canExportDapodik ? 'success' : 'warning'}>
                                    {canExportDapodik ? 'Akses Penuh PII' : 'Terbatas Operator/Ketua'}
                                </Badge>
                            </div>
                            <h2 className="text-base font-bold text-slate-900">Format Bantu Sinkronisasi Dapodik PKBM</h2>
                            <p className="text-xs text-slate-600 leading-relaxed">
                                Workbook 3 lembar (Peserta Didik lengkap NIK/NISN/KK, PTK/Tutor NUPTK, dan Rombel/SKK) serta ekspor CSV khusus peserta didik untuk validasi Dapodik Kemendikdasmen.
                            </p>
                            <dl className="grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-3 text-xs">
                                <div>
                                    <dt className="text-slate-500">Kesiapan Sinkron</dt>
                                    <dd className="font-mono font-bold text-[#14533D] tabular-nums">
                                        {dapodikStats.readiness_pct}% ({dapodikStats.synced_students}/{dapodikStats.total_students})
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">Perlu Pemutakhiran</dt>
                                    <dd className="font-mono font-bold text-[#B85D19] tabular-nums">
                                        {dapodikStats.needs_update_students + dapodikStats.not_synced_students} WB
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">PTK / Tutor Aktif</dt>
                                    <dd className="font-mono font-semibold text-slate-900 tabular-nums">
                                        {dapodikStats.active_tutors} orang
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">Rombel Aktif</dt>
                                    <dd className="font-mono font-semibold text-slate-900 tabular-nums">
                                        {dapodikStats.active_study_groups} rombel
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {canExportDapodik && downloadUrls.dapodik_excel && downloadUrls.dapodik_csv ? (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild size="sm" className="flex-1">
                                    <a href={downloadUrls.dapodik_excel}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        Unduh Excel (.xlsx)
                                    </a>
                                </Button>
                                <Button asChild variant="outline" size="sm" className="flex-1">
                                    <a href={downloadUrls.dapodik_csv}>
                                        <FileDown className="h-4 w-4" aria-hidden="true" />
                                        Unduh CSV WB
                                    </a>
                                </Button>
                            </div>
                        ) : (
                            <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 flex items-start gap-2">
                                <Lock className="h-4 w-4 shrink-0 mt-0.5" aria-hidden="true" />
                                <span>
                                    Karena mengandung data kependudukan (NIK, KK, NUPTK), unduhan Dapodik dibatasi khusus Ketua PKBM dan Operator Dapodik.
                                </span>
                            </div>
                        )}
                    </Card>

                    {/* 2. Daftar Peserta UPK */}
                    <Card className="p-6 flex flex-col justify-between space-y-5">
                        <div className="space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#FDF1E7] text-[#9A4B12]">
                                    <Award className="h-5 w-5" aria-hidden="true" />
                                </div>
                                <Badge tone="primary">TA {upkStats.academic_year_name}</Badge>
                            </div>
                            <h2 className="text-base font-bold text-slate-900">
                                Daftar Nominasi &amp; Hasil Peserta UPK
                            </h2>
                            <p className="text-xs text-slate-600 leading-relaxed">
                                Rekap resmi peserta Ujian Pendidikan Kesetaraan (nomor ujian, NISN, rata-rata rapor, nilai UPK, ketuntasan SKK, dan status penetapan SKL).
                            </p>
                            <div className="rounded-lg bg-slate-50 p-3 text-xs space-y-1">
                                <p className="text-slate-500">Total Peserta UPK Tercatat</p>
                                <p className="font-mono text-2xl font-bold text-slate-900 tabular-nums">
                                    {upkStats.participants_count} Warga Belajar
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" className="flex-1">
                                <a href={downloadUrls.upk_excel}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    Excel (.xlsx)
                                </a>
                            </Button>
                            <Button asChild variant="outline" size="sm" className="flex-1">
                                <a href={downloadUrls.upk_pdf} target="_blank" rel="noreferrer">
                                    <FileDown className="h-4 w-4" aria-hidden="true" />
                                    Cetak PDF
                                </a>
                            </Button>
                        </div>
                    </Card>

                    {/* 3. Rekap Akreditasi BAN-PDM */}
                    <Card className="p-6 flex flex-col justify-between space-y-5">
                        <div className="space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#E9F3EE] text-[#14533D]">
                                    <ShieldCheck className="h-5 w-5" aria-hidden="true" />
                                </div>
                                <Badge tone="success">8 Standar Nasional</Badge>
                            </div>
                            <h2 className="text-base font-bold text-slate-900">
                                Dokumen Rekap Akreditasi BAN-PDM
                            </h2>
                            <p className="text-xs text-slate-600 leading-relaxed">
                                Kompilasi otomatis 8 standar mutu (Legalitas, WB, PTK, Kurikulum SKK, e-Rapor &amp; SKL, Sarpras/TBM, Realisasi BOP TA {fiscalYear}, dan Tracer Alumni).
                            </p>
                            <div className="rounded-lg bg-slate-50 p-3 text-xs space-y-1">
                                <p className="text-slate-500">Serapan BOP &amp; Kehadiran Belajar</p>
                                <p className="font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                    BOP {banPdmSummary.bop_absorption_pct}% &bull; Kehadiran {banPdmSummary.attendance_rate}%
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" className="flex-1">
                                <a href={downloadUrls.accreditation_excel}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    Excel (.xlsx)
                                </a>
                            </Button>
                            <Button asChild variant="outline" size="sm" className="flex-1">
                                <a href={downloadUrls.accreditation_pdf} target="_blank" rel="noreferrer">
                                    <FileDown className="h-4 w-4" aria-hidden="true" />
                                    Cetak PDF
                                </a>
                            </Button>
                        </div>
                    </Card>
                </div>

                {/* Live Preview: 8 Standar Akreditasi BAN-PDM */}
                <Card className="p-6 space-y-4">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">
                            Pratinjau 8 Indikator Akreditasi BAN-PDM (Tahun Anggaran {fiscalYear})
                        </h2>
                        <p className="text-xs text-slate-500">
                            Seluruh angka di bawah dihitung langsung dari transaksi dan buku induk aktif.
                        </p>
                    </div>
                    <div className="grid gap-3 md:grid-cols-2">
                        {banPdmIndicators.map((ind) => (
                            <div
                                key={ind.standard}
                                className="rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3"
                            >
                                <p className="text-xs font-bold text-[#14533D]">{ind.standard}</p>
                                <p className="mt-1 text-sm font-medium text-slate-900">{ind.value}</p>
                            </div>
                        ))}
                    </div>
                </Card>

                {/* Preview Peserta UPK */}
                {upkStats.preview_rows.length > 0 && (
                    <Card className="p-6 space-y-4">
                        <div>
                            <h2 className="text-base font-bold text-slate-900">
                                Pratinjau Daftar Nominasi Peserta UPK (TA {upkStats.academic_year_name})
                            </h2>
                            <p className="text-xs text-slate-500">
                                Menampilkan hingga 8 peserta teratas. Unduh berkas Excel atau PDF di atas untuk daftar lengkap.
                            </p>
                        </div>
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Pratinjau daftar nominasi peserta UPK"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[780px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">No. Ujian UPK</th>
                                        <th scope="col" className="px-3 py-2">Nama Warga Belajar</th>
                                        <th scope="col" className="px-3 py-2">Program</th>
                                        <th scope="col" className="px-3 py-2">Mapel Lulus</th>
                                        <th scope="col" className="px-3 py-2">Rata-Rata UPK</th>
                                        <th scope="col" className="px-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {upkStats.preview_rows.map((r) => (
                                        <tr key={r.nis_local}>
                                            <td className="px-3 py-2.5 font-mono text-xs font-semibold text-[#14533D]">
                                                {r.exam_number}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <p className="font-medium text-slate-900">{r.full_name}</p>
                                                <p className="font-mono text-[11px] text-slate-500">NIS {r.nis_local}</p>
                                            </td>
                                            <td className="px-3 py-2.5 text-xs text-slate-700">{r.program_name}</td>
                                            <td className="px-3 py-2.5 font-mono text-xs tabular-nums">
                                                {r.passed_subjects}/{r.subjects_count}
                                            </td>
                                            <td className="px-3 py-2.5 font-mono text-xs font-bold tabular-nums">
                                                {r.upk_avg}
                                            </td>
                                            <td className="px-3 py-2.5 text-xs text-slate-700">{r.graduation_status}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}
            </div>
        </AdminLayout>
    );
}
