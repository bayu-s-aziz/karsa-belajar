import { Link } from '@inertiajs/react';
import { CheckCircle2, Download, FileCheck2, MapPin, Phone } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { cn, labelModusBelajar, whatsappUrl } from '@/lib/utils';

interface PpdbInfoProps {
    ppdb: {
        is_open: boolean;
        active_wave_label: string;
        period_label: string | null;
        information_html: string | null;
        whatsapp_number: string;
        phone: string;
        service_hours: string;
        address: string;
        city: string;
    } | null;
    programs: Array<{
        id: number;
        code: string;
        slug: string;
        name: string;
        equivalency_label: string;
        target_age_description: string;
        learning_modes: string[];
        duration_description: string;
        total_skk_target: number;
        requirements: string[];
        is_accepting_ppdb: boolean;
    }>;
    selectedProgramSlug: string;
    brochureUrl: string | null;
}

export default function PpdbInfo({
    ppdb,
    programs,
    selectedProgramSlug,
    brochureUrl,
}: PpdbInfoProps) {
    return (
        <PublicLayout>
            <SeoHead
                title="Informasi & Pendaftaran PPDB"
                description="Informasi resmi gelombang Penerimaan Warga Belajar Baru (PPDB) Paket A, Paket B, Paket C, Keaksaraan, dan Kursus Keterampilan."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge tone={ppdb?.is_open ? 'success' : 'warning'}>
                            {ppdb?.is_open ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup Sementara'}
                        </Badge>
                        {ppdb && <Badge tone="accent">{ppdb.active_wave_label}</Badge>}
                    </div>

                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Penerimaan Warga Belajar Baru (PPDB)
                    </h1>
                    {ppdb?.period_label && (
                        <p className="mt-2 text-sm font-semibold text-[#14533D]">
                            Periode Pendaftaran: {ppdb.period_label}
                        </p>
                    )}

                    {ppdb?.information_html && (
                        <div
                            className="prose-editorial mt-4 max-w-3xl text-sm"
                            dangerouslySetInnerHTML={{ __html: ppdb.information_html }}
                        />
                    )}

                    <div className="mt-6 flex flex-wrap gap-3">
                        {ppdb && (
                            <Button asChild variant="accent" size="lg">
                                <a
                                    href={whatsappUrl(
                                        ppdb.whatsapp_number,
                                        `Halo Sekretariat Karsa Belajar, saya ingin mendaftar PPDB (${ppdb.active_wave_label}).`,
                                    )}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Phone className="h-4 w-4" aria-hidden="true" />
                                    Daftar / Konsultasi via WhatsApp Resmi
                                </a>
                            </Button>
                        )}
                        {brochureUrl && (
                            <Button asChild variant="outline" size="lg">
                                <a href={brochureUrl}>
                                    <Download className="h-4 w-4" aria-hidden="true" />
                                    Unduh Brosur PPDB (PDF)
                                </a>
                            </Button>
                        )}
                        <Button asChild variant="outline" size="lg">
                            <Link href="/kontak">Kirim Pertanyaan PPDB</Link>
                        </Button>
                    </div>
                </div>
            </section>

            <div className="mx-auto max-w-7xl space-y-10 px-4 py-12 sm:px-6 lg:px-8">
                {/* Registration Steps */}
                <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {[
                        ['01', 'Siapkan Berkas Dasar', 'KK, Akta Lahir/KTP, Pas Foto, serta Ijazah/Rapor terakhir bagi jenjang lanjutan atau pindahan.'],
                        ['02', 'Konsultasi Penempatan Fase', 'Tim Operator Dapodik menilai riwayat pendidikan untuk menentukan Tingkatan/Fase & target SKK.'],
                        ['03', 'Verifikasi & Subsidi BOP', 'Verifikasi kelengkapan dokumen serta penentuan pembebasan biaya penuh bagi penerima subsidi BOP.'],
                        ['04', 'Aktif Belajar & Akun Portal', 'Penerbitan NIS lokal, penempatan Rombel, pembagian modul, serta aktivasi akun Portal Belajar.'],
                    ].map(([num, title, desc]) => (
                        <div key={num} className="rounded-xl border border-[#E5E2DC] bg-white p-5">
                            <span className="font-mono text-xs font-bold text-[#B85D19]">TAHAP {num}</span>
                            <h2 className="mt-2 text-base font-bold text-slate-900">{title}</h2>
                            <p className="mt-1.5 text-xs leading-relaxed text-slate-600">{desc}</p>
                        </div>
                    ))}
                </section>

                {/* Requirements per Program */}
                <section>
                    <h2 className="font-editorial text-2xl font-bold text-slate-900">
                        Persyaratan &amp; Pilihan Program Terbuka
                    </h2>
                    <div className="mt-6 grid gap-5 lg:grid-cols-2">
                        {programs.map((program) => {
                            const highlighted = selectedProgramSlug === program.slug;

                            return (
                                <div
                                    key={program.id}
                                    className={cn(
                                        'rounded-xl border bg-white p-6',
                                        highlighted
                                            ? 'border-[#14533D] ring-2 ring-[#14533D]/20'
                                            : 'border-[#E5E2DC]',
                                    )}
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <Badge tone={program.is_accepting_ppdb ? 'primary' : 'neutral'}>
                                            {program.equivalency_label}
                                        </Badge>
                                        {highlighted && <Badge tone="accent">Program Pilihan Anda</Badge>}
                                    </div>
                                    <h3 className="mt-3 font-editorial text-xl font-bold text-slate-900">
                                        {program.name}
                                    </h3>
                                    <p className="mt-1 text-xs text-slate-600">{program.target_age_description}</p>

                                    <div className="mt-4 flex flex-wrap gap-1.5">
                                        {program.learning_modes.map((mode) => (
                                            <span
                                                key={mode}
                                                className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                            >
                                                {labelModusBelajar(mode)}
                                            </span>
                                        ))}
                                    </div>

                                    <div className="mt-4 border-t border-slate-100 pt-4">
                                        <p className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-800">
                                            <FileCheck2 className="h-3.5 w-3.5 text-[#B85D19]" aria-hidden="true" />
                                            Berkas Persyaratan:
                                        </p>
                                        <ul className="mt-2 space-y-1.5 text-xs text-slate-700">
                                            {program.requirements.map((req, idx) => (
                                                <li key={idx} className="flex items-start gap-2">
                                                    <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#14533D]" aria-hidden="true" />
                                                    <span>{req}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>

                {ppdb && (
                    <section className="rounded-xl border border-[#E5E2DC] bg-white p-6 flex flex-wrap items-center justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <MapPin className="mt-0.5 h-5 w-5 text-[#14533D]" aria-hidden="true" />
                            <div className="text-sm">
                                <p className="font-bold text-slate-900">Pendaftaran Langsung di Sekretariat PKBM</p>
                                <p className="text-slate-600">
                                    {ppdb.address}, {ppdb.city} &bull; {ppdb.service_hours}
                                </p>
                            </div>
                        </div>
                        <span className="font-mono text-sm font-semibold text-[#14533D] tabular-nums">{ppdb.phone}</span>
                    </section>
                )}
            </div>
        </PublicLayout>
    );
}
