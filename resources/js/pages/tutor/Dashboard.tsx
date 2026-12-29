import { Link } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    Calendar,
    CalendarClock,
    ClipboardList,
    Clock,
    FileDown,
    FolderOpen,
    Layers,
    MailCheck,
    MapPin,
    Users,
    Warehouse,
} from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelKategoriMapel, labelModusBelajar } from '@/lib/utils';

interface TutorDashboardProps {
    tutorProfile: {
        display_name: string;
        employee_number: string;
        nuptk: string | null;
        specialization: string;
        highest_education: string;
        major: string | null;
        is_certified: boolean;
        employment_status: string;
        show_on_public_web: boolean;
    } | null;
    activeSemesterLabel: string | null;
    totalWeeklyHours: number;
    journalsRecordedCount: number;
    pendingSubmissionsCount: number;
    weeklySchedules: Array<{
        id: number;
        teaching_assignment_id: number;
        day_name: string;
        starts_time: string;
        ends_time: string;
        learning_mode: string;
        facility_name: string | null;
        study_group_name: string;
        subject_name: string;
    }>;
    gradingProgress: Array<{
        teaching_assignment_id: number;
        study_group_name: string;
        subject_name: string;
        students_count: number;
        graded_count: number;
        completion_pct: number;
        gradebook_url: string;
    }>;
    assignmentLetters: Array<{
        id: number;
        letter_number: string;
        subject: string;
        issued_date: string;
        verification_code: string | null;
        pdf_url: string;
    }>;
    homeroomStudyGroups: Array<{
        id: number;
        code: string;
        name: string;
        program_name: string;
        level_name: string;
        default_learning_mode: string;
        active_students_count: number;
        capacity: number;
    }>;
    teachingAssignments: Array<{
        id: number;
        study_group_id: number;
        study_group_name: string;
        program_name: string;
        subject_code: string;
        subject_name: string;
        subject_category: string;
        skk_weight: number;
        planned_weekly_hours: number;
        learning_mode: string;
    }>;
    assignedStudents: Array<{
        id: number;
        nis_local: string;
        full_name: string;
        gender: string;
        preferred_learning_mode: string;
        study_group_name: string;
        program_name: string;
    }>;
    upcomingEvents: Array<{
        id: number;
        title: string;
        location: string;
        learning_mode: string;
        starts_at: string;
        ends_at: string;
    }>;
    myBookings: Array<{
        id: number;
        facility_name: string;
        purpose: string;
        starts_at: string;
        ends_at: string;
        status: string;
    }>;
}

