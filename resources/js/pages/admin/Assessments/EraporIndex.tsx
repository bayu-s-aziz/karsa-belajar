import { Link, router, useForm } from '@inertiajs/react';
import {
    Award,
    BookOpenCheck,
    CheckCheck,
    ExternalLink,
    Eye,
    FileDown,
    QrCode,
    RefreshCw,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    labelKategoriMapel,
    labelKeputusanRapor,
    labelStatusRapor,
    toneStatusRapor,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface ReadinessRow {
    id: number;
    code: string;
    name: string;
    program_name: string;
    level_name: string;
    homeroom_tutor_name: string;
    active_students_count: number;
    assignments_count: number;
    graded_cells: number;
    expected_cells: number;
    completion_rate: number;
    draft_reports_count: number;
    published_reports_count: number;
    total_reports_count: number;
}

interface ClassAssignmentItem {
    id: number;
    subject_code: string;
    subject_name: string;
    subject_category: string;
    tutor_name: string;
    skk_weight: number;
    graded_count: number;
    students_count: number;
    average_score: number | null;
    gradebook_url: string;
}

interface ReportRow {
    id: number;
    report_number: string;
    student_id: number;
    nis_local: string;
    student_name: string;
    program_name: string;
    study_group_name: string;
    level_name: string;
    average_score: number;
    total_skk_earned: number;
    total_skk_load: number;
    cumulative_skk_earned: number;
    promotion_decision: string | null;
    status: string;
    issued_date: string | null;
    published_at: string | null;
    publisher_name: string | null;
    verification_code: string | null;
    verification_url: string | null;
    show_url: string;
    pdf_url: string;
}

interface Props {
    summary: {
        total_reports: number;
        draft_count: number;
        published_count: number;
        revoked_count: number;
    };
    semesters: Array<{ id: number; label: string; is_active: boolean }>;
    studyGroupReadiness: ReadinessRow[];
    inspectedGroupName: string | null;
    classAssignments: ClassAssignmentItem[];
    reports: Paginated<ReportRow>;
    canPublish: boolean;
    canManageAssessments: boolean;
    filters: {
        semester_id: number | string;
        study_group_id: number | string;
        status: string;
    };
}

export default function EraporIndex({
    summary,
    semesters,
    studyGroupReadiness,
    inspectedGroupName,
    classAssignments,
    reports,
    canPublish,
    canManageAssessments,
    filters,
}: Props) {
    const [bulkTarget, setBulkTarget] = useState<ReadinessRow | null>(null);
    const bulkForm = useForm({
        semester_id: String(filters.semester_id),
        study_group_id: '',
        issued_date: new Date().toISOString().slice(0, 10),
    });

    const applyFilter = (key: 'semester_id' | 'study_group_id' | 'status', value: string): void => {
        router.get(
            '/admin/penilaian-rapor',
            {
                semester_id: key === 'semester_id' ? value : filters.semester_id,
                study_group_id: key === 'study_group_id' ? value : filters.study_group_id,
                status: key === 'status' ? value : filters.status,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleCompile = (studyGroupId: number): void => {
        router.post(
            '/admin/penilaian-rapor/kompilasi',
            {
                semester_id: filters.semester_id,
                study_group_id: studyGroupId,
            },
            { preserveScroll: true },
        );
    };

    const openBulkPublish = (group: ReadinessRow): void => {
        bulkForm.setData({
            semester_id: String(filters.semester_id),
            study_group_id: String(group.id),
            issued_date: new Date().toISOString().slice(0, 10),
        });
        setBulkTarget(group);
    };

    const confirmBulkPublish = (e: React.FormEvent): void => {
        e.preventDefault();
        bulkForm.post('/admin/penilaian-rapor/terbitkan-massal', {
            preserveScroll: true,
            onSuccess: () => setBulkTarget(null),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Penilaian SKK & e-Rapor Kesetaraan — Workspace Manajemen" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Penilaian SKK &amp; Penerbitan e-Rapor Kesetaraan
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pantau kelengkapan nilai mata pelajaran per rombel, kompilasi draft e-Rapor, serta terbitkan
                            dokumen rapor resmi lengkap dengan kode QR verifikasi publik.
                        </p>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href="/admin/kelulusan-upk">
                            <Award className="h-4 w-4" aria-hidden="true" />
                            UPK, Kenaikan Fase &amp; Kelulusan &rarr;
                        </Link>
                    </Button>
                </div>

                {/* Summary Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Total Dokumen e-Rapor</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.total_reports}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Draft Menunggu Terbit</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-amber-700 tabular-nums">
                            {summary.draft_count}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Terbit Resmi (QR Valid)</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.published_count}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Dicabut / Revisi</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-red-700 tabular-nums">
                            {summary.revoked_count}
                        </p>
                    </Card>
                </div>

                {/* Filters */}
                <Card className="p-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <div>
                            <FieldLabel htmlFor="filter-semester">Periode Semester</FieldLabel>
                            <SelectNative
                                id="filter-semester"
                                value={String(filters.semester_id)}
                                onChange={(e) => applyFilter('semester_id', e.target.value)}
                            >
                                {semesters.map((sem) => (
                                    <option key={sem.id} value={sem.id}>
                                        {sem.label} {sem.is_active ? '(Aktif)' : ''}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="filter-rombel">Rombongan Belajar</FieldLabel>
                            <SelectNative
                                id="filter-rombel"
                                value={String(filters.study_group_id)}
                                onChange={(e) => applyFilter('study_group_id', e.target.value)}
                            >
                                <option value="">Semua Rombel Aktif</option>
                                {studyGroupReadiness.map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {g.name} — {g.program_name} ({g.active_students_count} WB)
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="filter-status">Status e-Rapor</FieldLabel>
                            <SelectNative
                                id="filter-status"
                                value={filters.status}
                                onChange={(e) => applyFilter('status', e.target.value)}
                            >
                                <option value="">Semua Status</option>
                                <option value="draft">Draft</option>
                                <option value="terbit">Terbit Resmi</option>
                                <option value="dicabut">Dicabut</option>
                            </SelectNative>
                        </div>
                    </div>
                </Card>

                {/* Study Group Readiness Table */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">
                            Kesiapan Nilai &amp; Kompilasi e-Rapor per Rombel
                        </h2>
                        <p className="text-xs text-slate-500">
                            Kompilasi akan menyusun ulang rata-rata nilai, ketuntasan SKK, dan rekap presensi seluruh WB
                            aktif di rombel terpilih.
                        </p>
                    </div>
                    <div
                        tabIndex={0}
                        role="region"
                        aria-label="Kesiapan nilai per rombongan belajar"
                        className="table-scroll-region"
                    >
                        <table className="w-full min-w-[820px] text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Rombel &amp; Program</th>
                                    <th className="px-4 py-3">Wali Rombel</th>
                                    <th className="px-4 py-3">Kelengkapan Nilai Mapel</th>
                                    <th className="px-4 py-3 text-center">Draft / Terbit</th>
                                    <th className="px-4 py-3 text-right">Aksi Pengelola</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {studyGroupReadiness.map((g) => (
                                    <tr key={g.id} className="hover:bg-slate-50/70">
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{g.name}</p>
                                            <p className="text-xs text-slate-500">
                                                {g.program_name} &bull; {g.level_name} ({g.active_students_count} WB)
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-700">{g.homeroom_tutor_name}</td>
                                        <td className="px-4 py-3 w-56">
                                            <div className="flex items-center justify-between text-xs font-mono tabular-nums">
                                                <span className="font-semibold text-slate-900">
                                                    {g.completion_rate}%
                                                </span>
                                                <span className="text-slate-500">
                                                    {g.graded_cells}/{g.expected_cells} sel
                                                </span>
                                            </div>
                                            <div className="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                                <div
                                                    className="h-full rounded-full bg-[#14533D]"
                                                    style={{ width: `${g.completion_rate}%` }}
                                                />
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-center">
                                            <div className="flex justify-center gap-1.5">
                                                <Badge tone="warning">{g.draft_reports_count} Draft</Badge>
                                                <Badge tone="success">{g.published_reports_count} Terbit</Badge>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="flex flex-wrap justify-end gap-1.5">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => applyFilter('study_group_id', String(g.id))}
                                                >
                                                    Filter
                                                </Button>
                                                {canPublish && (
                                                    <>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => handleCompile(g.id)}
                                                        >
                                                            <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Kompilasi Draft
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            disabled={g.active_students_count === 0}
                                                            onClick={() => openBulkPublish(g)}
                                                        >
                                                            <CheckCheck className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Terbitkan Massal
                                                        </Button>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                {/* Subject Gradebooks for Inspected Study Group */}
                {classAssignments.length > 0 && (
                    <Card className="overflow-hidden">
                        <div className="border-b border-slate-200 px-5 py-4">
                            <h2 className="text-base font-bold text-slate-900">
                                Buku Nilai Mata Pelajaran — {inspectedGroupName}
                            </h2>
                            <p className="text-xs text-slate-500">
                                Operator Dapodik dan Ketua PKBM dapat memeriksa atau melengkapi nilai mata pelajaran secara
                                langsung apabila diperlukan.
                            </p>
                        </div>
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Daftar buku nilai mata pelajaran rombel terpilih"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[740px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-2.5">Mata Pelajaran</th>
                                        <th className="px-4 py-2.5">Tutor Pengampu</th>
                                        <th className="px-4 py-2.5 text-center">SKK</th>
                                        <th className="px-4 py-2.5 text-center">Terisi</th>
                                        <th className="px-4 py-2.5 text-center">Rata-Rata</th>
                                        <th className="px-4 py-2.5 text-right">Buku Nilai</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {classAssignments.map((a) => (
                                        <tr key={a.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-slate-900">{a.subject_name}</p>
                                                <p className="text-xs text-slate-500">
                                                    {a.subject_code} &bull; {labelKategoriMapel(a.subject_category)}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-slate-700">{a.tutor_name}</td>
                                            <td className="px-4 py-3 text-center font-mono text-xs font-semibold tabular-nums">
                                                {a.skk_weight}
                                            </td>
                                            <td className="px-4 py-3 text-center font-mono text-xs tabular-nums">
                                                {a.graded_count} / {a.students_count} WB
                                            </td>
                                            <td className="px-4 py-3 text-center font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                {a.average_score !== null ? a.average_score.toFixed(2) : '-'}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {canManageAssessments ? (
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={a.gradebook_url}>
                                                            <BookOpenCheck className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Kelola Nilai
                                                        </Link>
                                                    </Button>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Hanya baca</span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}

                {/* Reports List */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">Daftar Dokumen e-Rapor Warga Belajar</h2>
                    </div>

                    {reports.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum Ada Dokumen e-Rapor"
                                description="Klik tombol Kompilasi Draft pada salah satu rombel di atas setelah nilai mata pelajaran diinput."
                            />
                        </div>
                    ) : (
                        <>
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Daftar dokumen e-Rapor Warga Belajar"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[900px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Nomor Rapor</th>
                                            <th className="px-4 py-3">Warga Belajar</th>
                                            <th className="px-4 py-3">Rombel &amp; Fase</th>
                                            <th className="px-4 py-3 text-center">Rata-Rata</th>
                                            <th className="px-4 py-3 text-center">SKK Semester</th>
                                            <th className="px-4 py-3">Status &amp; QR</th>
                                            <th className="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {reports.data.map((r) => (
                                            <tr key={r.id} className="hover:bg-slate-50/70">
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                        {r.report_number}
                                                    </p>
                                                    <p className="text-[11px] text-slate-500">
                                                        {labelKeputusanRapor(r.promotion_decision)}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-slate-900">{r.student_name}</p>
                                                    <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                        NIS {r.nis_local}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-xs">
                                                    <p className="font-medium text-slate-800">{r.study_group_name}</p>
                                                    <p className="text-slate-500">
                                                        {r.program_name} &bull; {r.level_name}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-center font-mono font-bold text-slate-900 tabular-nums">
                                                    {r.average_score.toFixed(2)}
                                                </td>
                                                <td className="px-4 py-3 text-center font-mono text-xs tabular-nums">
                                                    <span className="font-bold text-[#14533D]">
                                                        {r.total_skk_earned}
                                                    </span>{' '}
                                                    / {r.total_skk_load} SKK
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="space-y-1">
                                                        <Badge tone={toneStatusRapor(r.status)}>
                                                            {labelStatusRapor(r.status)}
                                                        </Badge>
                                                        {r.verification_code && r.verification_url && (
                                                            <a
                                                                href={r.verification_url}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="flex items-center gap-1 font-mono text-[11px] text-[#14533D] hover:underline"
                                                            >
                                                                <QrCode className="h-3 w-3" aria-hidden="true" />
                                                                {r.verification_code}
                                                                <ExternalLink className="h-2.5 w-2.5" aria-hidden="true" />
                                                            </a>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <div className="flex justify-end gap-1.5">
                                                        <Button asChild variant="outline" size="sm">
                                                            <Link href={r.show_url}>
                                                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Detail
                                                            </Link>
                                                        </Button>
                                                        <Button asChild size="sm">
                                                            <a href={r.pdf_url} target="_blank" rel="noreferrer">
                                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                PDF
                                                            </a>
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <div className="px-5 pb-4">
                                <PaginationNav data={reports} />
                            </div>
                        </>
                    )}
                </Card>
            </div>

            {/* Bulk Publish Confirmation Dialog */}
            <Dialog open={bulkTarget !== null} onOpenChange={(open) => !open && setBulkTarget(null)}>
                <DialogContent
                    title={`Terbitkan Massal e-Rapor — ${bulkTarget?.name ?? ''}`}
                    description="Seluruh draft e-Rapor pada rombel ini akan diterbitkan resmi, didaftarkan ke halaman verifikasi QR publik, dan langsung dapat diunduh dari Portal Warga Belajar."
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={confirmBulkPublish} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="bulk-issued-date" required>
                                Tanggal Titimangsa Rapor
                            </FieldLabel>
                            <Input
                                id="bulk-issued-date"
                                type="date"
                                required
                                value={bulkForm.data.issued_date}
                                onChange={(e) => bulkForm.setData('issued_date', e.target.value)}
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setBulkTarget(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={bulkForm.processing}>
                                <CheckCheck className="h-4 w-4" aria-hidden="true" />
                                {bulkForm.processing ? 'Menerbitkan...' : 'Ya, Terbitkan Semua Draft'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
