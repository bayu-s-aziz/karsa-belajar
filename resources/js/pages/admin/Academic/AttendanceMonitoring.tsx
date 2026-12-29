import { router } from '@inertiajs/react';
import { AlertTriangle, BookOpen, Clock, Search, Users } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelModusBelajar } from '@/lib/utils';
import type { Paginated } from '@/types';

interface JournalRow {
    id: number;
    meeting_number: number;
    session_date: string;
    learning_mode: string;
    duration_hours: number;
    topic: string;
    activity_summary: string;
    obstacles_notes: string | null;
    study_group_name: string;
    subject_name: string;
    tutor_name: string;
    present_count: number;
    excused_count: number;
    sick_count: number;
    absent_count: number;
}

interface MonitoringProps {
    summary: {
        total_sessions: number;
        total_realized_hours: number;
        attendance_rate: number;
        present_count: number;
        excused_count: number;
        sick_count: number;
        absent_count: number;
    };
    journals: Paginated<JournalRow>;
    tutorRecap: Array<{
        tutor_id: number | null;
        employee_number: string;
        tutor_name: string;
        sessions_count: number;
        tatap_muka_count: number;
        tutorial_count: number;
        mandiri_count: number;
        realized_hours: number;
    }>;
    atRiskStudents: Array<{
        student_id: number;
        nis_local: string;
        full_name: string;
        study_group_name: string;
        alfa_count: number;
    }>;
    semesters: Array<{ id: number; label: string; is_active: boolean }>;
    studyGroups: Array<{ id: number; name: string; code: string }>;
    tutors: Array<{ id: number; display_name: string }>;
    filters: {
        semester_id: string | number;
        study_group_id: string | number;
        tutor_id: string | number;
        modus: string;
    };
}

