import { Link, usePage } from '@inertiajs/react';
import {
    Award,
    Building2,
    CalendarDays,
    Download,
    FileText,
    GraduationCap,
    History,
    Inbox,
    Users,
    Warehouse,
} from 'lucide-react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface AdminDashboardProps {
    metrics: {
        active_students: number;
        alumni_total: number;
        active_tutors: number;
        public_tutors: number;
        published_posts: number;
        draft_posts: number;
        upcoming_events: number;
        published_albums: number;
        total_downloads: number;
        facilities_count: number;
        tbm_titles: number;
        pending_bookings: number;
        unread_inquiries: number;
        pending_ppdb: number;
        active_study_groups: number;
    };
    programDistribution: Array<{
        name: string;
        code: string;
        aktif: number;
        lulusan: number;
    }>;
    legalityStatus: {
        npsn: string;
        accreditation_grade: string;
        accreditation_valid_until: string | null;
        operational_permit_number: string | null;
        operational_permit_valid_until: string | null;
        ppdb_is_open: boolean;
        ppdb_active_wave_label: string;
    } | null;
    recentInquiries: Array<{
        id: number;
        ticket_code: string;
        sender_name: string;
        subject: string;
        status: string;
        created_at: string | null;
    }>;
    recentActivities: Array<{
        id: number;
        log_name: string | null;
        description: string;
        event: string | null;
        causer_name: string;
        created_at: string | null;
    }>;
}

