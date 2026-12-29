import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CheckCircle2, FileCheck2, GraduationCap } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { labelKategoriProgram, labelModusBelajar } from '@/lib/utils';

interface ProgramShowProps {
    program: {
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
        requirements: string[];
        curriculum_highlights: string[];
        summary: string;
        body_html: string;
        is_accepting_ppdb: boolean;
        meta_title: string;
        meta_description: string;
        levels: Array<{
            id: number;
            code: string;
            name: string;
            phase_code: string;
            grade_equivalent: number | null;
            min_skk_required: number;
        }>;
    };
    otherPrograms: Array<{
        id: number;
        slug: string;
        name: string;
        equivalency_label: string;
    }>;
}

export default function ProgramShow({ program, otherPrograms }: ProgramShowProps) {
    return (
        <PublicLayout>
            <SeoHead title={program.meta_title} description={program.meta_description} />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <Link
                        href="/program"
                        className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                        Kembali ke Daftar Program
                    </Link>

                    <div className="mt-4 flex flex-wrap items-center gap-2">
                        <Badge tone="primary">{program.equivalency_label}</Badge>
                        <Badge tone="neutral">{labelKategoriProgram(program.category)}</Badge>
                        {program.total_skk_target > 0 && (
                            <Badge tone="accent" className="font-mono tabular-nums">
                                Total {program.total_skk_target} SKK
                            </Badge>
                        )}
                    </div>

                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        {program.name}
                    </h1>
                    <p className="mt-3 max-w-3xl text-base text-slate-600">{program.summary}</p>
                </div>
            </section>

            <div className="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8">
                <div className="lg:col-span-8 space-y-6">
                    <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                        <h2 className="font-editorial text-2xl font-bold text-slate-900">Gambaran Program &amp; Kurikulum</h2>
                        <div
                            className="prose-editorial mt-4"
                            dangerouslySetInnerHTML={{ __html: program.body_html }}
                        />

                        {program.curriculum_highlights.length > 0 && (
                            <div className="mt-6 rounded-xl bg-[#FAF8F5] border border-[#E5E2DC] p-5">
                                <h3 className="text-sm font-bold text-slate-900">Fokus Kompetensi &amp; Keterampilan</h3>
                                <ul className="mt-3 space-y-2 text-sm text-slate-700">
                                    {program.curriculum_highlights.map((item, idx) => (
                                        <li key={idx} className="flex items-start gap-2">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                            <span>{item}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>

                    {program.levels.length > 0 && (
                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                            <div className="flex items-center gap-2">
                                <GraduationCap className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                                <h2 className="font-editorial text-xl font-bold text-slate-900">
                                    Struktur Tingkatan / Fase &amp; Target SKK
                                </h2>
                            </div>
                            <div className="table-scroll-region mt-4" tabIndex={0} role="region" aria-label="Struktur Tingkatan dan SKK">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                        <tr>
                                            <th className="px-4 py-3">Tingkatan / Fase</th>
                                            <th className="px-4 py-3">Kode Fase</th>
                                            <th className="px-4 py-3 text-right">Target Minimal SKK</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {program.levels.map((level) => (
                                            <tr key={level.id}>
                                                <td className="px-4 py-3 font-medium text-slate-900">{level.name}</td>
                                                <td className="px-4 py-3 font-mono text-xs text-slate-600">{level.phase_code}</td>
                                                <td className="px-4 py-3 text-right font-mono font-semibold text-[#14533D] tabular-nums">
                                                    {level.min_skk_required} SKK
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>

                <aside className="lg:col-span-4 space-y-6">
                    <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 space-y-4">
                        <h2 className="font-editorial text-xl font-bold text-slate-900">Informasi Pendaftaran</h2>
                        <dl className="space-y-3 text-sm">
                            <div>
                                <dt className="text-xs font-semibold text-slate-500">Sasaran Peserta</dt>
                                <dd className="mt-0.5 text-slate-800">{program.target_age_description}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500">Estimasi Durasi</dt>
                                <dd className="mt-0.5 text-slate-800">{program.duration_description}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500">Modus Belajar Tersedia</dt>
                                <dd className="mt-1.5 flex flex-wrap gap-1.5">
                                    {program.learning_modes.map((mode) => (
                                        <Badge key={mode} tone="primary">
                                            {labelModusBelajar(mode)}
                                        </Badge>
                                    ))}
                                </dd>
                            </div>
                        </dl>

                        <div className="border-t border-slate-100 pt-4">
                            <div className="flex items-center gap-1.5 text-sm font-bold text-slate-900">
                                <FileCheck2 className="h-4 w-4 text-[#B85D19]" aria-hidden="true" />
                                Persyaratan Berkas
                            </div>
                            <ul className="mt-2.5 space-y-2 text-xs text-slate-700">
                                {program.requirements.map((req, idx) => (
                                    <li key={idx} className="flex items-start gap-2">
                                        <span className="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#14533D]" />
                                        <span>{req}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        {program.is_accepting_ppdb && (
                            <Button asChild variant="accent" size="lg" className="w-full">
                                <Link href={`/ppdb?program=${program.slug}`}>
                                    Lanjut ke Info &amp; PPDB Program Ini
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </Link>
                            </Button>
                        )}
                    </div>

                    <div className="rounded-xl border border-[#E5E2DC] bg-white p-6">
                        <h3 className="text-sm font-bold text-slate-900">Program Lainnya</h3>
                        <ul className="mt-3 space-y-2 text-sm">
                            {otherPrograms.map((other) => (
                                <li key={other.id}>
                                    <Link
                                        href={`/program/${other.slug}`}
                                        className="block rounded-lg px-3 py-2 text-slate-700 hover:bg-[#FAF8F5] hover:text-[#14533D]"
                                    >
                                        <span className="font-semibold block">{other.name}</span>
                                        <span className="text-xs text-slate-500">{other.equivalency_label}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                </aside>
            </div>
        </PublicLayout>
    );
}
