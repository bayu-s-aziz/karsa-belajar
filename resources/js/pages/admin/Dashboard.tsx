import { Link, usePage } from '@inertiajs/react';
import {
    Award,
    Banknote,
    Building2,
    CalendarDays,
    CheckCircle2,
    Database,
    Download,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    History,
    Inbox,
    Landmark,
    MailCheck,
    TrendingUp,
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
import { formatRupiah, formatTanggal } from '@/lib/utils';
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
    attendanceByMode: Array<{
        mode: string;
        label: string;
        sessions: number;
        present: number;
        non_present: number;
        rate: number;
    }>;
    dapodikReadiness: {
        total: number;
        synced: number;
        needs_update: number;
        not_synced: number;
        readiness_pct: number;
    };
    eraporProgress: {
        semester_label: string;
        total_active_wb: number;
        compiled_count: number;
        published_count: number;
        draft_count: number;
        completion_pct: number;
    };
    bopComparison: {
        fiscal_year: number;
        total_allocated: number;
        total_realized: number;
        absorption_pct: number;
        by_category: Array<{
            category: string;
            label: string;
            pagu: number;
            realisasi: number;
        }>;
    } | null;
    financeSummary: {
        cash_total: number;
        bop_cash: number;
        non_bop_cash: number;
        receivable_total: number;
        pending_payment_proofs: number;
        active_scholarships: number;
    } | null;
    tracerSummary: {
        total_alumni: number;
        total_tracked: number;
        distribution: Array<{
            status: string;
            label: string;
            count: number;
        }>;
    };
    pendingQueues: {
        letter_requests: number | null;
        scholarship_proposals: number | null;
        payment_verifications: number | null;
        ppdb_pending: number | null;
    };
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
    attendanceByMode,
    dapodikReadiness,
    eraporProgress,
    bopComparison,
    financeSummary,
    tracerSummary,
    pendingQueues,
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

    const queueItems = [
        pendingQueues.ppdb_pending !== null
            ? { label: 'PPDB Menunggu Verifikasi', count: pendingQueues.ppdb_pending, href: '/admin/ppdb' }
            : null,
        pendingQueues.letter_requests !== null
            ? { label: 'Pengajuan Surat WB', count: pendingQueues.letter_requests, href: '/admin/persuratan?tab=pengajuan' }
            : null,
        pendingQueues.payment_verifications !== null
            ? { label: 'Bukti Bayar Perlu Cek', count: pendingQueues.payment_verifications, href: '/admin/keuangan/tagihan?tab=pembayaran' }
            : null,
        pendingQueues.scholarship_proposals !== null
            ? { label: 'Usulan Beasiswa WB', count: pendingQueues.scholarship_proposals, href: '/admin/keuangan/beasiswa' }
            : null,
    ].filter((item): item is { label: string; count: number; href: string } => item !== null);

    return (
        <AdminLayout>
            <SeoHead title="Dashboard Eksekutif Manajemen" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Dashboard Eksekutif Manajemen PKBM</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Analitik lintas modul: kepesertaan WB, kehadiran 3 modus, kesiapan Dapodik, progres e-Rapor, serapan BOP, dan layanan publik.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {permissions.includes('exports.view') && (
                            <Button asChild variant="primary" size="sm">
                                <Link href="/admin/ekspor">
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    Pusat Ekspor &amp; Akreditasi
                                </Link>
                            </Button>
                        )}
                        {permissions.includes('letters.view') && (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/admin/persuratan">
                                    <MailCheck className="h-4 w-4" aria-hidden="true" />
                                    Persuratan
                                </Link>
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

                {/* Cross-module Action Queue */}
                {queueItems.length > 0 && (
                    <Card className="p-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Antrean Persetujuan Lintas Modul
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {queueItems.map((q) => (
                                    <Link
                                        key={q.label}
                                        href={q.href}
                                        className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-800 hover:border-[#14533D]/40 hover:bg-[#E9F3EE]/50 transition-colors"
                                    >
                                        <span>{q.label}</span>
                                        <Badge tone={q.count > 0 ? 'warning' : 'success'}>{q.count}</Badge>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </Card>
                )}

                {/* Executive Health Trio: Dapodik, e-Rapor, Finance / Tracer */}
                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="p-5 space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <Database className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                <h2 className="text-sm font-bold text-slate-900">Kesiapan Dapodik PKBM</h2>
                            </div>
                            <span className="font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                {dapodikReadiness.readiness_pct}%
                            </span>
                        </div>
                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                className="h-full rounded-full bg-[#14533D]"
                                style={{ width: `${Math.min(100, dapodikReadiness.readiness_pct)}%` }}
                            />
                        </div>
                        <div className="flex items-center justify-between text-xs text-slate-600">
                            <span>
                                {dapodikReadiness.synced}/{dapodikReadiness.total} WB sinkron
                            </span>
                            <span className="text-[#B85D19] font-medium">
                                {dapodikReadiness.needs_update + dapodikReadiness.not_synced} perlu pemutakhiran
                            </span>
                        </div>
                        {permissions.includes('exports.view') && (
                            <Link
                                href="/admin/ekspor"
                                className="inline-block text-xs font-semibold text-[#14533D] hover:underline"
                            >
                                Buka Format Bantu Dapodik &rarr;
                            </Link>
                        )}
                    </Card>

                    <Card className="p-5 space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                <h2 className="text-sm font-bold text-slate-900">Progres e-Rapor Semester</h2>
                            </div>
                            <span className="font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                {eraporProgress.completion_pct}%
                            </span>
                        </div>
                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                className="h-full rounded-full bg-[#14533D]"
                                style={{ width: `${Math.min(100, eraporProgress.completion_pct)}%` }}
                            />
                        </div>
                        <div className="flex items-center justify-between text-xs text-slate-600">
                            <span className="truncate">{eraporProgress.semester_label}</span>
                            <span className="font-mono font-semibold text-slate-800 shrink-0">
                                {eraporProgress.published_count} terbit • {eraporProgress.draft_count} draft
                            </span>
                        </div>
                        {permissions.includes('erapor.view') && (
                            <Link
                                href="/admin/penilaian-rapor"
                                className="inline-block text-xs font-semibold text-[#14533D] hover:underline"
                            >
                                Kelola Penilaian &amp; e-Rapor &rarr;
                            </Link>
                        )}
                    </Card>

                    {financeSummary ? (
                        <Card className="p-5 space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <Banknote className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    <h2 className="text-sm font-bold text-slate-900">Posisi Kas &amp; Piutang ISAK 335</h2>
                                </div>
                                <Badge tone="primary">{financeSummary.active_scholarships} Beasiswa</Badge>
                            </div>
                            <p className="font-mono text-xl font-bold text-slate-900 tabular-nums">
                                {formatRupiah(financeSummary.cash_total)}
                            </p>
                            <div className="grid grid-cols-2 gap-2 text-xs text-slate-600">
                                <span>Kas BOP: {formatRupiah(financeSummary.bop_cash)}</span>
                                <span>Piutang WB: {formatRupiah(financeSummary.receivable_total)}</span>
                            </div>
                            <Link
                                href="/admin/keuangan/kas-jurnal"
                                className="inline-block text-xs font-semibold text-[#14533D] hover:underline"
                            >
                                Lihat Buku Kas Umum (BKU) &rarr;
                            </Link>
                        </Card>
                    ) : (
                        <Card className="p-5 space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <TrendingUp className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    <h2 className="text-sm font-bold text-slate-900">Jejak Lulusan (Tracer Study)</h2>
                                </div>
                                <Badge tone="primary">{tracerSummary.total_tracked} Terlacak</Badge>
                            </div>
                            <p className="font-mono text-xl font-bold text-slate-900 tabular-nums">
                                {tracerSummary.total_tracked} / {tracerSummary.total_alumni} Alumni
                            </p>
                            <p className="text-xs text-slate-600">
                                Data lulusan yang lanjut pendidikan, bekerja, dan berwirausaha mandiri.
                            </p>
                            {permissions.includes('alumni.view') && (
                                <Link
                                    href="/admin/alumni-tracer"
                                    className="inline-block text-xs font-semibold text-[#14533D] hover:underline"
                                >
                                    Kelola Alumni &amp; Kurasi Testimoni &rarr;
                                </Link>
                            )}
                        </Card>
                    )}
                </div>

                {/* Primary Chart + Legality Panel */}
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

                {/* Secondary Charts: Attendance by Mode & BOP vs RKAS (or Tracer for CMS role) */}
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card className="p-6">
                        <div>
                            <h2 className="text-base font-bold text-slate-900">
                                Tingkat Kehadiran per Modus Pembelajaran (%)
                            </h2>
                            <p className="text-xs text-slate-500">
                                Rekap presensi riil dari jurnal mengajar Tatap Muka, Tutorial, dan Mandiri/Daring.
                            </p>
                        </div>
                        <div className="mt-4 h-64 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={attendanceByMode} margin={{ top: 8, right: 16, left: -12, bottom: 8 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                    <XAxis dataKey="label" tick={{ fontSize: 12, fill: '#475569' }} />
                                    <YAxis domain={[0, 100]} unit="%" tick={{ fontSize: 12, fill: '#475569' }} />
                                    <Tooltip formatter={(value) => [`${String(value ?? 0)}%`, 'Kehadiran']} />
                                    <Bar dataKey="rate" name="Persentase Hadir (%)" fill="#14533D" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                        <div className="mt-2 flex flex-wrap gap-3 text-xs text-slate-600">
                            {attendanceByMode.map((m) => (
                                <span key={m.mode} className="rounded bg-slate-50 px-2 py-1">
                                    {m.label}: <strong className="font-mono">{m.sessions}</strong> sesi ({m.rate}%)
                                </span>
                            ))}
                        </div>
                    </Card>

                    {bopComparison ? (
                        <Card className="p-6">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <Landmark className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                        <h2 className="text-base font-bold text-slate-900">
                                            Serapan BOP Kesetaraan vs Pagu RKAS ({bopComparison.fiscal_year})
                                        </h2>
                                    </div>
                                    <p className="text-xs text-slate-500">
                                        Realisasi {formatRupiah(bopComparison.total_realized)} dari pagu{' '}
                                        {formatRupiah(bopComparison.total_allocated)} ({bopComparison.absorption_pct}%).
                                    </p>
                                </div>
                                <Link
                                    href="/admin/keuangan/bop"
                                    className="text-xs font-semibold text-[#14533D] hover:underline shrink-0"
                                >
                                    Detail BOP &rarr;
                                </Link>
                            </div>
                            <div className="mt-4 h-64 w-full">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart
                                        data={bopComparison.by_category}
                                        margin={{ top: 8, right: 16, left: 10, bottom: 8 }}
                                    >
                                        <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                        <XAxis dataKey="label" tick={{ fontSize: 10, fill: '#475569' }} />
                                        <YAxis
                                            tick={{ fontSize: 11, fill: '#475569' }}
                                            tickFormatter={(v) => `${Math.round(Number(v) / 1000000)}jt`}
                                        />
                                        <Tooltip formatter={(value) => formatRupiah(Number(value ?? 0))} />
                                        <Legend wrapperStyle={{ fontSize: '12px' }} />
                                        <Bar dataKey="pagu" name="Pagu RKAS" fill="#94A3B8" radius={[4, 4, 0, 0]} />
                                        <Bar dataKey="realisasi" name="Realisasi SPJ" fill="#14533D" radius={[4, 4, 0, 0]} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>
                    ) : (
                        <Card className="p-6">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <h2 className="text-base font-bold text-slate-900">
                                        Sebaran Aktivitas Alumni (Tracer Study)
                                    </h2>
                                    <p className="text-xs text-slate-500">
                                        {tracerSummary.total_tracked} dari {tracerSummary.total_alumni} alumni terlacak pasca-lulus.
                                    </p>
                                </div>
                                {permissions.includes('alumni.view') && (
                                    <Link
                                        href="/admin/alumni-tracer"
                                        className="text-xs font-semibold text-[#14533D] hover:underline shrink-0"
                                    >
                                        Lihat Tracer &rarr;
                                    </Link>
                                )}
                            </div>
                            <div className="mt-4 h-64 w-full">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart
                                        data={tracerSummary.distribution}
                                        margin={{ top: 8, right: 16, left: -12, bottom: 8 }}
                                    >
                                        <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                        <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#475569' }} />
                                        <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#475569' }} />
                                        <Tooltip />
                                        <Bar dataKey="count" name="Alumni" fill="#B85D19" radius={[4, 4, 0, 0]} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>
                    )}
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