export default function AdminDashboard({
    metrics,
    programDistribution,
    legalityStatus,
    recentInquiries,
    recentActivities,
}: AdminDashboardProps) {
    const { auth } = usePage<SharedProps>().props;
    const permissions = auth.user?.permissions ?? [];

    const kpiCards = [
        {
            label: 'Warga Belajar Aktif',
            value: metrics.active_students,
            note: `${metrics.active_study_groups} rombel aktif • ${metrics.alumni_total} alumni`,
            icon: GraduationCap,
        },
        {
            label: 'Antrean Verifikasi PPDB',
            value: metrics.pending_ppdb,
            note: `${metrics.active_tutors} tutor aktif (${metrics.public_tutors} publik)`,
            icon: Users,
        },
        {
            label: 'Artikel Terbit / Draft',
            value: `${metrics.published_posts} / ${metrics.draft_posts}`,
            note: `${metrics.upcoming_events} agenda mendatang`,
            icon: FileText,
        },
        {
            label: 'Pesan Publik Baru',
            value: metrics.unread_inquiries,
            note: `${metrics.pending_bookings} ajuan ruang menunggu`,
            icon: Inbox,
        },
    ];

    return (
        <AdminLayout>
            <SeoHead title="Dashboard Manajemen" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Dashboard Manajemen PKBM</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Ringkasan operasional kelembagaan, sebaran Warga Belajar, sarana prasarana, dan publikasi website.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {permissions.includes('ppdb.view') && (
                            <Button asChild variant="accent" size="sm">
                                <Link href="/admin/ppdb">Verifikasi PPDB ({metrics.pending_ppdb})</Link>
                            </Button>
                        )}
                        {permissions.includes('institution.view') && (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/admin/profil-lembaga">
                                    <Building2 className="h-4 w-4" aria-hidden="true" />
                                    Profil &amp; Kop PDF
                                </Link>
                            </Button>
                        )}
                        {permissions.includes('cms.manage') && (
                            <Button asChild variant="primary" size="sm">
                                <Link href="/admin/cms/artikel">Kelola Berita CMS</Link>
                            </Button>
                        )}
                    </div>
                </div>

                {/* Operational KPI Cards */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {kpiCards.map((item) => {
                        const Icon = item.icon;

                        return (
                            <Card key={item.label} className="p-5">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-semibold text-slate-500">{item.label}</p>
                                        <p className="mt-2 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                                            {item.value}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-600">{item.note}</p>
                                    </div>
                                    <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#E9F3EE] text-[#14533D]">
                                        <Icon className="h-5 w-5" aria-hidden="true" />
                                    </div>
                                </div>
                            </Card>
                        );
                    })}
                </div>

                {/* Chart + Legality Panel */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-6 lg:col-span-8">
                        <div className="flex items-center justify-between gap-2">
                            <div>
                                <h2 className="text-base font-bold text-slate-900">
                                    Sebaran Warga Belajar Aktif &amp; Lulusan per Program
                                </h2>
                                <p className="text-xs text-slate-500">
                                    Data riil langsung dari tabel Buku Induk Warga Belajar MySQL.
                                </p>
                            </div>
                        </div>
                        <div className="mt-5 h-72 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={programDistribution} margin={{ top: 8, right: 16, left: -12, bottom: 8 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                    <XAxis dataKey="code" tick={{ fontSize: 12, fill: '#475569' }} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#475569' }} />
                                    <Tooltip />
                                    <Legend wrapperStyle={{ fontSize: '12px' }} />
                                    <Bar dataKey="aktif" name="Warga Belajar Aktif" fill="#14533D" radius={[4, 4, 0, 0]} />
                                    <Bar dataKey="lulusan" name="Alumni Lulusan" fill="#B85D19" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>

                    <Card className="p-6 lg:col-span-4 flex flex-col justify-between space-y-5">
                        <div>
                            <div className="flex items-center gap-2">
                                <Award className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                                <h2 className="text-base font-bold text-slate-900">Status Legalitas &amp; Publik</h2>
                            </div>
                            {legalityStatus && (
                                <dl className="mt-4 divide-y divide-slate-100 text-sm">
                                    <div className="py-2.5 flex justify-between">
                                        <dt className="text-slate-500">NPSN</dt>
                                        <dd className="font-mono font-bold text-[#14533D] tabular-nums">{legalityStatus.npsn}</dd>
                                    </div>
                                    <div className="py-2.5 flex justify-between">
                                        <dt className="text-slate-500">Akreditasi BAN-PDM</dt>
                                        <dd className="font-semibold text-slate-900">
                                            Peringkat {legalityStatus.accreditation_grade}
                                        </dd>
                                    </div>
                                    <div className="py-2.5 flex justify-between">
                                        <dt className="text-slate-500">Berlaku Akreditasi</dt>
                                        <dd className="text-xs text-slate-700">
                                            {formatTanggal(legalityStatus.accreditation_valid_until)}
                                        </dd>
                                    </div>
                                    <div className="py-2.5 flex justify-between">
                                        <dt className="text-slate-500">Berlaku Izin Ops.</dt>
                                        <dd className="text-xs text-slate-700">
                                            {formatTanggal(legalityStatus.operational_permit_valid_until)}
                                        </dd>
                                    </div>
                                    <div className="py-2.5 flex items-center justify-between">
                                        <dt className="text-slate-500">Status PPDB Web</dt>
                                        <dd>
                                            <Badge tone={legalityStatus.ppdb_is_open ? 'success' : 'warning'}>
                                                {legalityStatus.ppdb_is_open ? 'Dibuka' : 'Ditutup'}
                                            </Badge>
                                        </dd>
                                    </div>
                                </dl>
                            )}
                        </div>

                        <div className="grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center">
                            <div className="rounded-lg bg-slate-50 p-2.5">
                                <Warehouse className="mx-auto h-4 w-4 text-slate-500" aria-hidden="true" />
                                <p className="mt-1 font-mono text-sm font-bold tabular-nums">{metrics.facilities_count}</p>
                                <p className="text-[11px] text-slate-500">Sarpras</p>
                            </div>
                            <div className="rounded-lg bg-slate-50 p-2.5">
                                <CalendarDays className="mx-auto h-4 w-4 text-slate-500" aria-hidden="true" />
                                <p className="mt-1 font-mono text-sm font-bold tabular-nums">{metrics.tbm_titles}</p>
                                <p className="text-[11px] text-slate-500">Buku TBM</p>
                            </div>
                            <div className="rounded-lg bg-slate-50 p-2.5">
                                <Download className="mx-auto h-4 w-4 text-slate-500" aria-hidden="true" />
                                <p className="mt-1 font-mono text-sm font-bold tabular-nums">{metrics.total_downloads}</p>
                                <p className="text-[11px] text-slate-500">Unduhan</p>
                            </div>
                        </div>
                    </Card>
                </div>

                {/* Recent Inquiries & Audit Trail */}
                <div className="grid gap-6 lg:grid-cols-2">
                    {permissions.includes('inquiries.manage') && (
                        <Card className="p-6">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-base font-bold text-slate-900">Pesan Masuk Masyarakat Terbaru</h2>
                                <Link href="/admin/kotak-pesan" className="text-xs font-semibold text-[#14533D] hover:underline">
                                    Kelola Semua &rarr;
                                </Link>
                            </div>
                            <div className="mt-4 divide-y divide-slate-100">
                                {recentInquiries.map((inq) => (
                                    <div key={inq.id} className="py-3 flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-slate-900">{inq.subject}</p>
                                            <p className="text-xs text-slate-500">
                                                <span className="font-mono">{inq.ticket_code}</span> &bull; {inq.sender_name}
                                            </p>
                                        </div>
                                        <Badge
                                            tone={
                                                inq.status === 'baru'
                                                    ? 'accent'
                                                    : inq.status === 'diproses'
                                                      ? 'info'
                                                      : 'success'
                                            }
                                        >
                                            {inq.status}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        </Card>
                    )}

                    {permissions.includes('audit.view') && (
                        <Card className="p-6">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <History className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    <h2 className="text-base font-bold text-slate-900">Jejak Audit Terbaru</h2>
                                </div>
                                <Link href="/admin/audit-log" className="text-xs font-semibold text-[#14533D] hover:underline">
                                    Lihat Log Penuh &rarr;
                                </Link>
                            </div>
                            <div className="mt-4 divide-y divide-slate-100">
                                {recentActivities.map((act) => (
                                    <div key={act.id} className="py-3 flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-slate-900">{act.description}</p>
                                            <p className="text-xs text-slate-500">
                                                Oleh {act.causer_name} &bull; {formatTanggal(act.created_at, true)}
                                            </p>
                                        </div>
                                        <Badge tone="neutral">{act.log_name || 'sistem'}</Badge>
                                    </div>
                                ))}
                            </div>
                        </Card>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
