import { Link } from '@inertiajs/react';
import { ArrowRight, Clock, GraduationCap, Users } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { labelKategoriProgram, labelModusBelajar } from '@/lib/utils';

interface ProgramsIndexProps {
    programs: Array<{
        id: number;
        code: string;
        slug: string;
        name: string;
        equivalency_label: string;
        category: string;
        target_age_description: string;
        learning_modes: string[];
        duration_description: string;
        total_skk_target: number;
        summary: string;
        is_accepting_ppdb: boolean;
        active_students_count: number;
    }>;
}

export default function ProgramsIndex({ programs }: ProgramsIndexProps) {
    return (
        <PublicLayout>
            <SeoHead
                title="Program Pendidikan"
                description="Daftar lengkap layanan Pendidikan Kesetaraan Paket A, Paket B, Paket C, Pendidikan Keaksaraan, dan Kursus Kecakapan Hidup."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Kurikulum Merdeka Pendidikan Nonformal</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Program Pendidikan PKBM
                    </h1>
                    <p className="mt-3 max-w-3xl text-base text-slate-600">
                        Pilih layanan belajar sesuai jenjang pendidikan, kebutuhan usia, maupun keterampilan kerja yang ingin Anda bangun.
                    </p>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="space-y-6">
                    {programs.map((program) => (
                        <article
                            key={program.id}
                            className="rounded-2xl border border-[#E5E2DC] bg-white p-6 sm:p-8 grid gap-6 lg:grid-cols-12 lg:items-center"
                        >
                            <div className="lg:col-span-8">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone={program.category === 'kesetaraan' ? 'primary' : 'accent'}>
                                        {program.equivalency_label}
                                    </Badge>
                                    <Badge tone="neutral">{labelKategoriProgram(program.category)}</Badge>
                                    {program.is_accepting_ppdb && <Badge tone="success">Pendaftaran Dibuka</Badge>}
                                </div>

                                <h2 className="mt-3 font-editorial text-2xl font-bold text-slate-900">
                                    <Link href={`/program/${program.slug}`} className="hover:text-[#14533D]">
                                        {program.name}
                                    </Link>
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">{program.summary}</p>

                                <div className="mt-4 grid gap-3 sm:grid-cols-3 text-xs text-slate-600">
                                    <div className="flex items-start gap-2">
                                        <GraduationCap className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <div>
                                            <p className="font-semibold text-slate-800">Target SKK</p>
                                            <p className="font-mono tabular-nums">{program.total_skk_target} SKK</p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-2">
                                        <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <div>
                                            <p className="font-semibold text-slate-800">Durasi</p>
                                            <p>{program.duration_description}</p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-2">
                                        <Users className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <div>
                                            <p className="font-semibold text-slate-800">WB Aktif</p>
                                            <p className="font-mono tabular-nums">{program.active_students_count} orang</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="lg:col-span-4 flex flex-col gap-3 lg:border-l lg:border-slate-100 lg:pl-6">
                                <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Modus Pembelajaran
                                </p>
                                <div className="flex flex-wrap gap-1.5">
                                    {program.learning_modes.map((mode) => (
                                        <span
                                            key={mode}
                                            className="rounded-md bg-[#FAF8F5] border border-[#E5E2DC] px-2.5 py-1 text-xs font-medium text-slate-700"
                                        >
                                            {labelModusBelajar(mode)}
                                        </span>
                                    ))}
                                </div>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    <Button asChild variant="primary" size="sm" className="flex-1">
                                        <Link href={`/program/${program.slug}`}>
                                            Lihat Detail
                                            <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                        </Link>
                                    </Button>
                                    {program.is_accepting_ppdb && (
                                        <Button asChild variant="accent" size="sm" className="flex-1">
                                            <Link href={`/ppdb?program=${program.slug}`}>Daftar PPDB</Link>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            </section>
        </PublicLayout>
    );
}
