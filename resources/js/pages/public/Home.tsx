import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Award,
    Calendar,
    CheckCircle2,
    MapPin,
    MessageSquareQuote,
    Phone,
    ShieldCheck,
} from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal, labelKategoriProgram, labelModusBelajar, whatsappUrl } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface HomeProps {
    hero: {
        title: string;
        subtitle: string;
        banner_url: string | null;
        ppdb_is_open: boolean;
        ppdb_active_wave_label: string;
        ppdb_period_label: string | null;
        npsn: string;
        accreditation_grade: string;
    } | null;
    stats: {
        active_students: number;
        active_tutors: number;
        alumni_count: number;
        active_programs: number;
    };
    programs: Array<{
        id: number;
        code: string;
        slug: string;
        name: string;
        equivalency_label: string;
        category: string;
        summary: string;
        total_skk_target: number;
        learning_modes: string[];
        is_accepting_ppdb: boolean;
    }>;
    latestPosts: Array<{
        id: number;
        title: string;
        slug: string;
        type: string;
        excerpt: string;
        is_pinned: boolean;
        published_at: string | null;
        thumbnail_url: string | null;
        category: { name: string; slug: string } | null;
        author_name: string | null;
    }>;
    upcomingEvents: Array<{
        id: number;
        title: string;
        slug: string;
        location: string;
        learning_mode: string;
        starts_at: string;
        ends_at: string;
    }>;
    testimonials: Array<{
        id: number;
        alumni_name: string;
        program_label: string;
        current_occupation_or_campus: string;
        quote_text: string;
    }>;
}

