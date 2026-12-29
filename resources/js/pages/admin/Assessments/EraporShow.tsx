import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Ban,
    CheckCircle2,
    ExternalLink,
    FileDown,
    QrCode,
    Send,
} from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelKategoriMapel,
    labelKeputusanRapor,
    labelStatusRapor,
    tonePredikat,
    toneStatusRapor,
} from '@/lib/utils';

interface AssessmentDetail {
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

interface Props {
    report: {
        id: number;
        report_number: string;
        status: string;
        student_name: string;
        nis_local: string;
        nisn: string | null;
        program_name: string;
        equivalency_label: string;
        program_skk_target: number;
        academic_year_name: string;
        semester_name: string;
        study_group_name: string;
        homeroom_tutor_name: string;
        level_name: string;
        phase_code: string;
        average_score: number;
        total_skk_load: number;
        total_skk_earned: number;
        cumulative_skk_earned: number;
        present_days: number;
        excused_days: number;
        sick_days: number;
        absent_days: number;
        homeroom_notes: string;
        promotion_decision: string;
        issued_date: string;
        published_at: string | null;
        publisher_name: string | null;
        verification: {
            verification_code: string;
            status: string;
            revoked_reason: string | null;
            scan_count: number;
            url: string;
        } | null;
        pdf_url: string;
    };
    assessments: AssessmentDetail[];
    canPublish: boolean;
}

export default function EraporShow({ report, assessments, canPublish }: Props) {
    const [revokeDialogOpen, setRevokeDialogOpen] = useState(false);

    const publishForm = useForm({
        homeroom_notes: report.homeroom_notes,
        promotion_decision: report.promotion_decision,
        issued_date: report.issued_date,
    });

    const revokeForm = useForm({
        revoked_reason: '',
    });

    const handlePublish = (e: React.FormEvent): void => {
        e.preventDefault();
        publishForm.post(`/admin/penilaian-rapor/${report.id}/terbitkan`, {
            preserveScroll: true,
        });
    };

    const handleRevoke = (e: React.FormEvent): void => {
        e.preventDefault();
        revokeForm.post(`/admin/penilaian-rapor/${report.id}/cabut`, {
            preserveScroll: true,
            onSuccess: () => {
                setRevokeDialogOpen(false);
                revokeForm.reset();
            },
        });
    };

    return (
        <AdminLayout>
            <SeoHead title={`Detail e-Rapor ${report.report_number} — ${report.student_name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/penilaian-rapor"
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533D] hover:underline"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                            Kembali ke Daftar e-Rapor
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-2.5">
                            <h1 className="text-2xl font-bold text-slate-900">{report.student_name}</h1>
                            <Badge tone={toneStatusRapor(report.status)}>
                                {labelStatusRapor(report.status)}
                            </Badge>
                        </div>
                        <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                            Nomor Rapor: {report.report_number} &bull; NIS {report.nis_local}
                            {report.nisn ? ` • NISN ${report.nisn}` : ''}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm">
                            <a href={report.pdf_url} target="_blank" rel="noreferrer">
                                <FileDown className="h-4 w-4" aria-hidden="true" />
                                Unduh e-Rapor PDF
                            </a>
                        </Button>
                        {report.verification && (
                            <Button asChild variant="outline" size="sm">
                                <a href={report.verification.url} target="_blank" rel="noreferrer">
                                    <QrCode className="h-4 w-4" aria-hidden="true" />
                                    Cek QR ({report.verification.verification_code})
                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                </a>
                            </Button>
                        )}
                        {canPublish && report.status === 'terbit' && (
                            <Button
                                type="button"
                                variant="danger"
                                size="sm"
                                onClick={() => setRevokeDialogOpen(true)}
                            >
                                <Ban className="h-4 w-4" aria-hidden="true" />
                                Cabut e-Rapor
                            </Button>
                        )}
                    </div>
                </div>

                {/* Metadata & Attendance Cards */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-5 lg:col-span-7">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">
                            Identitas Akademik &amp; Capaian SKK
                        </h2>
                        <dl className="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                            <div>
                                <dt className="text-xs text-slate-500">Program</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">{report.program_name}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Rombel / Fase</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">
                                    {report.study_group_name} ({report.level_name})
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Periode</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">
                                    {report.academic_year_name} — {report.semester_name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Wali Rombel</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">{report.homeroom_tutor_name}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Rata-Rata Nilai</dt>
                                <dd className="mt-0.5 font-mono text-lg font-bold text-[#14533D] tabular-nums">
                                    {report.average_score.toFixed(2)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">SKK Tuntas</dt>
                                <dd className="mt-0.5 font-mono text-sm font-bold text-slate-900 tabular-nums">
                                    {report.total_skk_earned}/{report.total_skk_load} SKK (Kumulatif:{' '}
                                    {report.cumulative_skk_earned}/{report.program_skk_target})
                                </dd>
                            </div>
                        </dl>
                    </Card>

                    <Card className="p-5 lg:col-span-5 space-y-4">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">
                            Rekap Kehadiran &amp; Verifikasi QR
                        </h2>
                        <div className="grid grid-cols-4 gap-2 text-center">
                            <div className="rounded-lg bg-emerald-50 p-2.5">
                                <p className="text-[11px] font-medium text-emerald-700">Hadir</p>
                                <p className="font-mono text-lg font-bold text-emerald-900 tabular-nums">
                                    {report.present_days}
                                </p>
                            </div>
                            <div className="rounded-lg bg-blue-50 p-2.5">
                                <p className="text-[11px] font-medium text-blue-700">Izin</p>
                                <p className="font-mono text-lg font-bold text-blue-900 tabular-nums">
                                    {report.excused_days}
                                </p>
                            </div>
                            <div className="rounded-lg bg-amber-50 p-2.5">
                                <p className="text-[11px] font-medium text-amber-700">Sakit</p>
                                <p className="font-mono text-lg font-bold text-amber-900 tabular-nums">
                                    {report.sick_days}
                                </p>
                            </div>
                            <div className="rounded-lg bg-red-50 p-2.5">
                                <p className="text-[11px] font-medium text-red-700">Alfa</p>
                                <p className="font-mono text-lg font-bold text-red-900 tabular-nums">
                                    {report.absent_days}
                                </p>
                            </div>
                        </div>

                        {report.verification ? (
                            <div className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs space-y-1">
                                <p className="font-semibold text-slate-800">
                                    Kode QR Publik:{' '}
                                    <span className="font-mono text-[#14533D]">
                                        {report.verification.verification_code}
                                    </span>
                                </p>
                                <p className="text-slate-600">
                                    Status QR: <strong>{report.verification.status}</strong> &bull; Dipindai{' '}
                                    {report.verification.scan_count} kali
                                </p>
                                {report.published_at && (
                                    <p className="text-slate-500">
                                        Diterbitkan {formatTanggal(report.published_at, true)} WIB oleh{' '}
                                        {report.publisher_name ?? '-'}
                                    </p>
                                )}
                                {report.verification.revoked_reason && (
                                    <p className="text-red-700 font-medium">
                                        Alasan Pencabutan: {report.verification.revoked_reason}
                                    </p>
                                )}
                            </div>
                        ) : (
                            <p className="text-xs text-slate-500">
                                QR Verifikasi Publik akan otomatis dibuat ketika e-Rapor ini diterbitkan resmi.
                            </p>
                        )}
                    </Card>
                </div>

                {/* Subject Scores Breakdown */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">
                            Rincian Nilai Mata Pelajaran &amp; Capaian Kompetensi
                        </h2>
                    </div>
                    <div
                        tabIndex={0}
                        role="region"
                        aria-label="Rincian nilai mata pelajaran pada e-Rapor"
                        className="table-scroll-region"
                    >
                        <table className="w-full min-w-[860px] text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Mata Pelajaran</th>
                                    <th className="px-3 py-3 text-center">SKK</th>
                                    <th className="px-3 py-3 text-center">Formatif</th>
                                    <th className="px-3 py-3 text-center">Sumatif</th>
                                    <th className="px-3 py-3 text-center">Praktik</th>
                                    <th className="px-3 py-3 text-center">Akhir</th>
                                    <th className="px-3 py-3 text-center">Ketuntasan</th>
                                    <th className="px-4 py-3">Deskripsi Capaian</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {assessments.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-8 text-center text-sm text-slate-500">
                                            Belum ada nilai mata pelajaran tercatat pada semester ini.
                                        </td>
                                    </tr>
                                ) : (
                                    assessments.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-slate-900">{item.subject_name}</p>
                                                <p className="text-xs text-slate-500">
                                                    {item.subject_code} &bull; {labelKategoriMapel(item.subject_category)}{' '}
                                                    &bull; {item.tutor_name}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {item.skk_weight}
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
                                                <Badge tone={tonePredikat(item.predicate)}>{item.predicate}</Badge>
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
                                            <td className="px-4 py-3 text-xs leading-relaxed text-slate-700 max-w-sm">
                                                {item.competency_description}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>

                {/* Publish / Update Panel */}
                {canPublish && (
                    <Card className="p-6">
                        <h2 className="text-base font-bold text-slate-900">
                            {report.status === 'terbit'
                                ? 'Pembaruan & Penerbitan Ulang e-Rapor'
                                : 'Pengesahan & Penerbitan e-Rapor Resmi'}
                        </h2>
                        <p className="mt-1 text-xs text-slate-600">
                            Menekan tombol terbitkan akan mengunci snapshot angka SKK/nilai terbaru, membuat atau
                            memperbarui QR Verifikasi Publik, serta menampilkannya di Portal Warga Belajar.
                        </p>
                        <form onSubmit={handlePublish} className="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="promotion_decision">Keputusan / Catatan Semester</FieldLabel>
                                <SelectNative
                                    id="promotion_decision"
                                    value={publishForm.data.promotion_decision}
                                    onChange={(e) => publishForm.setData('promotion_decision', e.target.value)}
                                >
                                    <option value="lanjut_semester">
                                        {labelKeputusanRapor('lanjut_semester')}
                                    </option>
                                    <option value="naik_fase">{labelKeputusanRapor('naik_fase')}</option>
                                    <option value="lulus">{labelKeputusanRapor('lulus')}</option>
                                    <option value="belum_tuntas">{labelKeputusanRapor('belum_tuntas')}</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="issued_date" required>
                                    Tanggal Titimangsa Rapor
                                </FieldLabel>
                                <Input
                                    id="issued_date"
                                    type="date"
                                    required
                                    value={publishForm.data.issued_date}
                                    onChange={(e) => publishForm.setData('issued_date', e.target.value)}
                                />
                            </div>
                            <div className="md:col-span-2">
                                <FieldLabel htmlFor="homeroom_notes">Catatan Wali Rombel</FieldLabel>
                                <Textarea
                                    id="homeroom_notes"
                                    rows={3}
                                    value={publishForm.data.homeroom_notes}
                                    onChange={(e) => publishForm.setData('homeroom_notes', e.target.value)}
                                />
                            </div>
                            <div className="md:col-span-2 flex justify-end">
                                <Button type="submit" disabled={publishForm.processing}>
                                    <Send className="h-4 w-4" aria-hidden="true" />
                                    {publishForm.processing
                                        ? 'Menerbitkan...'
                                        : report.status === 'terbit'
                                          ? 'Perbarui & Terbitkan Ulang e-Rapor'
                                          : 'Terbitkan e-Rapor Resmi & Buat QR'}
                                </Button>
                            </div>
                        </form>
                    </Card>
                )}
            </div>

            {/* Revoke Confirmation Dialog */}
            <Dialog open={revokeDialogOpen} onOpenChange={setRevokeDialogOpen}>
                <DialogContent
                    title={`Cabut Keabsahan e-Rapor ${report.report_number}`}
                    description="Mencabut e-Rapor akan langsung mengubah status verifikasi QR publik menjadi Dicabut dan menyembunyikannya dari portal Warga Belajar hingga diterbitkan ulang."
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={handleRevoke} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="revoked_reason" required>
                                Alasan Pencabutan Resmi
                            </FieldLabel>
                            <Textarea
                                id="revoked_reason"
                                required
                                rows={3}
                                placeholder="Contoh: Koreksi nilai Sumatif mata pelajaran Bahasa Inggris berdasarkan berita acara rapat tutor."
                                value={revokeForm.data.revoked_reason}
                                onChange={(e) => revokeForm.setData('revoked_reason', e.target.value)}
                            />
                            <FieldError message={revokeForm.errors.revoked_reason} />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setRevokeDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" variant="danger" disabled={revokeForm.processing}>
                                <Ban className="h-4 w-4" aria-hidden="true" />
                                {revokeForm.processing ? 'Mencabut...' : 'Ya, Cabut e-Rapor'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
