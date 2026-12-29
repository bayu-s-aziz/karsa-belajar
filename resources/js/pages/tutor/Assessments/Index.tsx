import { Link, useForm } from '@inertiajs/react';
import { Award, BookOpenCheck, CheckCircle2, FileDown, Lock, Save, Users } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import {
    labelKategoriMapel,
    labelStatusRapor,
    toneStatusRapor,
} from '@/lib/utils';

interface AssignmentItem {
    id: number;
    study_group_id: number;
    study_group_name: string;
    study_group_code: string;
    program_name: string;
    level_name: string;
    subject_code: string;
    subject_name: string;
    subject_category: string;
    skk_weight: number;
    students_count: number;
    graded_count: number;
    skk_achieved_count: number;
    locked_count: number;
    average_score: number | null;
    gradebook_url: string;
}

interface HomeroomStudentReport {
    student_id: number;
    nis_local: string;
    full_name: string;
    report_id: number | null;
    report_number: string | null;
    status: string;
    average_score: number | null;
    total_skk_earned: number;
    total_skk_load: number;
    homeroom_notes: string;
    promotion_decision: string;
    verification_code: string | null;
    pdf_url: string | null;
}

interface HomeroomGroup {
    id: number;
    code: string;
    name: string;
    program_name: string;
    level_name: string;
    save_url: string;
    students: HomeroomStudentReport[];
}

interface Props {
    activeSemester: {
        id: number;
        label: string;
    } | null;
    teachingAssignments: AssignmentItem[];
    homeroomGroups: HomeroomGroup[];
}