export default function Home({
    hero,
    stats,
    programs,
    latestPosts,
    upcomingEvents,
    testimonials,
}: HomeProps) {
    const { site, auth } = usePage<SharedProps>().props;
    const institution = site.institution;

    return (
        <PublicLayout>
            <SeoHead
                title={institution?.seo_default_title}
                description={institution?.seo_default_description}
            />

            {/* Editorial Asymmetric Hero */}
            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:items-center lg:py-20 lg:px-8">
                    <div className="lg:col-span-7">
                        <div className="flex flex-wrap items-center gap-2">
                            {hero && (
                                <Badge tone="primary">
                                    <Award className="h-3.5 w-3.5" aria-hidden="true" />
                                    Akreditasi BAN-PDM {hero.accreditation_grade}
                                </Badge>
                            )}
                            {hero?.ppdb_is_open && (
                                <Badge tone="accent">
                                    {hero.ppdb_active_wave_label}
                                </Badge>
                            )}
                        </div>

                        <h1 className="mt-5 font-editorial text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl lg:text-[2.85rem] lg:leading-[1.15]">
                            {hero?.title || 'Pendidikan Kesetaraan Bermutu & Inklusif bagi Masyarakat'}
                        </h1>

                        <p className="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                            {hero?.subtitle}
                        </p>

                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <Button asChild variant="primary" size="lg">
                                <Link href="/ppdb">
                                    Daftar PPDB Sekarang
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="lg">
                                <Link href={auth.user ? auth.user.portal_home : '/login'}>
                                    {auth.user ? 'Buka Portal Saya' : 'Masuk Portal WB / Tutor'}
                                </Link>
                            </Button>
                        </div>

                        <div className="mt-8 grid grid-cols-2 gap-3 border-t border-[#E5E2DC] pt-6 sm:grid-cols-4">
                            <div>
                                <p className="font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {stats.active_students}
                                </p>
                                <p className="mt-0.5 text-xs font-medium text-slate-600">Warga Belajar Aktif</p>
                            </div>
                            <div>
                                <p className="font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {stats.active_tutors}
                                </p>
                                <p className="mt-0.5 text-xs font-medium text-slate-600">Tutor &amp; Instruktur</p>
                            </div>
                            <div>
                                <p className="font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {stats.alumni_count}
                                </p>
                                <p className="mt-0.5 text-xs font-medium text-slate-600">Lulusan / Alumni</p>
                            </div>
                            <div>
                                <p className="font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {stats.active_programs}
                                </p>
                                <p className="mt-0.5 text-xs font-medium text-slate-600">Program Aktif</p>
                            </div>
                        </div>
                    </div>

                    <div className="lg:col-span-5">
                        <div className="overflow-hidden rounded-2xl border border-[#E5E2DC] bg-[#FAF8F5]">
                            {hero?.banner_url && (
                                <img
                                    src={hero.banner_url}
                                    alt={institution?.name || 'Banner PKBM'}
                                    className="aspect-16/10 w-full object-cover"
                                />
                            )}
                            <div className="p-6 space-y-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                                            Identitas Resmi Satuan Pendidikan
                                        </p>
                                        <p className="mt-1 font-editorial text-lg font-bold text-slate-900">
                                            {institution?.name}
                                        </p>
                                    </div>
                                    <span className="rounded-md bg-[#E9F3EE] px-2.5 py-1 font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                        NPSN {hero?.npsn}
                                    </span>
                                </div>

                                <ul className="space-y-2 text-sm text-slate-700">
                                    <li className="flex items-start gap-2">
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <span>Ijazah Kesetaraan resmi negara tercatat pada Dapodik Kemendikdasmen.</span>
                                    </li>
                                    <li className="flex items-start gap-2">
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <span>Jadwal fleksibel: Tatap Muka, Tutorial Malam/Akhir Pekan, dan Mandiri.</span>
                                    </li>
                                    <li className="flex items-start gap-2">
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <span>Rapor &amp; SKL terverifikasi QR Code secara terbuka bagi kampus/perusahaan.</span>
                                    </li>
                                </ul>

                                <div className="flex flex-wrap gap-2 border-t border-[#E5E2DC] pt-4">
                                    <Link
                                        href="/profil"
                                        className="text-xs font-semibold text-[#14533D] hover:underline"
                                    >
                                        Lihat Legalitas &amp; Profil Lengkap &rarr;
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Programs Section */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                            Layanan Pendidikan Nonformal
                        </p>
                        <h2 className="mt-1 font-editorial text-2xl font-bold text-slate-900 sm:text-3xl">
                            Program Pendidikan &amp; Kecakapan Hidup
                        </h2>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href="/program">Lihat Semua Program</Link>
                    </Button>
                </div>

                <div className="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    {programs.map((program) => (
                        <article
                            key={program.id}
                            className="flex flex-col justify-between rounded-xl border border-[#E5E2DC] bg-white p-6 transition-colors hover:border-[#14533D]/40"
                        >
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <Badge tone={program.category === 'kesetaraan' ? 'primary' : 'accent'}>
                                        {program.equivalency_label}
                                    </Badge>
                                    {program.total_skk_target > 0 && (
                                        <span className="font-mono text-xs font-semibold text-slate-500 tabular-nums">
                                            Target {program.total_skk_target} SKK
                                        </span>
                                    )}
                                </div>
                                <h3 className="mt-4 font-editorial text-xl font-bold text-slate-900">
                                    <Link href={`/program/${program.slug}`} className="hover:text-[#14533D]">
                                        {program.name}
                                    </Link>
                                </h3>
                                <p className="mt-1 text-xs font-medium text-slate-500">
                                    {labelKategoriProgram(program.category)}
                                </p>
                                <p className="mt-3 text-sm leading-relaxed text-slate-600">{program.summary}</p>
                            </div>

                            <div className="mt-6 border-t border-slate-100 pt-4">
                                <div className="flex flex-wrap gap-1.5">
                                    {program.learning_modes.map((mode) => (
                                        <span
                                            key={mode}
                                            className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                        >
                                            {labelModusBelajar(mode)}
                                        </span>
                                    ))}
                                </div>
                                <div className="mt-4 flex items-center justify-between">
                                    <Link
                                        href={`/program/${program.slug}`}
                                        className="inline-flex items-center gap-1 text-sm font-semibold text-[#14533D] hover:underline"
                                    >
                                        Detail &amp; Syarat
                                        <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                    </Link>
                                    {program.is_accepting_ppdb && (
                                        <Link
                                            href={`/ppdb?program=${program.slug}`}
                                            className="text-xs font-semibold text-[#B85D19] hover:underline"
                                        >
                                            Info PPDB
                                        </Link>
                                    )}
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            {/* News & Upcoming Agenda */}
            <section className="border-y border-[#E5E2DC] bg-white">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:px-8">
                    <div className="lg:col-span-8">
                        <div className="flex items-end justify-between gap-4">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                                    Kabar Terbaru
                                </p>
                                <h2 className="mt-1 font-editorial text-2xl font-bold text-slate-900">
                                    Berita &amp; Pengumuman PKBM
                                </h2>
                            </div>
                            <Link href="/berita" className="text-sm font-semibold text-[#14533D] hover:underline">
                                Semua Berita &rarr;
                            </Link>
                        </div>

                        <div className="mt-6 grid gap-5 sm:grid-cols-2">
                            {latestPosts.map((post) => (
                                <article
                                    key={post.id}
                                    className="overflow-hidden rounded-xl border border-[#E5E2DC] bg-[#FAF8F5] flex flex-col"
                                >
                                    {post.thumbnail_url && (
                                        <img
                                            src={post.thumbnail_url}
                                            alt={post.title}
                                            className="aspect-16/9 w-full object-cover"
                                        />
                                    )}
                                    <div className="flex flex-1 flex-col justify-between p-5">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2 text-xs">
                                                <Badge tone={post.type === 'pengumuman' ? 'accent' : 'primary'}>
                                                    {post.type === 'pengumuman' ? 'Pengumuman' : 'Berita'}
                                                </Badge>
                                                <span className="text-slate-500">
                                                    {formatTanggal(post.published_at)}
                                                </span>
                                            </div>
                                            <h3 className="mt-3 font-editorial text-lg font-bold leading-snug text-slate-900">
                                                <Link href={`/berita/${post.slug}`} className="hover:text-[#14533D]">
                                                    {post.title}
                                                </Link>
                                            </h3>
                                            <p className="mt-2 line-clamp-3 text-sm text-slate-600">{post.excerpt}</p>
                                        </div>
                                        <Link
                                            href={`/berita/${post.slug}`}
                                            className="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-[#14533D] hover:underline"
                                        >
                                            Baca selengkapnya
                                            <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                        </Link>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </div>

                    <div className="lg:col-span-4">
                        <div className="flex items-end justify-between gap-4">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                                    Kalender Terdekat
                                </p>
                                <h2 className="mt-1 font-editorial text-2xl font-bold text-slate-900">
                                    Agenda Kegiatan
                                </h2>
                            </div>
                            <Link href="/agenda" className="text-sm font-semibold text-[#14533D] hover:underline">
                                Semua &rarr;
                            </Link>
                        </div>

                        <div className="mt-6 space-y-3">
                            {upcomingEvents.map((event) => (
                                <div
                                    key={event.id}
                                    className="rounded-xl border border-[#E5E2DC] bg-[#FAF8F5] p-4"
                                >
                                    <div className="flex items-center gap-2 text-xs font-semibold text-[#14533D]">
                                        <Calendar className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>{formatTanggal(event.starts_at, true)} WIB</span>
                                    </div>
                                    <h3 className="mt-2 text-sm font-bold text-slate-900 leading-snug">
                                        {event.title}
                                    </h3>
                                    <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                        <span className="inline-flex items-center gap-1">
                                            <MapPin className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                                            {event.location}
                                        </span>
                                        <Badge tone="neutral">{labelModusBelajar(event.learning_mode)}</Badge>
                                    </div>
                                </div>
                            ))}
                        </div>

                        <div className="mt-6 rounded-xl border border-[#14533D]/20 bg-[#E9F3EE] p-5">
                            <div className="flex items-center gap-2 text-sm font-bold text-[#14533D]">
                                <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                                Verifikasi Keaslian Dokumen
                            </div>
                            <p className="mt-1.5 text-xs leading-relaxed text-slate-700">
                                Pihak kampus, instansi, atau perusahaan dapat memverifikasi keaslian Rapor Kesetaraan, SKL, dan surat resmi menggunakan kode QR.
                            </p>
                            <Button asChild variant="primary" size="sm" className="mt-3 w-full">
                                <Link href="/verifikasi">Buka Layanan Verifikasi QR</Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            {/* Curated Alumni Testimonials */}
            {testimonials.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                    <div className="max-w-2xl">
                        <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                            Jejak Lulusan
                        </p>
                        <h2 className="mt-1 font-editorial text-2xl font-bold text-slate-900 sm:text-3xl">
                            Cerita Nyata Alumni &amp; Warga Belajar
                        </h2>
                    </div>

                    <div className="mt-8 grid gap-5 md:grid-cols-2">
                        {testimonials.map((item) => (
                            <figure
                                key={item.id}
                                className="flex flex-col justify-between rounded-xl border border-[#E5E2DC] bg-white p-6"
                            >
                                <div>
                                    <MessageSquareQuote className="h-6 w-6 text-[#B85D19]" aria-hidden="true" />
                                    <blockquote className="mt-3 text-sm leading-relaxed text-slate-700">
                                        &ldquo;{item.quote_text}&rdquo;
                                    </blockquote>
                                </div>
                                <figcaption className="mt-5 border-t border-slate-100 pt-4">
                                    <p className="text-sm font-bold text-slate-900">{item.alumni_name}</p>
                                    <p className="text-xs font-semibold text-[#14533D]">{item.program_label}</p>
                                    <p className="text-xs text-slate-500">{item.current_occupation_or_campus}</p>
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                </section>
            )}

            {/* Quick Contact Callout */}
            {institution && (
                <section className="mx-auto max-w-7xl px-4 pb-6 sm:px-6 lg:px-8">
                    <div className="rounded-2xl bg-[#14533D] px-6 py-10 text-white sm:px-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                        <div className="max-w-2xl">
                            <p className="text-xs font-bold uppercase tracking-wider text-amber-300">
                                Konsultasi Pendaftaran &amp; Layanan Masyarakat
                            </p>
                            <h2 className="mt-1 font-editorial text-2xl font-bold">
                                Ingin Melanjutkan Pendidikan atau Bertanya Soal Penyetaraan SKK?
                            </h2>
                            <p className="mt-2 text-sm text-emerald-100">
                                Sekretariat kami melayani konsultasi gratis setiap {institution.service_hours}.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild variant="accent" size="lg">
                                <a
                                    href={whatsappUrl(
                                        institution.whatsapp_number,
                                        'Halo Sekretariat PKBM Karsa Belajar Nusantara, saya ingin berkonsultasi mengenai pendaftaran Warga Belajar.',
                                    )}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Phone className="h-4 w-4" aria-hidden="true" />
                                    Hubungi via WhatsApp
                                </a>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                size="lg"
                                className="border-white/30 bg-white/10 text-white hover:bg-white/20"
                            >
                                <Link href="/kontak">Kirim Pesan Tertulis</Link>
                            </Button>
                        </div>
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}
