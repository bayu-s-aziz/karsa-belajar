import { router } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, ExternalLink, MapPin } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelModusBelajar, labelPresensi, tonePresensi } from '@/lib/utils';

interface ScheduleAttendanceProps {
    activeSemesterLabel: string | null;
    linkedStudents: Array<{
        id: number;
        nis_local: string;
        full_name: string;
        study_group_name: string | null;
    }>;
    selectedStudentId: number | null;
    schedules: Array<{
        id: number;
        day_of_week: number;
        day_name: string;
        starts_time: string;
        ends_time: string;
        learning_mode: string;
        facility_name: string | null;
        meeting_url_or_location: string | null;
        subject_code: string;
        subject_name: string;
        skk_weight: number;
        tutor_name: string;
    }>;
    overallAttendance: {
        hadir: number;
        izin: number;
        sakit: number;
        alfa: number;
        rate: number;
    };
    subjectAttendanceRecap: Array<{
        subject_code: string;
        subject_name: string;
        tutor_name: string;
        skk_weight: number;
        hadir: number;
        izin: number;
        sakit: number;
        alfa: number;
        total: number;
        rate: number;
    }>;
    recentAttendances: Array<{
        id: number;
        session_date: string;
        meeting_number: number;
        learning_mode: string;
        topic: string;
        subject_name: string;
        tutor_name: string;
        status: string;
        note: string | null;
    }>;
}

export default function BelajarScheduleAttendance({
    activeSemesterLabel,
    linkedStudents,
    selectedStudentId,
    schedules,
    overallAttendance,
    subjectAttendanceRecap,
    recentAttendances,
}: ScheduleAttendanceProps) {
    return (
        <BelajarLayout>
            <SeoHead title="Jadwal Belajar & Kehadiran" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Jadwal Belajar &amp; Rekap Kehadiran</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Jadwal Tatap Muka, Tutorial, Mandiri serta riwayat presensi — ${activeSemesterLabel}.`
                                : 'Jadwal belajar mingguan dan catatan kehadiran Warga Belajar.'}
                        </p>
                    </div>

                    {linkedStudents.length > 1 && (
                        <div className="w-full sm:w-72">
                            <SelectNative
                                aria-label="Pilih Warga Belajar"
                                value={String(selectedStudentId ?? '')}
                                onChange={(e) =>
                                    router.get(
                                        '/belajar/jadwal-kehadiran',
                                        { wb: e.target.value },
                                        { preserveState: true, replace: true },
                                    )
                                }
                            >
                                {linkedStudents.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.full_name} ({st.nis_local})
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                    )}
                </div>

                {/* Attendance Summary */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Card className="p-4 sm:col-span-2 lg:col-span-1 border-[#14533D]/30 bg-[#E9F3EE]/50">
                        <p className="text-xs font-semibold text-[#14533D]">Tingkat Kehadiran</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {overallAttendance.rate}%
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Hadir</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-emerald-700 tabular-nums">
                            {overallAttendance.hadir}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Izin</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-blue-700 tabular-nums">
                            {overallAttendance.izin}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Sakit</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-amber-700 tabular-nums">
                            {overallAttendance.sakit}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Alfa</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-red-700 tabular-nums">
                            {overallAttendance.alfa}
                        </p>
                    </Card>
                </div>

                {/* Weekly Schedule */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <CalendarClock className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Jadwal Belajar Mingguan Rombel
                    </h2>
                    {schedules.length === 0 ? (
                        <p className="text-sm text-slate-500">Belum ada jadwal kelas aktif untuk rombel ini.</p>
                    ) : (
                        <div className="grid gap-3 md:grid-cols-2">
                            {schedules.map((sch) => (
                                <div key={sch.id} className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-bold text-[#14533D]">
                                            {sch.day_name} &bull; {sch.starts_time}–{sch.ends_time} WIB
                                        </span>
                                        <Badge
                                            tone={
                                                sch.learning_mode === 'tatap_muka'
                                                    ? 'primary'
                                                    : sch.learning_mode === 'tutorial'
                                                      ? 'accent'
                                                      : 'info'
                                            }
                                        >
                                            {labelModusBelajar(sch.learning_mode)}
                                        </Badge>
                                    </div>
                                    <p className="text-sm font-bold text-slate-900">
                                        {sch.subject_name} <span className="font-mono text-xs text-slate-500">({sch.skk_weight} SKK)</span>
                                    </p>
                                    <p className="text-xs text-slate-600">Tutor: {sch.tutor_name}</p>
                                    <p className="flex items-center gap-1 text-xs text-slate-600">
                                        <MapPin className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                                        {sch.facility_name || sch.meeting_url_or_location || 'Belajar Mandiri'}
                                    </p>
                                    {sch.meeting_url_or_location?.startsWith('http') && (
                                        <a
                                            href={sch.meeting_url_or_location}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex items-center gap-1 text-xs font-semibold text-[#14533D] hover:underline"
                                        >
                                            <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                            Masuk Kelas Daring
                                        </a>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                {/* Per-Subject Attendance Recap */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <CheckCircle2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Rekap Kehadiran per Mata Pelajaran
                    </h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-2.5">Mata Pelajaran &amp; Tutor</th>
                                    <th className="px-3 py-2.5 text-right">SKK</th>
                                    <th className="px-3 py-2.5 text-right">Hadir / Izin / Sakit / Alfa</th>
                                    <th className="px-3 py-2.5 text-right">Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {subjectAttendanceRecap.map((row) => (
                                    <tr key={row.subject_code}>
                                        <td className="px-3 py-2.5">
                                            <p className="font-semibold text-slate-900">{row.subject_name}</p>
                                            <p className="text-xs text-slate-500">{row.tutor_name}</p>
                                        </td>
                                        <td className="px-3 py-2.5 text-right font-mono text-xs tabular-nums">
                                            {row.skk_weight}
                                        </td>
                                        <td className="px-3 py-2.5 text-right font-mono text-xs tabular-nums">
                                            <span className="font-bold text-emerald-700">{row.hadir}</span> / {row.izin} /{' '}
                                            {row.sakit} / <span className="font-bold text-red-700">{row.alfa}</span>
                                        </td>
                                        <td className="px-3 py-2.5 text-right font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                            {row.total > 0 ? `${row.rate}%` : '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                {/* Recent Sessions */}
                <Card className="p-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">Riwayat Pertemuan &amp; Materi Terakhir</h2>
                    <div className="divide-y divide-slate-100">
                        {recentAttendances.length === 0 ? (
                            <p className="py-3 text-sm text-slate-500">Belum ada riwayat presensi pertemuan.</p>
                        ) : (
                            recentAttendances.map((item) => (
                                <div key={item.id} className="flex flex-wrap items-start justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <p className="text-xs font-semibold text-slate-500">
                                            {formatTanggal(item.session_date)} &bull; {item.subject_name} (Pertemuan #{item.meeting_number})
                                        </p>
                                        <p className="mt-0.5 font-semibold text-slate-900">{item.topic}</p>
                                        <p className="text-xs text-slate-600">
                                            {labelModusBelajar(item.learning_mode)} &bull; {item.tutor_name}
                                            {item.note ? ` • Catatan: ${item.note}` : ''}
                                        </p>
                                    </div>
                                    <Badge tone={tonePresensi(item.status)}>{labelPresensi(item.status)}</Badge>
                                </div>
                            ))
                        )}
                    </div>
                </Card>
            </div>
        </BelajarLayout>
    );
}
