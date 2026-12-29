import { router } from '@inertiajs/react';
import {
    Award,
    CheckCircle2,
    ExternalLink,
    FileBadge2,
    FileDown,
    GraduationCap,
    QrCode,
} from 'lucide-react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelKategoriMapel,
    labelKeputusanRapor,
    labelStatusWb,
    tonePredikat,
    toneStatusWb,
} from '@/lib/utils';

interface LinkedStudent {
    id: number;
    nis_local: string;
    full_name: string;
    program_name: string;
    study_group_name: string | null;
    level_name: string;
    status: string;
}

interface SubjectAssessmentItem {
    id: number;
    subject_code: string;
    subject_name: string;
    subject_category: string;
    tutor_name: string;
    skk_weight: number;
    formative_score: number | null;
    summative_score: number | null;
    practical_score: number | null;
    final_score: number;
    predicate: string;
    kktp: number;
    is_skk_achieved: boolean;
    skk_earned: number;
    competency_description: string;
}

interface PublishedReportItem {
    id: number;
    report_number: string;
    semester_label: string;
    study_group_name: string;
    level_name: string;
    average_score: number;
    total_skk_earned: number;
    total_skk_load: number;
    cumulative_skk_earned: number;
    promotion_decision: string | null;
    homeroom_notes: string | null;
    issued_date: string | null;
    verification_code: string | null;
    verification_url: string | null;
    pdf_url: string;
}

interface UpkItem {
    id: number;
    academic_year_name: string;
    subject_code: string;
    subject_name: string;
    exam_number: string | null;
    written_score: number | null;
    practical_score: number | null;
    final_upk_score: number;
    is_passed: boolean;
}

interface GraduationInfo {
    id: number;
    skl_number: string;
    academic_year_name: string;
    program_name: string;
    report_average_score: number;
    upk_average_score: number;
    final_graduation_score: number;
    total_skk_earned: number;
    skk_target_required: number;
    graduation_date: string;
    diploma_serial_number: string | null;
    verification_code: string | null;
    verification_url: string | null;
    skl_pdf_url: string;
}

interface Props {
    activeSemesterLabel: string | null;
    linkedStudents: LinkedStudent[];
    selectedStudentId: number | null;
    skkSummary: {
        semester_earned: number;
        semester_load: number;
        cumulative_earned: number;
        level_min_required: number;
        program_target: number;
        average_score: number;
    };
    subjectAssessments: SubjectAssessmentItem[];
    publishedReports: PublishedReportItem[];
    upkRecords: UpkItem[];
    graduation: GraduationInfo | null;
}