export default function AdminAttendanceMonitoring({
    summary,
    journals,
    tutorRecap,
    atRiskStudents,
    semesters,
    studyGroups,
    tutors,
    filters,
}: MonitoringProps) {
    const [semesterId, setSemesterId] = useState(String(filters.semester_id || ''));
    const [studyGroupId, setStudyGroupId] = useState(String(filters.study_group_id || ''));
    const [tutorId, setTutorId] = useState(String(filters.tutor_id || ''));
    const [modus, setModus] = useState(filters.modus);

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/akademik/presensi-jurnal',
            {
                semester_id: semesterId || undefined,
                study_group_id: studyGroupId || undefined,
                tutor_id: tutorId || undefined,
                modus: modus || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <SeoHead title="Monitoring Presensi & Jurnal Mengajar" />

            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Monitoring Presensi WB &amp; Jurnal Mengajar Tutor</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Pantau keterlaksanaan pertemuan di semua modus belajar, rekap realisasi jam mengajar Tutor untuk dasar evaluasi/honorarium, dan deteksi dini ketidakhadiran WB.
                    </p>
                </div>

                {/* KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <BookOpen className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Pertemuan Tercatat
                        </div>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.total_sessions}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <Clock className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Realisasi Jam Mengajar
                        </div>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.total_realized_hours} jam
                        </p>
                    </Card>
                    <Card className="p-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <Users className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Rata-Rata Kehadiran WB
                        </div>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.attendance_rate}%
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-500 tabular-nums">
                            H: {summary.present_count} &bull; I: {summary.excused_count} &bull; S: {summary.sick_count} &bull; A: {summary.absent_count}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <AlertTriangle className="h-4 w-4 text-[#B85D19]" aria-hidden="true" />
                            WB Perlu Pendampingan (Alfa &ge; 2)
                        </div>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-[#B85D19] tabular-nums">
                            {atRiskStudents.length}
                        </p>
                    </Card>
                </div>

                {/* Filters */}
                <Card className="p-5">
                    <search aria-label="Filter Monitoring Presensi dan Jurnal">
                        <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-3">
                                <SelectNative value={semesterId} onChange={(e) => setSemesterId(e.target.value)} aria-label="Semester">
                                    {semesters.map((s) => (
                                        <option key={s.id} value={s.id}>{s.label}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-3">
                                <SelectNative value={studyGroupId} onChange={(e) => setStudyGroupId(e.target.value)} aria-label="Rombel">
                                    <option value="">Semua Rombel</option>
                                    {studyGroups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-3">
                                <SelectNative value={tutorId} onChange={(e) => setTutorId(e.target.value)} aria-label="Tutor">
                                    <option value="">Semua Tutor</option>
                                    {tutors.map((t) => (
                                        <option key={t.id} value={t.id}>{t.display_name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative value={modus} onChange={(e) => setModus(e.target.value)} aria-label="Modus">
                                    <option value="">Semua Modus</option>
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="mandiri">Mandiri / Daring</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-1">
                                <Button type="submit" className="w-full" aria-label="Terapkan filter">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                </Button>
                            </div>
                        </form>
                    </search>
                </Card>

                {/* Tutor Hours Recap + At Risk Students */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-5 lg:col-span-8 space-y-3">
                        <h2 className="text-base font-bold text-slate-900">Rekap Realisasi Jam Mengajar Tutor</h2>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th className="px-3 py-2.5">Tutor</th>
                                        <th className="px-3 py-2.5 text-right">Pertemuan</th>
                                        <th className="px-3 py-2.5 text-right">TM / Tut / Mdr</th>
                                        <th className="px-3 py-2.5 text-right">Realisasi Jam</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {tutorRecap.length === 0 ? (
                                        <tr>
                                            <td colSpan={4} className="px-3 py-6 text-center text-sm text-slate-500">
                                                Belum ada jurnal pertemuan tercatat pada filter ini.
                                            </td>
                                        </tr>
                                    ) : (
                                        tutorRecap.map((row) => (
                                            <tr key={row.employee_number}>
                                                <td className="px-3 py-2.5">
                                                    <p className="font-semibold text-slate-900">{row.tutor_name}</p>
                                                    <p className="font-mono text-xs text-slate-500">{row.employee_number}</p>
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-mono text-xs font-semibold tabular-nums">
                                                    {row.sessions_count} sesi
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-mono text-xs text-slate-600 tabular-nums">
                                                    {row.tatap_muka_count} / {row.tutorial_count} / {row.mandiri_count}
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-mono font-bold text-[#14533D] tabular-nums">
                                                    {row.realized_hours} jam
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </Card>

                    <Card className="p-5 lg:col-span-4 space-y-3">
                        <h2 className="text-base font-bold text-slate-900">WB Perlu Pendampingan Wali Rombel</h2>
                        {atRiskStudents.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                Tidak ada Warga Belajar dengan ketidakhadiran tanpa keterangan (Alfa) &ge; 2 pertemuan.
                            </p>
                        ) : (
                            <ul className="divide-y divide-slate-100 text-sm">
                                {atRiskStudents.map((st) => (
                                    <li key={st.student_id} className="flex items-center justify-between gap-2 py-2.5">
                                        <div>
                                            <p className="font-semibold text-slate-900">{st.full_name}</p>
                                            <p className="text-xs text-slate-500">
                                                {st.nis_local} &bull; {st.study_group_name}
                                            </p>
                                        </div>
                                        <Badge tone="danger">{st.alfa_count} Alfa</Badge>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </div>

                {/* Recent Teaching Journals */}
                <Card className="p-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">Log Jurnal Pertemuan Terbaru</h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Tanggal &amp; Pertemuan</th>
                                    <th className="px-3 py-3">Kelas &amp; Tutor</th>
                                    <th className="px-3 py-3">Topik &amp; Ringkasan</th>
                                    <th className="px-3 py-3">Modus / Jam</th>
                                    <th className="px-3 py-3 text-right">Presensi (H/I/S/A)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {journals.data.map((j) => (
                                    <tr key={j.id}>
                                        <td className="px-3 py-3 align-top whitespace-nowrap">
                                            <p className="font-semibold text-slate-900">{formatTanggal(j.session_date)}</p>
                                            <p className="font-mono text-xs text-[#14533D]">Pertemuan #{j.meeting_number}</p>
                                        </td>
                                        <td className="px-3 py-3 align-top">
                                            <p className="font-semibold text-slate-900">{j.subject_name}</p>
                                            <p className="text-xs text-slate-600">{j.study_group_name}</p>
                                            <p className="text-[11px] text-slate-500">{j.tutor_name}</p>
                                        </td>
                                        <td className="px-3 py-3 align-top max-w-md">
                                            <p className="font-medium text-slate-900">{j.topic}</p>
                                            <p className="mt-0.5 text-xs text-slate-600 line-clamp-2">{j.activity_summary}</p>
                                        </td>
                                        <td className="px-3 py-3 align-top whitespace-nowrap">
                                            <Badge tone="neutral">{labelModusBelajar(j.learning_mode)}</Badge>
                                            <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                                                {j.duration_hours} jam
                                            </p>
                                        </td>
                                        <td className="px-3 py-3 align-top text-right font-mono text-xs tabular-nums">
                                            <span className="font-bold text-emerald-700">{j.present_count}</span> /{' '}
                                            <span className="text-blue-700">{j.excused_count}</span> /{' '}
                                            <span className="text-amber-700">{j.sick_count}</span> /{' '}
                                            <span className="font-bold text-red-700">{j.absent_count}</span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <PaginationNav data={journals} />
                </Card>
            </div>
        </AdminLayout>
    );
}
