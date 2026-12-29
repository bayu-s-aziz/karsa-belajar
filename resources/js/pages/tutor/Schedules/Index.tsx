import { Link } from '@inertiajs/react';
import { CalendarClock, ClipboardList, ExternalLink, MapPin } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { labelModusBelajar } from '@/lib/utils';

interface TutorScheduleItem {
    id: number;
    teaching_assignment_id: number;
    day_of_week: number;
    day_name: string;
    starts_time: string;
    ends_time: string;
    learning_mode: string;
    facility_name: string | null;
    meeting_url_or_location: string | null;
    notes: string | null;
    study_group_name: string;
    program_name: string;
    active_students_count: number;
    subject_code: string;
    subject_name: string;
    skk_weight: number;
}

export default function TutorSchedulesIndex({
    activeSemesterLabel,
    schedules,
}: {
    activeSemesterLabel: string | null;
    schedules: TutorScheduleItem[];
}) {
    const groupedByDay = schedules.reduce<Record<string, TutorScheduleItem[]>>((acc, item) => {
        const list = acc[item.day_name] ?? [];
        list.push(item);
        acc[item.day_name] = list;
        return acc;
    }, {});

    return (
        <TutorLayout>
            <SeoHead title="Jadwal Mengajar Tutor" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Jadwal Mengajar (3 Modus Belajar)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Jadwal Tatap Muka, Tutorial, dan Mandiri untuk ${activeSemesterLabel}.`
                                : 'Jadwal mengajar aktif pada semester berjalan.'}
                        </p>
                    </div>
                    <Button asChild size="sm">
                        <Link href="/tutor/jurnal/tambah">
                            <ClipboardList className="h-4 w-4" aria-hidden="true" />
                            Isi Jurnal &amp; Presensi
                        </Link>
                    </Button>
                </div>

                {schedules.length === 0 ? (
                    <Card className="p-8 text-center">
                        <CalendarClock className="mx-auto h-10 w-10 text-slate-300" aria-hidden="true" />
                        <p className="mt-3 text-sm font-medium text-slate-700">
                            Belum ada jadwal mengajar yang ditetapkan untuk semester aktif.
                        </p>
                    </Card>
                ) : (
                    <div className="space-y-5">
                        {Object.entries(groupedByDay).map(([dayName, items]) => (
                            <Card key={dayName} className="p-5 space-y-3">
                                <h2 className="text-base font-bold text-[#14533D] border-b border-slate-100 pb-2">
                                    Hari {dayName}
                                </h2>
                                <div className="grid gap-3 md:grid-cols-2">
                                    {items.map((item) => (
                                        <div
                                            key={item.id}
                                            className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 flex flex-col justify-between gap-4"
                                        >
                                            <div className="space-y-1.5">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                        {item.starts_time} – {item.ends_time} WIB
                                                    </span>
                                                    <Badge
                                                        tone={
                                                            item.learning_mode === 'tatap_muka'
                                                                ? 'primary'
                                                                : item.learning_mode === 'tutorial'
                                                                  ? 'accent'
                                                                  : 'info'
                                                        }
                                                    >
                                                        {labelModusBelajar(item.learning_mode)}
                                                    </Badge>
                                                </div>
                                                <p className="text-sm font-bold text-slate-900">
                                                    {item.subject_name}{' '}
                                                    <span className="font-mono text-xs font-normal text-slate-500">
                                                        ({item.subject_code} • {item.skk_weight} SKK)
                                                    </span>
                                                </p>
                                                <p className="text-xs font-medium text-slate-700">
                                                    {item.study_group_name} &bull; {item.active_students_count} WB aktif
                                                </p>
                                                <p className="flex items-center gap-1.5 text-xs text-slate-600">
                                                    <MapPin className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                                                    {item.facility_name || item.meeting_url_or_location || 'Sesi Fleksibel / Mandiri'}
                                                </p>
                                                {item.meeting_url_or_location?.startsWith('http') && (
                                                    <a
                                                        href={item.meeting_url_or_location}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1 text-xs font-semibold text-[#14533D] hover:underline"
                                                    >
                                                        <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                                        Buka Tautan Ruang Daring
                                                    </a>
                                                )}
                                                {item.notes && <p className="text-[11px] text-slate-500">{item.notes}</p>}
                                            </div>

                                            <div className="flex justify-end border-t border-slate-200/70 pt-3">
                                                <Button asChild variant="outline" size="sm">
                                                    <Link
                                                        href={`/tutor/jurnal/tambah?teaching_assignment_id=${item.teaching_assignment_id}&class_schedule_id=${item.id}`}
                                                    >
                                                        <ClipboardList className="h-3.5 w-3.5" aria-hidden="true" />
                                                        Isi Jurnal &amp; Presensi Sesi Ini
                                                    </Link>
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </TutorLayout>
    );
}
