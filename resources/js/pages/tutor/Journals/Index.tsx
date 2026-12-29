import { Link, router } from '@inertiajs/react';
import { Clock, Edit3, Plus } from 'lucide-react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelModusBelajar } from '@/lib/utils';
import type { Paginated } from '@/types';

interface JournalRow {
    id: number;
    teaching_assignment_id: number;
    meeting_number: number;
    session_date: string;
    starts_time: string | null;
    ends_time: string | null;
    learning_mode: string;
    duration_hours: number;
    topic: string;
    activity_summary: string;
    study_group_name: string;
    subject_name: string;
    present_count: number;
    excused_count: number;
    sick_count: number;
    absent_count: number;
}

export default function TutorJournalsIndex({
    activeSemesterLabel,
    assignments,
    journals,
    totalRealizedHours,
    filters,
}: {
    activeSemesterLabel: string | null;
    assignments: Array<{ id: number; label: string; study_group_name: string; subject_name: string }>;
    journals: Paginated<JournalRow>;
    totalRealizedHours: number;
    filters: { teaching_assignment_id: string | number };
}) {
    return (
        <TutorLayout>
            <SeoHead title="Presensi & Jurnal Mengajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Presensi WB &amp; Jurnal Mengajar</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Catatan materi pertemuan dan kehadiran Warga Belajar — ${activeSemesterLabel}.`
                                : 'Catatan pertemuan dan kehadiran Warga Belajar.'}
                        </p>
                    </div>
                    <Button asChild size="sm">
                        <Link
                            href={
                                filters.teaching_assignment_id
                                    ? `/tutor/jurnal/tambah?teaching_assignment_id=${filters.teaching_assignment_id}`
                                    : '/tutor/jurnal/tambah'
                            }
                        >
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Catat Pertemuan &amp; Presensi Baru
                        </Link>
                    </Button>
                </div>

                <Card className="p-5 space-y-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <search aria-label="Filter Jurnal Mengajar" className="w-full sm:w-96">
                            <SelectNative
                                aria-label="Pilih kelas ampu"
                                value={String(filters.teaching_assignment_id || '')}
                                onChange={(e) =>
                                    router.get(
                                        '/tutor/jurnal',
                                        { teaching_assignment_id: e.target.value || undefined },
                                        { preserveState: true, replace: true },
                                    )
                                }
                            >
                                <option value="">Semua Kelas Ampu ({assignments.length})</option>
                                {assignments.map((a) => (
                                    <option key={a.id} value={a.id}>{a.label}</option>
                                ))}
                            </SelectNative>
                        </search>

                        <div className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                            <Clock className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Total Realisasi Semester Ini:{' '}
                            <span className="font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                {totalRealizedHours} jam
                            </span>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Tanggal &amp; Pertemuan</th>
                                    <th className="px-3 py-3">Kelas &amp; Topik Materi</th>
                                    <th className="px-3 py-3">Modus &amp; Durasi</th>
                                    <th className="px-3 py-3 text-right">Presensi (H/I/S/A)</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {journals.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-3 py-8 text-center text-sm text-slate-500">
                                            Belum ada jurnal pertemuan tercatat. Klik &ldquo;Catat Pertemuan &amp; Presensi Baru&rdquo; untuk memulai.
                                        </td>
                                    </tr>
                                ) : (
                                    journals.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="px-3 py-3 align-top whitespace-nowrap">
                                                <p className="font-semibold text-slate-900">{formatTanggal(row.session_date)}</p>
                                                <p className="font-mono text-xs text-[#14533D]">
                                                    Pertemuan #{row.meeting_number}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top max-w-md">
                                                <p className="text-xs font-semibold text-slate-500">
                                                    {row.subject_name} &bull; {row.study_group_name}
                                                </p>
                                                <p className="mt-0.5 font-semibold text-slate-900">{row.topic}</p>
                                                <p className="mt-0.5 text-xs text-slate-600 line-clamp-2">
                                                    {row.activity_summary}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top whitespace-nowrap">
                                                <Badge tone="neutral">{labelModusBelajar(row.learning_mode)}</Badge>
                                                <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                                                    {row.duration_hours} jam
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right font-mono text-xs tabular-nums">
                                                <span className="font-bold text-emerald-700">{row.present_count}</span> /{' '}
                                                <span className="text-blue-700">{row.excused_count}</span> /{' '}
                                                <span className="text-amber-700">{row.sick_count}</span> /{' '}
                                                <span className="font-bold text-red-700">{row.absent_count}</span>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                <Button asChild variant="outline" size="sm">
                                                    <Link href={`/tutor/jurnal/${row.id}/ubah`}>
                                                        <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                                                        Ubah
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <PaginationNav data={journals} />
                </Card>
            </div>
        </TutorLayout>
    );
}