function HomeroomNotesCard({
    group,
    semesterId,
}: {
    group: HomeroomGroup;
    semesterId: number | null;
}) {
    const form = useForm({
        semester_id: semesterId,
        rows: group.students.map((st) => ({
            student_id: st.student_id,
            homeroom_notes: st.homeroom_notes,
            promotion_decision: st.promotion_decision,
        })),
    });

    const updateRow = (
        index: number,
        field: 'homeroom_notes' | 'promotion_decision',
        value: string,
    ): void => {
        const next = form.data.rows.map((row, idx) =>
            idx === index ? { ...row, [field]: value } : row,
        );
        form.setData('rows', next);
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post(group.save_url, { preserveScroll: true });
    };

    return (
        <Card className="p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge tone="primary">{group.code}</Badge>
                        <span className="text-xs text-slate-500">
                            {group.program_name} &bull; {group.level_name}
                        </span>
                    </div>
                    <h3 className="mt-1.5 text-base font-bold text-slate-900">
                        Catatan Wali Rombel — {group.name}
                    </h3>
                    <p className="text-xs text-slate-600">
                        Menyimpan catatan akan sekaligus mengompilasi draft e-Rapor dari nilai &amp; presensi terbaru.
                    </p>
                </div>
                <Button
                    type="button"
                    size="sm"
                    disabled={form.processing || group.students.length === 0}
                    onClick={() => form.post(group.save_url, { preserveScroll: true })}
                >
                    <Save className="h-4 w-4" aria-hidden="true" />
                    {form.processing ? 'Menyimpan...' : 'Simpan Catatan & Kompilasi Draft'}
                </Button>
            </div>

            {group.students.length === 0 ? (
                <p className="text-sm text-slate-500">Belum ada Warga Belajar aktif di rombel ini.</p>
            ) : (
                <form onSubmit={handleSubmit} className="space-y-3">
                    <div
                        tabIndex={0}
                        role="region"
                        aria-label={`Catatan wali rombel ${group.name}`}
                        className="table-scroll-region"
                    >
                        <table className="w-full min-w-[780px] text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-3 py-2.5">Warga Belajar</th>
                                    <th className="px-3 py-2.5">Capaian</th>
                                    <th className="px-3 py-2.5">Rekomendasi Semester</th>
                                    <th className="px-3 py-2.5">Catatan Wali Rombel</th>
                                    <th className="px-3 py-2.5 text-right">e-Rapor</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {group.students.map((st, idx) => {
                                    const row = form.data.rows[idx];
                                    const locked = st.status === 'terbit' || st.status === 'dicabut';

                                    return (
                                        <tr key={st.student_id} className="align-top">
                                            <td className="px-3 py-3">
                                                <p className="font-semibold text-slate-900">{st.full_name}</p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    NIS {st.nis_local}
                                                </p>
                                                <div className="mt-1">
                                                    <Badge tone={toneStatusRapor(st.status)}>
                                                        {labelStatusRapor(st.status)}
                                                    </Badge>
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-xs tabular-nums">
                                                <p className="font-mono font-bold text-slate-900">
                                                    Rata-rata:{' '}
                                                    {st.average_score !== null ? st.average_score.toFixed(2) : '-'}
                                                </p>
                                                <p className="mt-0.5 text-slate-600">
                                                    SKK: {st.total_skk_earned}/{st.total_skk_load}
                                                </p>
                                                {st.report_number && (
                                                    <p className="mt-0.5 font-mono text-[11px] text-slate-400">
                                                        {st.report_number}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 w-52">
                                                <SelectNative
                                                    aria-label={`Rekomendasi semester ${st.full_name}`}
                                                    value={row?.promotion_decision ?? 'lanjut_semester'}
                                                    disabled={locked}
                                                    onChange={(e) =>
                                                        updateRow(idx, 'promotion_decision', e.target.value)
                                                    }
                                                >
                                                    <option value="lanjut_semester">Lanjut Semester</option>
                                                    <option value="naik_fase">Naik Tingkatan / Fase</option>
                                                    <option value="lulus">Rekomendasi Lulus</option>
                                                    <option value="belum_tuntas">Pendampingan SKK</option>
                                                </SelectNative>
                                            </td>
                                            <td className="px-3 py-3 min-w-[240px]">
                                                <Textarea
                                                    aria-label={`Catatan wali rombel untuk ${st.full_name}`}
                                                    rows={2}
                                                    className="min-h-16 text-xs"
                                                    disabled={locked}
                                                    value={row?.homeroom_notes ?? ''}
                                                    onChange={(e) =>
                                                        updateRow(idx, 'homeroom_notes', e.target.value)
                                                    }
                                                    placeholder="Tuliskan apresiasi dan saran belajar bagi Warga Belajar..."
                                                />
                                                {locked && (
                                                    <p className="mt-1 text-[11px] text-slate-500">
                                                        e-Rapor sudah terbit resmi (terkunci untuk pengeditan wali).
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-right">
                                                {st.pdf_url ? (
                                                    <Button asChild variant="outline" size="sm">
                                                        <a href={st.pdf_url} target="_blank" rel="noreferrer">
                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                            PDF
                                                        </a>
                                                    </Button>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Simpan dulu</span>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </form>
            )}
        </Card>
    );
}

export default function TutorAssessmentsIndex({
    activeSemester,
    teachingAssignments,
    homeroomGroups,
}: Props) {
    const [activeTab, setActiveTab] = useState<'mapel' | 'wali'>('mapel');

    const totalExpected = teachingAssignments.reduce((acc, item) => acc + item.students_count, 0);
    const totalGraded = teachingAssignments.reduce((acc, item) => acc + item.graded_count, 0);
    const totalAchieved = teachingAssignments.reduce((acc, item) => acc + item.skk_achieved_count, 0);

    return (
        <TutorLayout>
            <SeoHead title="Penilaian SKK & Rapor — Workspace Tutor" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Penilaian SKK &amp; Persiapan e-Rapor</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Input nilai Formatif, Sumatif, dan Praktik per mata pelajaran, verifikasi ketuntasan SKK,
                            serta catatan Wali Rombel — {activeSemester?.label ?? 'Semester Aktif'}.
                        </p>
                    </div>
                </div>

                {/* KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Kelas Mata Pelajaran Diampu</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {teachingAssignments.length}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Nilai Warga Belajar Terisi</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {totalGraded} <span className="text-sm font-normal text-slate-400">/ {totalExpected}</span>
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Tuntas SKK (&ge; KKTP)</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-emerald-700 tabular-nums">
                            {totalAchieved}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Rombel Perwalian</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#B85D19] tabular-nums">
                            {homeroomGroups.length}
                        </p>
                    </Card>
                </div>

                {/* Accessible Tabs */}
                <div
                    role="tablist"
                    aria-label="Bagian penilaian tutor"
                    className="flex flex-nowrap gap-2 overflow-x-auto border-b border-slate-200"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-mapel"
                        aria-selected={activeTab === 'mapel'}
                        onClick={() => setActiveTab('mapel')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold transition-colors ${
                            activeTab === 'mapel'
                                ? 'text-[#14533D]'
                                : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Buku Nilai Mata Pelajaran ({teachingAssignments.length})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-wali"
                        aria-selected={activeTab === 'wali'}
                        onClick={() => setActiveTab('wali')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold transition-colors ${
                            activeTab === 'wali'
                                ? 'text-[#14533D]'
                                : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Catatan Wali Rombel &amp; Pratinjau e-Rapor ({homeroomGroups.length})
                    </button>
                </div>

                {activeTab === 'mapel' && (
                    <div role="tabpanel" aria-labelledby="tab-mapel">
                        {teachingAssignments.length === 0 ? (
                            <EmptyState
                                title="Belum Ada Penugasan Mengajar Aktif"
                                description="Anda belum memiliki penugasan mata pelajaran pada semester aktif. Hubungi Operator Dapodik apabila jadwal sudah ditetapkan."
                            />
                        ) : (
                            <Card className="overflow-hidden">
                                <div
                                    tabIndex={0}
                                    role="region"
                                    aria-label="Daftar buku nilai mata pelajaran ampu"
                                    className="table-scroll-region"
                                >
                                    <table className="w-full min-w-[780px] text-left text-sm">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                            <tr>
                                                <th className="px-4 py-3">Mata Pelajaran</th>
                                                <th className="px-4 py-3">Rombel &amp; Fase</th>
                                                <th className="px-4 py-3 text-center">Bobot SKK</th>
                                                <th className="px-4 py-3 text-center">Progres Dinilai</th>
                                                <th className="px-4 py-3 text-center">Rata-Rata</th>
                                                <th className="px-4 py-3 text-center">Tuntas SKK</th>
                                                <th className="px-4 py-3 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {teachingAssignments.map((item) => (
                                                <tr key={item.id} className="hover:bg-slate-50/70">
                                                    <td className="px-4 py-3.5">
                                                        <p className="font-semibold text-slate-900">
                                                            {item.subject_name}
                                                        </p>
                                                        <p className="text-xs text-slate-500">
                                                            {item.subject_code} &bull;{' '}
                                                            {labelKategoriMapel(item.subject_category)}
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3.5">
                                                        <p className="font-medium text-slate-900">
                                                            {item.study_group_name}
                                                        </p>
                                                        <p className="text-xs text-slate-500">
                                                            {item.program_name} &bull; {item.level_name}
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3.5 text-center font-mono text-xs font-bold tabular-nums">
                                                        {item.skk_weight} SKK
                                                    </td>
                                                    <td className="px-4 py-3.5 text-center font-mono text-xs tabular-nums">
                                                        <span className="font-semibold text-slate-900">
                                                            {item.graded_count}
                                                        </span>{' '}
                                                        / {item.students_count} WB
                                                        {item.locked_count > 0 && (
                                                            <div className="mt-1 flex justify-center">
                                                                <Badge tone="neutral">
                                                                    <Lock className="h-3 w-3" aria-hidden="true" />
                                                                    Terkunci
                                                                </Badge>
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3.5 text-center font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                                        {item.average_score !== null
                                                            ? item.average_score.toFixed(2)
                                                            : '-'}
                                                    </td>
                                                    <td className="px-4 py-3.5 text-center">
                                                        <Badge
                                                            tone={
                                                                item.skk_achieved_count > 0 ? 'success' : 'neutral'
                                                            }
                                                        >
                                                            <CheckCircle2 className="h-3 w-3" aria-hidden="true" />
                                                            {item.skk_achieved_count} WB
                                                        </Badge>
                                                    </td>
                                                    <td className="px-4 py-3.5 text-right">
                                                        <Button asChild size="sm">
                                                            <Link href={item.gradebook_url}>
                                                                <BookOpenCheck
                                                                    className="h-4 w-4"
                                                                    aria-hidden="true"
                                                                />
                                                                Buka Buku Nilai
                                                            </Link>
                                                        </Button>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </Card>
                        )}
                    </div>
                )}

                {activeTab === 'wali' && (
                    <div role="tabpanel" aria-labelledby="tab-wali" className="space-y-5">
                        {homeroomGroups.length === 0 ? (
                            <EmptyState
                                title="Bukan Wali Rombel Aktif"
                                description="Anda tidak ditugaskan sebagai Wali Rombel pada semester ini. Menu ini khusus untuk penulisan catatan semester dan pratinjau e-Rapor rombel perwalian."
                            />
                        ) : (
                            homeroomGroups.map((group) => (
                                <HomeroomNotesCard
                                    key={group.id}
                                    group={group}
                                    semesterId={activeSemester?.id ?? null}
                                />
                            ))
                        )}
                    </div>
                )}

                {/* Formula Reference Footer */}
                <Card className="bg-slate-50/80 p-4 text-xs text-slate-600">
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <Award className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Formula Penilaian Kesetaraan:
                        </span>
                        <span>
                            Dengan Praktik: 30% Formatif + 30% Sumatif + 40% Praktik &bull; Tanpa Praktik: 40% Formatif +
                            60% Sumatif
                        </span>
                        <span className="inline-flex items-center gap-1">
                            <Users className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                            Predikat: A (&ge;86), B (&ge;76), C (&ge;66), D (&lt;66)
                        </span>
                    </div>
                </Card>
            </div>
        </TutorLayout>
    );
}
