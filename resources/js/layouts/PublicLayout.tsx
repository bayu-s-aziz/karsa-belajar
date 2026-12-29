import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    CheckCircle2,
    LogIn,
    Menu,
    Phone,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { cn, whatsappUrl } from '@/lib/utils';
import type { SharedProps } from '@/types';

const PUBLIC_NAV_ITEMS = [
    { href: '/', label: 'Beranda', exact: true },
    { href: '/profil', label: 'Profil & Legalitas', exact: false },
    { href: '/program', label: 'Program', exact: false },
    { href: '/berita', label: 'Berita', exact: false },
    { href: '/agenda', label: 'Agenda', exact: false },
    { href: '/galeri', label: 'Galeri', exact: false },
    { href: '/unduhan', label: 'Unduhan', exact: false },
    { href: '/faq', label: 'FAQ', exact: false },
    { href: '/kontak', label: 'Kontak', exact: false },
];

export default function PublicLayout({ children }: { children: React.ReactNode }) {
    const page = usePage<SharedProps>();
    const { auth, site, flash, appName } = page.props;
    const currentUrl = page.url.split('?')[0] ?? '/';
    const [mobileOpen, setMobileOpen] = useState(false);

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

    const institution = site.institution;

    const isActive = (href: string, exact: boolean): boolean => {
        if (exact) {
            return currentUrl === href;
        }

        return currentUrl === href || currentUrl.startsWith(`${href}/`);
    };

    return (
        <div className="min-h-dvh flex flex-col bg-[#FAF8F5] text-slate-900">
            <a
                href="#konten-utama"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#14533D] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
            >
                Langsung ke konten utama
            </a>

            {/* Official Institution Credential Strip */}
            <div className="bg-[#14533D] text-white/95 text-xs">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                        {institution && (
                            <>
                                <span className="inline-flex items-center gap-1.5 font-medium tabular-nums">
                                    <Building2 className="h-3.5 w-3.5 text-amber-300" aria-hidden="true" />
                                    NPSN {institution.npsn}
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <CheckCircle2 className="h-3.5 w-3.5 text-emerald-300" aria-hidden="true" />
                                    Akreditasi BAN-PDM: <strong>{institution.accreditation_grade}</strong>
                                </span>
                            </>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                        {institution?.ppdb_is_open && (
                            <Link
                                href="/ppdb"
                                className="font-semibold text-amber-200 underline decoration-amber-200/60 underline-offset-4 hover:text-white"
                            >
                                PPDB Dibuka: {institution.ppdb_active_wave_label}
                            </Link>
                        )}
                        <Link href="/verifikasi" className="inline-flex items-center gap-1 text-white/90 hover:text-white">
                            <ShieldCheck className="h-3.5 w-3.5" aria-hidden="true" />
                            Verifikasi Dokumen QR
                        </Link>
                    </div>
                </div>
            </div>

            {/* Primary Editorial Header */}
            <header className="sticky top-0 z-40 border-b border-[#E5E2DC] bg-white/95 backdrop-blur-sm">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-3 min-w-0">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#14533D] text-white font-editorial text-lg font-bold">
                            KB
                        </div>
                        <div className="min-w-0">
                            <p className="truncate font-editorial text-base font-bold leading-tight text-slate-900">
                                {institution?.short_name || appName}
                            </p>
                            <p className="truncate text-[11px] font-medium text-slate-600">
                                {institution?.name || 'Pusat Kegiatan Belajar Masyarakat'}
                            </p>
                        </div>
                    </Link>

                    <nav aria-label="Navigasi Utama" className="hidden xl:flex items-center gap-1">
                        {PUBLIC_NAV_ITEMS.map((item) => {
                            const active = isActive(item.href, item.exact);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                        active
                                            ? 'bg-[#E9F3EE] text-[#14533D] font-semibold underline decoration-[#14533D] decoration-2 underline-offset-4'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="flex items-center gap-2">
                        <Button asChild variant="accent" size="sm" className="hidden sm:inline-flex">
                            <Link href="/ppdb">Info &amp; Daftar PPDB</Link>
                        </Button>
                        {auth.user ? (
                            <Button asChild variant="primary" size="sm">
                                <Link href={auth.user.portal_home}>
                                    <BookOpen className="h-4 w-4" aria-hidden="true" />
                                    Buka Portal
                                </Link>
                            </Button>
                        ) : (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/login">
                                    <LogIn className="h-4 w-4" aria-hidden="true" />
                                    Masuk Portal
                                </Link>
                            </Button>
                        )}
                        <button
                            type="button"
                            onClick={() => setMobileOpen((prev) => !prev)}
                            aria-expanded={mobileOpen}
                            aria-controls="navigasi-seluler"
                            aria-label={mobileOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'}
                            className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 xl:hidden"
                        >
                            {mobileOpen ? <X className="h-5 w-5" aria-hidden="true" /> : <Menu className="h-5 w-5" aria-hidden="true" />}
                        </button>
                    </div>
                </div>

                {/* Mobile Navigation Drawer */}
                {mobileOpen && (
                    <nav
                        id="navigasi-seluler"
                        aria-label="Navigasi Seluler"
                        className="border-t border-[#E5E2DC] bg-white px-4 py-4 xl:hidden"
                    >
                        <ul className="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
                            {PUBLIC_NAV_ITEMS.map((item) => {
                                const active = isActive(item.href, item.exact);

                                return (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            onClick={() => setMobileOpen(false)}
                                            aria-current={active ? 'page' : undefined}
                                            className={cn(
                                                'block rounded-lg px-3 py-2 text-sm font-medium',
                                                active
                                                    ? 'bg-[#E9F3EE] text-[#14533D] font-semibold'
                                                    : 'text-slate-700 hover:bg-slate-100',
                                            )}
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                        <div className="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                            <Button asChild variant="accent" size="sm" className="flex-1">
                                <Link href="/ppdb" onClick={() => setMobileOpen(false)}>
                                    Daftar PPDB
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="sm" className="flex-1">
                                <Link href="/ppdb/cek-status" onClick={() => setMobileOpen(false)}>
                                    Cek Status PPDB
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="sm" className="flex-1">
                                <Link href="/verifikasi" onClick={() => setMobileOpen(false)}>
                                    Verifikasi QR
                                </Link>
                            </Button>
                        </div>
                    </nav>
                )}
            </header>

            <main id="konten-utama" className="flex-1">
                {children}
            </main>

            {/* Footer */}
            <footer className="mt-20 border-t border-[#E5E2DC] bg-[#102A20] text-slate-200">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-4 lg:px-8">
                    <div className="lg:col-span-2">
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#B85D19] font-editorial text-lg font-bold text-white">
                                KB
                            </div>
                            <div>
                                <p className="font-editorial text-lg font-bold text-white">
                                    {institution?.name || appName}
                                </p>
                                <p className="text-xs text-emerald-200 tabular-nums">
                                    NPSN {institution?.npsn || '-'} &bull; Akreditasi BAN-PDM {institution?.accreditation_grade || '-'}
                                </p>
                            </div>
                        </div>
                        <p className="mt-4 max-w-lg text-sm leading-relaxed text-slate-300">
                            {institution?.tagline ||
                                'Lembaga Pendidikan Nonformal dan Kesetaraan resmi untuk layanan Paket A, Paket B, Paket C, Keaksaraan, Kecakapan Hidup, dan TBM.'}
                        </p>
                        {institution && (
                            <div className="mt-5 space-y-1.5 text-sm text-slate-300">
                                <p>
                                    {institution.address}, {institution.city}, {institution.province}
                                </p>
                                <p>{institution.service_hours}</p>
                                <div className="flex flex-wrap items-center gap-4 pt-2">
                                    <a
                                        href={whatsappUrl(
                                            institution.whatsapp_number,
                                            'Halo Sekretariat Karsa Belajar, saya ingin menanyakan informasi program pendidikan.',
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1.5 font-semibold text-amber-300 hover:text-amber-200"
                                    >
                                        <Phone className="h-4 w-4" aria-hidden="true" />
                                        WhatsApp Layanan Resmi
                                    </a>
                                    <span className="text-slate-400 tabular-nums">{institution.phone}</span>
                                </div>
                            </div>
                        )}
                    </div>

                    <div>
                        <h2 className="text-xs font-bold uppercase tracking-wider text-emerald-300">
                            Program Pendidikan
                        </h2>
                        <ul className="mt-4 space-y-2.5 text-sm">
                            {site.navPrograms.map((program) => (
                                <li key={program.id}>
                                    <Link
                                        href={`/program/${program.slug}`}
                                        className="text-slate-300 hover:text-white transition-colors"
                                    >
                                        {program.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div>
                        <h2 className="text-xs font-bold uppercase tracking-wider text-emerald-300">
                            Layanan Publik &amp; Portal
                        </h2>
                        <ul className="mt-4 space-y-2.5 text-sm">
                            <li>
                                <Link href="/ppdb" className="text-slate-300 hover:text-white">
                                    Informasi &amp; Pendaftaran PPDB
                                </Link>
                            </li>
                            <li>
                                <Link href="/ppdb/cek-status" className="text-slate-300 hover:text-white">
                                    Cek Status Pendaftaran PPDB
                                </Link>
                            </li>
                            <li>
                                <Link href="/verifikasi" className="text-slate-300 hover:text-white">
                                    Verifikasi QR Rapor &amp; SKL
                                </Link>
                            </li>
                            <li>
                                <Link href="/unduhan" className="text-slate-300 hover:text-white">
                                    Unduhan Brosur &amp; Panduan
                                </Link>
                            </li>
                            <li>
                                <Link href="/faq" className="text-slate-300 hover:text-white">
                                    Tanya Jawab (FAQ)
                                </Link>
                            </li>
                            <li>
                                <Link href="/login" className="text-slate-300 hover:text-white">
                                    Masuk Portal Warga Belajar / Tutor
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-white/10">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-slate-400 sm:px-6 lg:px-8">
                        <p>
                            &copy; {new Date().getFullYear()} {institution?.name || appName}. Sistem Informasi Terpadu{' '}
                            <strong className="text-slate-200">{appName}</strong>.
                        </p>
                        <a href="/sitemap.xml" className="hover:text-slate-200">
                            Peta Situs XML
                        </a>
                    </div>
                </div>
            </footer>
        </div>
    );
}