export default function BelajarGradesAndReports({
    activeSemesterLabel,
    linkedStudents,
    selectedStudentId,
    skkSummary,
    subjectAssessments,
    publishedReports,
    upkRecords,
    graduation,
}: Props) {
    const selectedStudent = linkedStudents.find((s) => s.id === selectedStudentId) ?? linkedStudents[0];
    const progressPercent =
        skkSummary.program_target > 0
            ? Math.min(100, Math.round((skkSummary.cumulative_earned / skkSummary.program_target) * 100))
            : 0;

    return (
        <BelajarLayout>
            <SeoHead title="Nilai SKK, e-Rapor & Kelulusan — Portal Warga Belajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Nilai Capaian SKK, e-Rapor &amp; Kelulusan
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pantau capaian kompetensi, perolehan SKK, serta unduh dokumen e-Rapor &amp; SKL resmi ber-QR
                            Code — {activeSemesterLabel ?? 'Semester Aktif'}.
                        </p>
                    </div>

                    {linkedStudents.length > 1 && (
                        <div className="flex flex-wrap gap-2">
                            {linkedStudents.map((st) => (
                                <Button
                                    key={st.id}
                                    type="button"
                                    size="sm"
                                    variant={st.id === selectedStudent?.id ? 'primary' : 'outline'}
                                    onClick={() =>
                                        router.get('/belajar/nilai-rapor', { wb: st.id }, { preserveScroll: true })
                                    }
                                >
                                    {st.full_name}
                                </Button>
                            ))}
                        </div>
                    )}
                </div>

                {/* Selected WB Summary & SKK Progress */}
                {selectedStudent && (
                    <Card className="p-5">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone="primary">{selectedStudent.program_name}</Badge>
                                    <Badge tone={toneStatusWb(selectedStudent.status)}>
                                        {labelStatusWb(selectedStudent.status)}
                                    </Badge>
                                </div>
                                <h2 className="mt-2 text-lg font-bold text-slate-900">
                                    {selectedStudent.full_name}
                                </h2>
                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                    NIS {selectedStudent.nis_local} &bull; {selectedStudent.level_name}
                                    {selectedStudent.study_group_name
                                        ? ` • ${selectedStudent.study_group_name}`
                                        : ''}
                                </p>
                            </div>
                            <div className="grid grid-cols-3 gap-3 text-center">
                                <div className="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                                    <p className="text-[11px] text-slate-500">Rata-Rata</p>
                                    <p className="font-mono text-lg font-bold text-[#14533D] tabular-nums">
                                        {skkSummary.average_score.toFixed(2)}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                                    <p className="text-[11px] text-slate-500">SKK Semester</p>
                                    <p className="font-mono text-lg font-bold text-slate-900 tabular-nums">
                                        {skkSummary.semester_earned}/{skkSummary.semester_load}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                                    <p className="text-[11px] text-slate-500">SKK Kumulatif</p>
                                    <p className="font-mono text-lg font-bold text-[#B85D19] tabular-nums">
                                        {skkSummary.cumulative_earned}/{skkSummary.program_target}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div className="mt-4">
                            <div className="flex items-center justify-between text-xs text-slate-600">
                                <span>Progres Ketuntasan SKK Program ({selectedStudent.program_name})</span>
                                <span className="font-mono font-bold text-[#14533D] tabular-nums">
                                    {progressPercent}%
                                </span>
                            </div>
                            <div className="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                                <div
                                    className="h-full rounded-full bg-[#14533D]"
                                    style={{ width: `${progressPercent}%` }}
                                />
                            </div>
                        </div>
                    </Card>
                )}

                {/* Official Graduation Banner & SKL Download */}
                {graduation && (
                    <Card className="border-[#14533D]/30 bg-[#E9F3EE]/50 p-6">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div className="space-y-1.5">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone="success">
                                        <GraduationCap className="h-3.5 w-3.5" aria-hidden="true" />
                                        DINYATAKAN LULUS
                                    </Badge>
                                    <span className="font-mono text-xs font-semibold text-[#14533D]">
                                        SKL {graduation.skl_number}
                                    </span>
                                </div>
                                <h2 className="text-lg font-bold text-slate-900">
                                    Surat Keterangan Lulus &amp; Transkrip Nilai — {graduation.program_name}
                                </h2>
                                <p className="text-xs text-slate-700">
                                    Ditetapkan tanggal {formatTanggal(graduation.graduation_date)} &bull; Nilai Akhir
                                    Kelulusan:{' '}
                                    <strong className="font-mono">
                                        {graduation.final_graduation_score.toFixed(2)}
                                    </strong>{' '}
                                    (Rapor {graduation.report_average_score.toFixed(2)} • UPK{' '}
                                    {graduation.upk_average_score.toFixed(2)})
                                </p>
                                {graduation.diploma_serial_number && (
                                    <p className="inline-flex items-center gap-1.5 font-mono text-xs font-semibold text-[#14533D]">
                                        <FileBadge2 className="h-3.5 w-3.5" aria-hidden="true" />
                                        Nomor Seri Ijazah: {graduation.diploma_serial_number}
                                    </p>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild size="sm">
                                    <a href={graduation.skl_pdf_url} target="_blank" rel="noreferrer">
                                        <FileDown className="h-4 w-4" aria-hidden="true" />
                                        Unduh SKL &amp; Transkrip PDF
                                    </a>
                                </Button>
                                {graduation.verification_code && graduation.verification_url && (
                                    <Button asChild variant="outline" size="sm">
                                        <a href={graduation.verification_url} target="_blank" rel="noreferrer">
                                            <QrCode className="h-4 w-4" aria-hidden="true" />
                                            Verifikasi QR
                                            <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                        </a>
                                    </Button>
                                )}
                            </div>
                        </div>
                    </Card>
                )}

                {/* Published e-Rapor Cards */}
                <Card className="p-6 space-y-4">
                    <div className="flex items-center gap-2">
                        <Award className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                        <h2 className="text-base font-bold text-slate-900">Arsip e-Rapor Resmi Terbit</h2>
                    </div>

                    {publishedReports.length === 0 ? (
                        <EmptyState
                            title="Belum Ada e-Rapor Resmi yang Diterbitkan"
                            description="e-Rapor akan muncul di sini dan dapat diunduh dalam format PDF resmi setelah seluruh nilai diverifikasi dan disahkan oleh Ketua PKBM."
                        />
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            {publishedReports.map((rep) => (
                                <div
                                    key={rep.id}
                                    className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-mono text-xs font-bold text-[#14533D]">
                                                {rep.report_number}
                                            </p>
                                            <h3 className="mt-0.5 text-sm font-bold text-slate-900">
                                                {rep.semester_label}
                                            </h3>
                                            <p className="text-xs text-slate-600">
                                                {rep.study_group_name} &bull; {rep.level_name}
                                            </p>
                                        </div>
                                        <Badge tone="success">Terbit Resmi</Badge>
                                    </div>

                                    <div className="grid grid-cols-3 gap-2 rounded-lg bg-white p-2.5 text-center border border-slate-200/80 text-xs">
                                        <div>
                                            <p className="text-slate-500">Rata-Rata</p>
                                            <p className="font-mono font-bold text-slate-900 tabular-nums">
                                                {rep.average_score.toFixed(2)}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-slate-500">SKK Tuntas</p>
                                            <p className="font-mono font-bold text-[#14533D] tabular-nums">
                                                {rep.total_skk_earned}/{rep.total_skk_load}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-slate-500">Tanggal</p>
                                            <p className="font-medium text-slate-800">
                                                {formatTanggal(rep.issued_date)}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="text-xs text-slate-700 space-y-1">
                                        <p>
                                            <strong>Keputusan:</strong>{' '}
                                            {labelKeputusanRapor(rep.promotion_decision)}
                                        </p>
                                        {rep.homeroom_notes && (
                                            <p className="text-slate-600 italic">
                                                &ldquo;{rep.homeroom_notes}&rdquo;
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
                                        {rep.verification_code && rep.verification_url ? (
                                            <a
                                                href={rep.verification_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex items-center gap-1 font-mono text-xs text-[#14533D] hover:underline"
                                            >
                                                <QrCode className="h-3.5 w-3.5" aria-hidden="true" />
                                                {rep.verification_code}
                                            </a>
                                        ) : (
                                            <span />
                                        )}
                                        <Button asChild size="sm">
                                            <a href={rep.pdf_url} target="_blank" rel="noreferrer">
                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                Unduh e-Rapor PDF
                                            </a>
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                {/* Subject Assessments Breakdown */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">
                            Rincian Nilai Mata Pelajaran &amp; Ketuntasan SKK
                        </h2>
                    </div>

                    {subjectAssessments.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Nilai Mata Pelajaran Belum Tersedia"
                                description="Tutor sedang melakukan proses penilaian formatif dan sumatif. Rincian nilai akan muncul otomatis begitu disimpan oleh Tutor."
                            />
                        </div>
                    ) : (
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Rincian nilai mata pelajaran Warga Belajar"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[820px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-3">Mata Pelajaran</th>
                                        <th className="px-3 py-3 text-center">Formatif</th>
                                        <th className="px-3 py-3 text-center">Sumatif</th>
                                        <th className="px-3 py-3 text-center">Praktik</th>
                                        <th className="px-3 py-3 text-center">Nilai Akhir</th>
                                        <th className="px-3 py-3 text-center">SKK</th>
                                        <th className="px-4 py-3">Deskripsi Capaian Kompetensi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {subjectAssessments.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-slate-900">{item.subject_name}</p>
                                                <p className="text-xs text-slate-500">
                                                    {item.subject_code} &bull;{' '}
                                                    {labelKategoriMapel(item.subject_category)} &bull; {item.tutor_name}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {item.formative_score !== null ? item.formative_score.toFixed(1) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {item.summative_score !== null ? item.summative_score.toFixed(1) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {item.practical_score !== null ? item.practical_score.toFixed(1) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <p className="font-mono font-bold text-slate-900 tabular-nums">
                                                    {item.final_score.toFixed(2)}
                                                </p>
                                                <Badge tone={tonePredikat(item.predicate)}>
                                                    Predikat {item.predicate}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                {item.is_skk_achieved ? (
                                                    <Badge tone="success">
                                                        <CheckCircle2 className="h-3 w-3" aria-hidden="true" />
                                                        +{item.skk_earned} SKK
                                                    </Badge>
                                                ) : (
                                                    <Badge tone="danger">Belum Tuntas</Badge>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-xs leading-relaxed text-slate-700 max-w-md">
                                                {item.competency_description}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>

                {/* UPK Exam Scores (if any) */}
                {upkRecords.length > 0 && (
                    <Card className="overflow-hidden">
                        <div className="border-b border-slate-200 px-5 py-4">
                            <h2 className="text-base font-bold text-slate-900">
                                Hasil Ujian Pendidikan Kesetaraan (UPK)
                            </h2>
                        </div>
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Hasil Ujian Pendidikan Kesetaraan"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[640px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-2.5">Mata Pelajaran</th>
                                        <th className="px-3 py-2.5">No. Peserta</th>
                                        <th className="px-3 py-2.5 text-center">Tulis</th>
                                        <th className="px-3 py-2.5 text-center">Praktik</th>
                                        <th className="px-3 py-2.5 text-center">Akhir UPK</th>
                                        <th className="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {upkRecords.map((u) => (
                                        <tr key={u.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-slate-900">{u.subject_name}</p>
                                                <p className="text-xs text-slate-500">
                                                    {u.subject_code} &bull; {u.academic_year_name}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 font-mono text-xs text-slate-600">
                                                {u.exam_number || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {u.written_score !== null ? u.written_score.toFixed(2) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {u.practical_score !== null ? u.practical_score.toFixed(2) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono font-bold text-[#14533D] tabular-nums">
                                                {u.final_upk_score.toFixed(2)}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Badge tone={u.is_passed ? 'success' : 'danger'}>
                                                    {u.is_passed ? 'Lulus' : 'Remedial'}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}
            </div>
        </BelajarLayout>
    );
}
