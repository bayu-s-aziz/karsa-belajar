import { Link } from '@inertiajs/react';
import {
    Award,
    BookMarked,
    BookOpen,
    Calendar,
    CalendarClock,
    Download,
    FolderOpen,
    GraduationCap,
    MapPin,
    Send,
    Wallet,
} from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import { formatRupiah, formatTanggal, labelModusBelajar } from '@/lib/utils';

interface BelajarDashboardProps {
    students: Array<{
        id: number;
        nis_local: string;
        nisn: string | null;
        full_name: string;
        status: string;
        preferred_learning_mode: string;
        program_name: string;
        equivalency_label: string;
        level_name: string;
        phase_code: string;
        min_skk_required: number;
        total_skk_target: number;
        earned_skk_cumulative: number;
        active_skk_mapped: number;
        attendance_rate: number;
        pending_tasks_count: number;
        schedules_count: number;
        outstanding_invoice_amount: number;
        pending_letter_requests_count: number;
        study_group_name: string | null;
        homeroom_tutor_name: string | null;
        academic_year: string;
    }>;
    recentModules: Array<{
        id: number;
        title: string;
        unit_label: string;
        learning_mode: string;
        subject_name: string;
        study_group_name: string;
        published_at: string | null;
    }>;
    upcomingEvents: Array<{
        id: number;
        title: string;
        location: string;
        learning_mode: string;
        starts_at: string;
        ends_at: string;
    }>;
    guides: Array<{
        id: number;
        title: string;
        original_filename: string;
        download_url: string;
    }>;
    tbmAvailableCount: number;
}