export default function TutorDashboard({
    tutorProfile,
    activeSemesterLabel,
    totalWeeklyHours,
    journalsRecordedCount,
    pendingSubmissionsCount,
    weeklySchedules,
    gradingProgress,
    assignmentLetters,
    homeroomStudyGroups,
    teachingAssignments,
    assignedStudents,
    upcomingEvents,
    myBookings,
}: TutorDashboardProps) {
    return (
        <TutorLayout>
            <SeoHead title="Workspace Tutor" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Workspace Pendidik / Tutor</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Beban mengajar aktif, progres penilaian SKK, dan surat tugas — ${activeSemesterLabel}.`
                                : 'Profil pendidik aktif, jadwal agenda akademik PKBM, serta status pengajuan ruang belajar.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm">
                            <Link href="/tutor/jurnal/tambah">
                                <ClipboardList className="h-4 w-4" aria-hidden="true" />
                                Isi Jurnal &amp; Presensi
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/tutor/modul-tugas">
                                <FolderOpen className="h-4 w-4" aria-hidden="true" />
                                Modul &amp; Tugas ({pendingSubmissionsCount} Baru)
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/tutor/penilaian">
                                <Award className="h-4 w-4" aria-hidden="true" />
                                Penilaian SKK &amp; Rapor
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/tutor/peminjaman-ruang">
                                <Warehouse className="h-4 w-4" aria-hidden="true" />
                                Pinjam Ruang
                            </Link>
                        </Button>
                    </div>
                </div>

                {tutorProfile && (
                    <Card className="p-6">
                        <div className="grid gap-6 lg:grid-cols-12">
                            <div className="lg:col-span-7">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone="primary">{tutorProfile.employee_number}</Badge>
                                    {tutorProfile.is_certified && (
                                        <Badge tone="success">
                                            <Award className="h-3 w-3" aria-hidden="true" />
                                            Pendidik Bersertifikasi
                                        </Badge>
                                    )}
                                    {tutorProfile.show_on_public_web && (
                                        <Badge tone="neutral">Tampil di Direktori Publik</Badge>
                                    )}
                                </div>
                                <h2 className="mt-3 text-xl font-bold text-slate-900">{tutorProfile.display_name}</h2>
                                <p className="mt-1 text-sm font-medium text-[#B85D19]">{tutorProfile.specialization}</p>
                                <p className="mt-1 text-xs text-slate-500">
                                    Kualifikasi: {tutorProfile.highest_education}
                                    {tutorProfile.major ? ` — ${tutorProfile.major}` : ''}
                                    {tutorProfile.nuptk ? ` • NUPTK ${tutorProfile.nuptk}` : ''}
                                </p>
                            </div>
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:col-span-5">
                                <div className="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex items-center gap-1 text-[11px] text-slate-500">
                                        <Clock className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                        Jam / Mgg
                                    </div>
                                    <p className="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums">
                                        {totalWeeklyHours}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex items-center gap-1 text-[11px] text-slate-500">
                                        <BookOpen className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                        Jurnal Sesi
                                    </div>
                                    <p className="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums">
                                        {journalsRecordedCount}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex items-center gap-1 text-[11px] text-slate-500">
                                        <FolderOpen className="h-3.5 w-3.5 text-[#B85D19]" aria-hidden="true" />
                                        Perlu Nilai
                                    </div>
                                    <p className="mt-1 font-mono text-lg font-bold text-[#B85D19] tabular-nums">
                                        {pendingSubmissionsCount}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex items-center gap-1 text-[11px] text-slate-500">
                                        <Users className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                        WB Diampu
                                    </div>
                                    <p className="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums">
                                        {assignedStudents.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </Card>
                )}

                {/* Progres Penilaian SKK & Surat Tugas Resmi */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-6 lg:col-span-7 space-y-4">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                <Award className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                Progres Input Nilai SKK Semester Aktif
                            </h2>
                            <Link href="/tutor/penilaian" className="text-xs font-semibold text-[#14533D] hover:underline">
                                Semua Kelas &rarr;
                            </Link>
                        </div>
                        {gradingProgress.length === 0 ? (
                            <p className="text-sm text-slate-500">Belum ada kelas penilaian aktif pada semester ini.</p>
                        ) : (
                            <div className="space-y-3">
                                {gradingProgress.map((item) => (
                                    <div
                                        key={item.teaching_assignment_id}
                                        className="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-2"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p className="text-sm font-semibold text-slate-900">{item.subject_name}</p>
                                                <p className="text-xs text-slate-500">{item.study_group_name}</p>
                                            </div>
                                            <div className="flex items-center gap-3">
                                                <span className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                    {item.graded_count}/{item.students_count} WB ({item.completion_pct}%)
                                                </span>
                                                <Button asChild variant="outline" size="sm">
                                                    <Link href={item.gradebook_url}>Input Nilai</Link>
                                                </Button>
                                            </div>
                                        </div>
                                        <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div
                                                className="h-full rounded-full bg-[#14533D]"
                                                style={{ width: `${Math.min(100, item.completion_pct)}%` }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>

                    <Card className="p-6 lg:col-span-5 space-y-4">
                        <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                            <MailCheck className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            Surat Tugas Resmi Pendidik
                        </h2>
                        {assignmentLetters.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                Belum ada Surat Tugas resmi yang diterbitkan untuk akun pendidik ini.
                            </p>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {assignmentLetters.map((letter) => (
                                    <div key={letter.id} className="py-3 flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="font-mono text-xs font-bold text-[#14533D]">
                                                {letter.letter_number}
                                            </p>
                                            <p className="text-sm font-semibold text-slate-900">{letter.subject}</p>
                                            <p className="text-xs text-slate-500">
                                                Terbit {formatTanggal(letter.issued_date)}
                                                {letter.verification_code ? ` • QR ${letter.verification_code}` : ''}
                                            </p>
                                        </div>
                                        <Button asChild variant="outline" size="sm" className="shrink-0">
                                            <a href={letter.pdf_url} target="_blank" rel="noreferrer">
                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                PDF
                                            </a>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>

                {/* Weekly Schedule Strip */}
                {weeklySchedules.length > 0 && (
                    <Card className="p-5 space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                <CalendarClock className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                Jadwal Mengajar Pekan Ini
                            </h2>
                            <Link href="/tutor/jadwal" className="text-xs font-semibold text-[#14533D] hover:underline">
                                Lihat Semua Jadwal &rarr;
                            </Link>
                        </div>
                        <div className="grid gap-3 md:grid-cols-3">
                            {weeklySchedules.map((sch) => (
                                <div key={sch.id} className="rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-1">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-bold text-[#14533D]">
                                            {sch.day_name} • {sch.starts_time}–{sch.ends_time}
                                        </span>
                                        <Badge tone="neutral">{labelModusBelajar(sch.learning_mode)}</Badge>
                                    </div>
                                    <p className="font-semibold text-slate-900">{sch.subject_name}</p>
                                    <p className="text-slate-600">{sch.study_group_name}</p>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

                {/* Homeroom & Teaching Assignments */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-6 lg:col-span-5">
                        <div className="flex items-center gap-2">
                            <Layers className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                            <h2 className="text-base font-bold text-slate-900">Perwalian Rombongan Belajar</h2>
                        </div>
                        <div className="mt-4 space-y-3">
                            {homeroomStudyGroups.length === 0 ? (
                                <p className="text-sm text-slate-500">Belum ada penugasan Wali Rombel pada semester aktif.</p>
                            ) : (
                                homeroomStudyGroups.map((group) => (
                                    <div key={group.id} className="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                        <div className="flex items-center justify-between gap-2">
                                            <Badge tone="primary">{group.code}</Badge>
                                            <span className="font-mono text-xs font-semibold text-slate-700 tabular-nums">
                                                {group.active_students_count} / {group.capacity} WB
                                            </span>
                                        </div>
                                        <p className="mt-2 text-sm font-bold text-slate-900">{group.name}</p>
                                        <p className="text-xs text-slate-600">
                                            {group.program_name} &bull; {group.level_name}
                                        </p>
                                        <p className="mt-1 text-[11px] text-slate-500">
                                            Modus utama: {labelModusBelajar(group.default_learning_mode)}
                                        </p>
                                    </div>
                                ))
                            )}
                        </div>
                    </Card>

                    <Card className="p-6 lg:col-span-7">
                        <h2 className="text-base font-bold text-slate-900">Penugasan Mengajar Semester Aktif</h2>
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Tabel penugasan mengajar semester aktif"
                            className="mt-4 table-scroll-region"
                        >
                            {teachingAssignments.length === 0 ? (
                                <p className="text-sm text-slate-500">Belum ada penugasan mata pelajaran tercatat.</p>
                            ) : (
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th scope="col" className="py-2 pr-3">Mata Pelajaran</th>
                                            <th scope="col" className="py-2 pr-3">Rombel</th>
                                            <th scope="col" className="py-2 pr-3">SKK</th>
                                            <th scope="col" className="py-2 pr-3">Jam/Mgg</th>
                                            <th scope="col" className="py-2">Modus</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {teachingAssignments.map((item) => (
                                            <tr key={item.id}>
                                                <td className="py-2.5 pr-3">
                                                    <p className="font-semibold text-slate-900">{item.subject_name}</p>
                                                    <p className="text-xs text-slate-500">
                                                        {item.subject_code} &bull; {labelKategoriMapel(item.subject_category)}
                                                    </p>
                                                </td>
                                                <td className="py-2.5 pr-3 text-xs text-slate-700">{item.study_group_name}</td>
                                                <td className="py-2.5 pr-3 font-mono text-xs font-semibold tabular-nums">
                                                    {item.skk_weight}
                                                </td>
                                                <td className="py-2.5 pr-3 font-mono text-xs font-semibold tabular-nums">
                                                    {item.planned_weekly_hours} jam
                                                </td>
                                                <td className="py-2.5">
                                                    <Badge tone="neutral">{labelModusBelajar(item.learning_mode)}</Badge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </div>
                    </Card>
                </div>

                {/* Assigned Active Students (No Sensitive NIK) */}
                {assignedStudents.length > 0 && (
                    <Card className="p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="text-base font-bold text-slate-900">
                                    Daftar Warga Belajar di Kelas Ampuan ({assignedStudents.length})
                                </h2>
                                <p className="text-xs text-slate-500">
                                    Data identitas sensitif (NIK/KK) disembunyikan sesuai kebijakan privasi lembaga.
                                </p>
                            </div>
                        </div>
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Tabel daftar Warga Belajar di kelas ampuan"
                            className="mt-4 table-scroll-region"
                        >
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th scope="col" className="py-2 pr-3">NIS Lokal</th>
                                        <th scope="col" className="py-2 pr-3">Nama Warga Belajar</th>
                                        <th scope="col" className="py-2 pr-3">L/P</th>
                                        <th scope="col" className="py-2 pr-3">Rombel</th>
                                        <th scope="col" className="py-2">Modus Belajar</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {assignedStudents.map((st) => (
                                        <tr key={st.id}>
                                            <td className="py-2.5 pr-3 font-mono text-xs font-semibold text-[#14533D] tabular-nums">
                                                {st.nis_local}
                                            </td>
                                            <td className="py-2.5 pr-3 font-medium text-slate-900">{st.full_name}</td>
                                            <td className="py-2.5 pr-3 text-xs text-slate-600">{st.gender}</td>
                                            <td className="py-2.5 pr-3 text-xs text-slate-700">{st.study_group_name}</td>
                                            <td className="py-2.5">
                                                <Badge tone="neutral">{labelModusBelajar(st.preferred_learning_mode)}</Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card className="p-6">
                        <h2 className="text-base font-bold text-slate-900">Agenda Akademik PKBM Terdekat</h2>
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
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-base font-bold text-slate-900">Pengajuan Pemakaian Ruang Saya</h2>
                            <Link href="/tutor/peminjaman-ruang" className="text-xs font-semibold text-[#14533D] hover:underline">
                                Kelola &rarr;
                            </Link>
                        </div>
                        <div className="mt-4 divide-y divide-slate-100">
                            {myBookings.length === 0 ? (
                                <p className="py-4 text-sm text-slate-500">Belum ada riwayat peminjaman ruang belajar.</p>
                            ) : (
                                myBookings.map((b) => (
                                    <div key={b.id} className="py-3 flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-semibold text-slate-900">{b.facility_name}</p>
                                            <p className="text-xs text-slate-600">{b.purpose}</p>
                                            <p className="text-[11px] text-slate-500 mt-0.5">
                                                {formatTanggal(b.starts_at, true)} WIB
                                            </p>
                                        </div>
                                        <Badge tone={b.status === 'disetujui' ? 'success' : b.status === 'diajukan' ? 'warning' : 'neutral'}>
                                            {b.status}
                                        </Badge>
                                    </div>
                                ))
                            )}
                        </div>
                    </Card>
                </div>
            </div>
        </TutorLayout>
    );
}
