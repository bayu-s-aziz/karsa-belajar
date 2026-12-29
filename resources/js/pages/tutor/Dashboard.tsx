import { Link } from '@inertiajs/react';
import { Award, Calendar, MapPin, Warehouse } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelModusBelajar } from '@/lib/utils';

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
                            Profil pendidik aktif, jadwal agenda akademik PKBM, serta status pengajuan ruang belajar.
                        </p>
                    </div>
                    <Button asChild size="sm">
                        <Link href="/tutor/peminjaman-ruang">
                            <Warehouse className="h-4 w-4" aria-hidden="true" />
                            Ajukan Pemakaian Ruang
                        </Link>
                    </Button>
                </div>

                {tutorProfile && (
                    <Card className="p-6">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div>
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