export default function BelajarDashboard({
    students,
    recentModules,
    upcomingEvents,
    guides,
    tbmAvailableCount,
}: BelajarDashboardProps) {
    return (
        <BelajarLayout>
            <SeoHead title="Portal Warga Belajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Beranda Portal Belajar</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Ringkasan kepesertaan Warga Belajar, progres SKK, modul terbaru, status tagihan, dan layanan pengajuan surat.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm">
                            <Link href="/belajar/modul-tugas">
                                <FolderOpen className="h-4 w-4" aria-hidden="true" />
                                Modul &amp; Tugas
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/belajar/jadwal-kehadiran">
                                <CalendarClock className="h-4 w-4" aria-hidden="true" />
                                Jadwal &amp; Presensi
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/belajar/nilai-rapor">
                                <Award className="h-4 w-4" aria-hidden="true" />
                                Nilai &amp; e-Rapor
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/belajar/keuangan">
                                <Wallet className="h-4 w-4" aria-hidden="true" />
                                Tagihan &amp; Kuitansi
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/belajar/persuratan">
                                <Send className="h-4 w-4" aria-hidden="true" />
                                Pengajuan Surat
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/belajar/tbm">
                                <BookMarked className="h-4 w-4" aria-hidden="true" />
                                TBM ({tbmAvailableCount})
                            </Link>
                        </Button>
                    </div>
                </div>

                {/* Linked Student Profile Card(s) */}
                <div className="grid gap-4 md:grid-cols-2">
                    {students.map((student) => {
                        const skkPct =
                            student.total_skk_target > 0
                                ? Math.min(100, Math.round((student.earned_skk_cumulative / student.total_skk_target) * 100))
                                : 0;

                        return (
                            <Card key={student.id} className="p-6 space-y-4">
                                <div>
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex items-center gap-2">
                                            <GraduationCap className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                                            <Badge tone="primary">{student.program_name}</Badge>
                                        </div>
                                        <Badge tone={student.status === 'aktif' ? 'success' : 'neutral'}>
                                            Status: {student.status}
                                        </Badge>
                                    </div>
                                    <h2 className="mt-3 text-xl font-bold text-slate-900">{student.full_name}</h2>
                                    <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                                        NIS {student.nis_local}
                                        {student.nisn ? ` • NISN ${student.nisn}` : ''}
                                    </p>
                                </div>

                                {/* Cumulative SKK Progress */}
                                <div className="rounded-lg bg-slate-50 border border-slate-200 p-3 space-y-1.5">
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="font-semibold text-slate-700">Progres Ketuntasan SKK Program</span>
                                        <span className="font-mono font-bold text-[#14533D] tabular-nums">
                                            {student.earned_skk_cumulative} / {student.total_skk_target} SKK ({skkPct}%)
                                        </span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div
                                            className="h-full rounded-full bg-[#14533D]"
                                            style={{ width: `${skkPct}%` }}
                                        />
                                    </div>
                                </div>

                                <dl className="grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-xs">
                                    <div>
                                        <dt className="text-slate-500">Tingkatan / Fase</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">{student.level_name}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Modus Belajar Utama</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">
                                            {labelModusBelajar(student.preferred_learning_mode)}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Rombongan Belajar</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">
                                            {student.study_group_name || 'Menunggu Penempatan'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Wali Rombel</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">
                                            {student.homeroom_tutor_name || '-'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Kehadiran Semester Ini</dt>
                                        <dd className="mt-0.5 font-mono font-bold text-[#14533D] tabular-nums">
                                            {student.attendance_rate}% ({student.schedules_count} jadwal/mgg)
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Beban SKK / Tugas Aktif</dt>
                                        <dd className="mt-0.5 font-mono font-semibold text-slate-900 tabular-nums">
                                            {student.active_skk_mapped}/{student.min_skk_required} SKK &bull;{' '}
                                            <span className="text-[#B85D19]">
                                                {student.pending_tasks_count} tugas terbuka
                                            </span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Status Tagihan Berjalan</dt>
                                        <dd className="mt-0.5 font-mono font-bold tabular-nums">
                                            {student.outstanding_invoice_amount > 0 ? (
                                                <span className="text-[#B85D19]">
                                                    {formatRupiah(student.outstanding_invoice_amount)}
                                                </span>
                                            ) : (
                                                <span className="text-[#14533D]">Lunas / Rp 0</span>
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Pengajuan Surat Menunggu</dt>
                                        <dd className="mt-0.5 font-mono font-semibold text-slate-900 tabular-nums">
                                            {student.pending_letter_requests_count} pengajuan
                                        </dd>
                                    </div>
                                </dl>
                            </Card>
                        );
                    })}
                </div>

                {/* Recent Published Learning Modules */}
                {recentModules.length > 0 && (
                    <Card className="p-6 space-y-4">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                <BookOpen className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                Modul Ajar Digital Terbaru
                            </h2>
                            <Link
                                href="/belajar/modul-tugas"
                                className="text-xs font-semibold text-[#14533D] hover:underline"
                            >
                                Buka Semua Modul &amp; Tugas &rarr;
                            </Link>
                        </div>
                        <div className="grid gap-3 md:grid-cols-2">
                            {recentModules.map((mod) => (
                                <div key={mod.id} className="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-1">
                                    <div className="flex items-center justify-between gap-2">
                                        <Badge tone="primary">{mod.unit_label}</Badge>
                                        <Badge tone="neutral">{labelModusBelajar(mod.learning_mode)}</Badge>
                                    </div>
                                    <p className="text-sm font-bold text-slate-900">{mod.title}</p>
                                    <p className="text-xs text-slate-600">
                                        {mod.subject_name} &bull; {mod.study_group_name}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card className="p-6">
                        <h2 className="text-base font-bold text-slate-900">Agenda Kegiatan Terdekat</h2>
                        <div className="mt-4 space-y-3">
                            {upcomingEvents.map((ev) => (
                                <div key={ev.id} className="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                    <div className="flex items-center justify-between gap-2 text-xs">
                                        <span className="inline-flex items-center gap-1 font-semibold text-[#14533D]">
                                            <Calendar className="h-3.5 w-3.5" aria-hidden="true" />
                                            {formatTanggal(ev.starts_at, true)} WIB
                                        </span>
                                        <Badge tone="accent">{labelModusBelajar(ev.learning_mode)}</Badge>
                                    </div>
                                    <p className="mt-1.5 text-sm font-bold text-slate-900">{ev.title}</p>
                                    <p className="mt-1 inline-flex items-center gap-1 text-xs text-slate-600">
                                        <MapPin className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                                        {ev.location}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </Card>

                    <Card className="p-6">
                        <h2 className="text-base font-bold text-slate-900">Panduan &amp; Kalender Akademik Resmi</h2>
                        <div className="mt-4 divide-y divide-slate-100">
                            {guides.map((guide) => (
                                <div key={guide.id} className="py-3 flex items-center justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold text-slate-900">{guide.title}</p>
                                        <p className="truncate font-mono text-xs text-slate-500">{guide.original_filename}</p>
                                    </div>
                                    <Button asChild variant="outline" size="sm" className="shrink-0">
                                        <a href={guide.download_url}>
                                            <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                            Unduh
                                        </a>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </Card>
                </div>
            </div>
        </BelajarLayout>
    );
}
