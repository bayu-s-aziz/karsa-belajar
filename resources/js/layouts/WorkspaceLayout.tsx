import { Link, router, usePage } from '@inertiajs/react';
import {
    Award,
    Banknote,
    BookMarked,
    BookOpen,
    Building2,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    Download,
    ExternalLink,
    FileBadge2,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    GraduationCap,
    HandHeart,
    HelpCircle,
    History,
    IdCard,
    Image,
    Inbox,
    Landmark,
    Layers,
    LayoutDashboard,
    LogOut,
    MailCheck,
    Menu,
    MessageSquareQuote,
    Receipt,
    Send,
    Tags,
    TrendingUp,
    UserCheck,
    UserCog,
    Users,
    Wallet,
    Warehouse,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

export interface NavItem {
    label: string;
    href: string;
    icon: React.ComponentType<{ className?: string }>;
    exact?: boolean;
    permission?: string;
}

export interface NavSection {
    title: string;
    items: NavItem[];
}

export function WorkspaceShell({
    portalTitle,
    portalSubtitle,
    sections,
    children,
}: {
    portalTitle: string;
    portalSubtitle: string;
    sections: NavSection[];
    children: React.ReactNode;
}) {
    const page = usePage<SharedProps>();
    const { auth, flash, appName } = page.props;
    const currentPath = page.url.split('?')[0] ?? '/';
    const [sidebarOpen, setSidebarOpen] = useState(false);

    useEffect(() => {
        if (flash.success) {
            toast.success(flash.success);
        }
        if (flash.error) {
            toast.error(flash.error);
        }
        if (flash.warning) {
            toast.warning(flash.warning);
        }
    }, [flash.success, flash.error, flash.warning]);

    const permissions = auth.user?.permissions ?? [];

    const visibleSections = sections
        .map((section) => ({
            ...section,
            items: section.items.filter(
                (item) => !item.permission || permissions.includes(item.permission),
            ),
        }))
        .filter((section) => section.items.length > 0);

    const isItemActive = (item: NavItem): boolean => {
        if (item.exact) {
            return currentPath === item.href;
        }

        return currentPath === item.href || currentPath.startsWith(`${item.href}/`);
    };

    const handleLogout = (): void => {
        router.post('/logout');
    };

    const sidebarContent = (
        <div className="flex h-full flex-col bg-white border-r border-slate-200">
            <div className="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <Link href={auth.user?.portal_home || '/'} className="flex items-center gap-2.5 min-w-0">
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14533D] font-editorial text-base font-bold text-white">
                        KB
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-bold text-slate-900">{appName}</p>
                        <p className="truncate text-[11px] font-medium text-slate-500">{portalTitle}</p>
                    </div>
                </Link>
                <button
                    type="button"
                    onClick={() => setSidebarOpen(false)}
                    aria-label="Tutup menu samping"
                    className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                >
                    <X className="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <nav aria-label={`Menu ${portalTitle}`} className="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                {visibleSections.map((section) => (
                    <div key={section.title}>
                        <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            {section.title}
                        </p>
                        <ul className="mt-1.5 space-y-0.5">
                            {section.items.map((item) => {
                                const Icon = item.icon;
                                const active = isItemActive(item);

                                return (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            prefetch
                                            onClick={() => setSidebarOpen(false)}
                                            aria-current={active ? 'page' : undefined}
                                            className={cn(
                                                'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                                active
                                                    ? 'bg-[#E9F3EE] text-[#14533D] font-semibold'
                                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                                            )}
                                        >
                                            <Icon
                                                className={cn(
                                                    'h-4 w-4 shrink-0',
                                                    active ? 'text-[#14533D]' : 'text-slate-400',
                                                )}
                                                aria-hidden="true"
                                            />
                                            <span className="truncate">{item.label}</span>
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ))}
            </nav>

            <div className="border-t border-slate-200 p-3 space-y-1">
                <Link
                    href="/"
                    className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                >
                    <ExternalLink className="h-4 w-4 text-slate-400" aria-hidden="true" />
                    Lihat Website Publik
                </Link>
                <Link
                    href="/akun/profil"
                    className={cn(
                        'flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium',
                        currentPath === '/akun/profil'
                            ? 'bg-[#E9F3EE] text-[#14533D] font-semibold'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    )}
                >
                    <UserCog className="h-4 w-4 text-slate-400" aria-hidden="true" />
                    Pengaturan Akun
                </Link>
                <button
                    type="button"
                    onClick={handleLogout}
                    className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50"
                >
                    <LogOut className="h-4 w-4" aria-hidden="true" />
                    Keluar Sesi
                </button>
            </div>
        </div>
    );

    return (
        <div className="min-h-dvh bg-[#F8FAFC] text-slate-900 lg:grid lg:grid-cols-[260px_1fr]">
            {/* Desktop Sidebar */}
            <aside className="hidden lg:block lg:sticky lg:top-0 lg:h-dvh">{sidebarContent}</aside>

            {/* Mobile Sidebar Overlay */}
            {sidebarOpen && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div
                        className="fixed inset-0 bg-slate-950/50"
                        onClick={() => setSidebarOpen(false)}
                        aria-hidden="true"
                    />
                    <aside className="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw]">
                        {sidebarContent}
                    </aside>
                </div>
            )}

            <div className="flex min-w-0 flex-col">
                <header className="sticky top-0 z-30 flex items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur-sm sm:px-6">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            aria-label="Buka menu navigasi"
                            className="rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-100 lg:hidden"
                        >
                            <Menu className="h-5 w-5" aria-hidden="true" />
                        </button>
                        <div className="min-w-0">
                            <p className="truncate text-sm font-bold text-slate-900">{portalTitle}</p>
                            <p className="truncate text-xs text-slate-500">{portalSubtitle}</p>
                        </div>
                    </div>

                    {auth.user && (
                        <div className="flex items-center gap-3">
                            <div className="hidden text-right sm:block">
                                <p className="text-sm font-semibold text-slate-900 leading-tight">{auth.user.name}</p>
                                <p className="text-xs text-[#14533D] font-medium">{auth.user.role_label}</p>
                            </div>
                            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#E9F3EE] text-xs font-bold text-[#14533D]">
                                {auth.user.name
                                    .split(' ')
                                    .slice(0, 2)
                                    .map((part) => part[0])
                                    .join('')
                                    .toUpperCase()}
                            </div>
                        </div>
                    )}
                </header>

                <main className="flex-1 p-4 sm:p-6 lg:p-8">{children}</main>
            </div>
        </div>
    );
}

export const ADMIN_NAV_SECTIONS: NavSection[] = [
    {
        title: 'Ringkasan',
        items: [{ label: 'Dashboard Manajemen', href: '/admin', icon: LayoutDashboard, exact: true }],
    },
    {
        title: 'PPDB, Kesiswaan & Pendidik',
        items: [
            { label: 'Pendaftaran PPDB', href: '/admin/ppdb', icon: ClipboardCheck, permission: 'ppdb.view' },
            { label: 'Buku Induk Warga Belajar', href: '/admin/warga-belajar', icon: IdCard, permission: 'students.view' },
            { label: 'Rombongan Belajar', href: '/admin/rombel', icon: Layers, permission: 'study_groups.view' },
            { label: 'Manajemen Tutor & PTK', href: '/admin/tutor', icon: UserCheck, permission: 'tutors.view' },
        ],
    },
    {
        title: 'Akademik & Kurikulum',
        items: [
            { label: 'Periode & Fase SKK', href: '/admin/akademik/periode', icon: CalendarRange, permission: 'curriculum.view' },
            { label: 'Kurikulum Merdeka & SKK', href: '/admin/akademik/kurikulum', icon: FileSpreadsheet, permission: 'curriculum.view' },
            { label: 'Jadwal Belajar 3 Modus', href: '/admin/akademik/jadwal', icon: CalendarClock, permission: 'schedules.view' },
            { label: 'Monitoring Presensi & Jurnal', href: '/admin/akademik/presensi-jurnal', icon: ClipboardList, permission: 'attendance.monitor' },
            { label: 'Penilaian & e-Rapor', href: '/admin/penilaian-rapor', icon: Award, permission: 'erapor.view' },
            { label: 'UPK & Kelulusan', href: '/admin/kelulusan-upk', icon: FileBadge2, permission: 'upk.manage' },
        ],
    },
    {
        title: 'Keuangan & Dana BOP',
        items: [
            { label: 'Tagihan & Pembayaran WB', href: '/admin/keuangan/tagihan', icon: Receipt, permission: 'finance.view' },
            { label: 'Beasiswa & Subsidi WB', href: '/admin/keuangan/beasiswa', icon: HandHeart, permission: 'scholarships.view' },
            { label: 'Dana BOP & RKAS', href: '/admin/keuangan/bop', icon: Landmark, permission: 'bop.view' },
            { label: 'Buku Kas Umum & Jurnal', href: '/admin/keuangan/kas-jurnal', icon: Banknote, permission: 'finance.view' },
        ],
    },
    {
        title: 'Persuratan, Alumni & Pelaporan',
        items: [
            { label: 'Persuratan & Pengajuan WB', href: '/admin/persuratan', icon: MailCheck, permission: 'letters.view' },
            { label: 'Alumni & Tracer Study', href: '/admin/alumni-tracer', icon: TrendingUp, permission: 'alumni.view' },
            { label: 'Pusat Ekspor & Akreditasi', href: '/admin/ekspor', icon: FileSpreadsheet, permission: 'exports.view' },
        ],
    },
    {
        title: 'Kelembagaan & Sarpras',
        items: [
            { label: 'Profil & Legalitas PKBM', href: '/admin/profil-lembaga', icon: Building2, permission: 'institution.view' },
            { label: 'Program Pendidikan', href: '/admin/program-pendidikan', icon: GraduationCap, permission: 'programs.manage' },
            { label: 'Sarpras, Ruang & TBM', href: '/admin/sarpras', icon: Warehouse, permission: 'facilities.view' },
        ],
    },
    {
        title: 'CMS Website Publik',
        items: [
            { label: 'Berita & Pengumuman', href: '/admin/cms/artikel', icon: FileText, permission: 'cms.manage' },
            { label: 'Agenda Kegiatan', href: '/admin/cms/agenda', icon: CalendarDays, permission: 'cms.manage' },
            { label: 'Galeri Kegiatan', href: '/admin/cms/galeri', icon: Image, permission: 'cms.manage' },
            { label: 'Unduhan Publik', href: '/admin/cms/unduhan', icon: Download, permission: 'cms.manage' },
            { label: 'FAQ Masyarakat', href: '/admin/cms/faq', icon: HelpCircle, permission: 'cms.manage' },
            { label: 'Testimoni Alumni', href: '/admin/cms/testimoni', icon: MessageSquareQuote, permission: 'cms.manage' },
            { label: 'Kategori Konten', href: '/admin/cms/kategori', icon: Tags, permission: 'cms.manage' },
            { label: 'Kotak Pesan Publik', href: '/admin/kotak-pesan', icon: Inbox, permission: 'inquiries.manage' },
        ],
    },
    {
        title: 'Tata Kelola & Keamanan',
        items: [
            { label: 'Pengguna & Role RBAC', href: '/admin/pengguna', icon: Users, permission: 'users.manage' },
            { label: 'Log Aktivitas Audit', href: '/admin/audit-log', icon: History, permission: 'audit.view' },
        ],
    },
];

export const TUTOR_NAV_SECTIONS: NavSection[] = [
    {
        title: 'Workspace Pendidik',
        items: [
            { label: 'Ringkasan Tutor', href: '/tutor', icon: LayoutDashboard, exact: true },
            { label: 'Jadwal Mengajar', href: '/tutor/jadwal', icon: CalendarClock },
            { label: 'Presensi & Jurnal Mengajar', href: '/tutor/jurnal', icon: ClipboardList },
            { label: 'Bank Modul & Penugasan', href: '/tutor/modul-tugas', icon: FolderOpen },
            { label: 'Penilaian SKK & Rapor', href: '/tutor/penilaian', icon: Award },
            { label: 'Peminjaman Ruang Belajar', href: '/tutor/peminjaman-ruang', icon: Warehouse },
        ],
    },
];

export const BELAJAR_NAV_SECTIONS: NavSection[] = [
    {
        title: 'Portal Warga Belajar',
        items: [
            { label: 'Beranda Belajar', href: '/belajar', icon: BookOpen, exact: true },
            { label: 'Jadwal & Kehadiran', href: '/belajar/jadwal-kehadiran', icon: CalendarClock },
            { label: 'Modul Ajar & Tugas', href: '/belajar/modul-tugas', icon: FolderOpen },
            { label: 'Nilai, SKK & e-Rapor', href: '/belajar/nilai-rapor', icon: Award },
            { label: 'Tagihan & Kuitansi', href: '/belajar/keuangan', icon: Wallet },
            { label: 'Pengajuan Surat & Alumni', href: '/belajar/persuratan', icon: Send },
            { label: 'Katalog Buku TBM', href: '/belajar/tbm', icon: BookMarked },
        ],
    },
];

export function AdminLayout({ children }: { children: React.ReactNode }) {
    return (
        <WorkspaceShell
            portalTitle="Workspace Manajemen PKBM"
            portalSubtitle="Tata Kelola Kelembagaan, Sarpras & CMS Publik"
            sections={ADMIN_NAV_SECTIONS}
        >
            {children}
        </WorkspaceShell>
    );
}

export function TutorLayout({ children }: { children: React.ReactNode }) {
    return (
        <WorkspaceShell
            portalTitle="Workspace Pendidik / Tutor"
            portalSubtitle="Pendampingan Warga Belajar & Fasilitas Kelas"
            sections={TUTOR_NAV_SECTIONS}
        >
            {children}
        </WorkspaceShell>
    );
}

export function BelajarLayout({ children }: { children: React.ReactNode }) {
    return (
        <WorkspaceShell
            portalTitle="Portal Warga Belajar & Wali"
            portalSubtitle="Informasi Akademik, Agenda & Taman Bacaan Masyarakat"
            sections={BELAJAR_NAV_SECTIONS}
        >
            {children}
        </WorkspaceShell>
    );
}
