import { Award, BookMarked, Building2, CheckCircle2, GraduationCap, Users } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal, labelKategoriSarpras } from '@/lib/utils';

interface ProfilePageProps {
    profile: {
        name: string;
        short_name: string;
        tagline: string | null;
        npsn: string;
        sk_pendirian_number: string | null;
        sk_pendirian_date: string | null;
        operational_permit_number: string | null;
        operational_permit_valid_until: string | null;
        accreditation_grade: string;
        accreditation_sk_number: string | null;
        accreditation_valid_until: string | null;
        headmaster_name: string;
        treasurer_name: string | null;
        operator_name: string | null;
        history_html: string | null;
        vision_text: string | null;
        missions: string[];
        address: string;
        village: string | null;
        district: string | null;
        city: string;
        province: string;
        postal_code: string | null;
    };
    tutors: Array<{
        id: number;
        display_name: string;
        specialization: string;
        highest_education: string;
        major: string | null;
        is_certified: boolean;
        public_bio: string | null;
        photo_url: string | null;
    }>;
    facilities: Array<{
        id: number;
        code: string;
        name: string;
        category: string;
        capacity: number | null;
        quantity: number;
        condition: string;
        description: string | null;
    }>;
    tbmCollections: Array<{
        id: number;
        code: string;
        title: string;
        author: string;
        category: string;
        publication_year: number | null;
        stock_available: number;
        stock_total: number;
    }>;
    tbmTotalTitles: number;
}

export default function Profile({
    profile,
    tutors,
    facilities,
    tbmCollections,
    tbmTotalTitles,
}: ProfilePageProps) {
    return (
        <PublicLayout>
            <SeoHead
                title="Profil Lembaga & Legalitas"
                description={`Profil resmi, visi misi, legalitas NPSN ${profile.npsn}, direktori tutor, sarana prasarana, dan TBM ${profile.name}.`}
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Profil Satuan Pendidikan Nonformal</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        {profile.name}
                    </h1>
                    {profile.tagline && (
                        <p className="mt-3 max-w-3xl text-base text-slate-600">{profile.tagline}</p>
                    )}
                </div>
            </section>

            <div className="mx-auto max-w-7xl space-y-14 px-4 py-12 sm:px-6 lg:px-8">
                {/* Sejarah & Legalitas */}
                <section className="grid gap-8 lg:grid-cols-12">
                    <div className="lg:col-span-7 space-y-6">
                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                            <h2 className="font-editorial text-2xl font-bold text-slate-900">Sejarah &amp; Dedikasi</h2>
                            <div
                                className="prose-editorial mt-4"
                                dangerouslySetInnerHTML={{ __html: profile.history_html || '' }}
                            />
                        </div>

                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 sm:p-8 space-y-5">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">Visi Lembaga</p>
                                <p className="mt-2 font-editorial text-xl font-semibold leading-relaxed text-slate-900">
                                    &ldquo;{profile.vision_text}&rdquo;
                                </p>
                            </div>
                            <div className="border-t border-slate-100 pt-5">
                                <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">Misi Lembaga</p>
                                <ul className="mt-3 space-y-2.5 text-sm text-slate-700">
                                    {profile.missions.map((mission, idx) => (
                                        <li key={idx} className="flex items-start gap-2.5">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                            <span>{mission}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div className="lg:col-span-5 space-y-6">
                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6">
                            <div className="flex items-center gap-2 text-slate-900">
                                <Award className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                                <h2 className="font-editorial text-xl font-bold">Legalitas &amp; Akreditasi</h2>
                            </div>
                            <dl className="mt-4 divide-y divide-slate-100 text-sm">
                                <div className="py-3 flex justify-between gap-4">
                                    <dt className="text-slate-500">NPSN Resmi</dt>
                                    <dd className="font-mono font-bold text-[#14533D] tabular-nums">{profile.npsn}</dd>
                                </div>
                                <div className="py-3 flex justify-between gap-4">
                                    <dt className="text-slate-500">Akreditasi BAN-PDM</dt>
                                    <dd className="font-semibold text-slate-900">
                                        Peringkat {profile.accreditation_grade}
                                    </dd>
                                </div>
                                <div className="py-3 flex justify-between gap-4">
                                    <dt className="text-slate-500">SK Akreditasi</dt>
                                    <dd className="text-right font-mono text-xs text-slate-800">
                                        {profile.accreditation_sk_number || '-'}
                                        {profile.accreditation_valid_until && (
                                            <span className="block font-sans text-slate-500">
                                                Berlaku s.d. {formatTanggal(profile.accreditation_valid_until)}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                                <div className="py-3 flex justify-between gap-4">
                                    <dt className="text-slate-500">SK Pendirian</dt>
                                    <dd className="text-right font-mono text-xs text-slate-800">
                                        {profile.sk_pendirian_number || '-'}
                                        {profile.sk_pendirian_date && (
                                            <span className="block font-sans text-slate-500">
                                                {formatTanggal(profile.sk_pendirian_date)}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                                <div className="py-3 flex justify-between gap-4">
                                    <dt className="text-slate-500">Izin Operasional</dt>
                                    <dd className="text-right font-mono text-xs text-slate-800">
                                        {profile.operational_permit_number || '-'}
                                        {profile.operational_permit_valid_until && (
                                            <span className="block font-sans text-slate-500">
                                                Berlaku s.d. {formatTanggal(profile.operational_permit_valid_until)}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6">
                            <div className="flex items-center gap-2 text-slate-900">
                                <Users className="h-5 w-5 text-[#B85D19]" aria-hidden="true" />
                                <h2 className="font-editorial text-xl font-bold">Struktur Pengelola</h2>
                            </div>
                            <dl className="mt-4 divide-y divide-slate-100 text-sm">
                                <div className="py-3">
                                    <dt className="text-xs font-medium text-slate-500">Ketua / Pengelola PKBM</dt>
                                    <dd className="mt-0.5 font-semibold text-slate-900">{profile.headmaster_name}</dd>
                                </div>
                                {profile.operator_name && (
                                    <div className="py-3">
                                        <dt className="text-xs font-medium text-slate-500">Operator Dapodik &amp; Akademik</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">{profile.operator_name}</dd>
                                    </div>
                                )}
                                {profile.treasurer_name && (
                                    <div className="py-3">
                                        <dt className="text-xs font-medium text-slate-500">Bendahara &amp; Pengelola BOP</dt>
                                        <dd className="mt-0.5 font-semibold text-slate-900">{profile.treasurer_name}</dd>
                                    </div>
                                )}
                            </dl>
                        </div>
                    </div>
                </section>

                {/* Direktori Tutor Publik */}
                <section>
                    <div className="flex items-center gap-2">
                        <GraduationCap className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                        <h2 className="font-editorial text-2xl font-bold text-slate-900">
                            Direktori Tutor &amp; Instruktur Keterampilan
                        </h2>
                    </div>
                    <p className="mt-1 text-sm text-slate-600">
                        Pendidik dan praktisi keterampilan yang mendampingi pembelajaran tatap muka, tutorial, dan modul mandiri.
                    </p>

                    <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {tutors.map((tutor) => (
                            <article
                                key={tutor.id}
                                className="rounded-xl border border-[#E5E2DC] bg-white p-5 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E9F3EE] font-bold text-[#14533D]">
                                            {tutor.display_name
                                                .split(' ')
                                                .slice(0, 2)
                                                .map((p) => p[0])
                                                .join('')
                                                .toUpperCase()}
                                        </div>
                                        {tutor.is_certified && <Badge tone="primary">Bersertifikasi</Badge>}
                                    </div>
                                    <h3 className="mt-4 text-base font-bold text-slate-900">{tutor.display_name}</h3>
                                    <p className="mt-0.5 text-xs font-semibold text-[#B85D19]">{tutor.specialization}</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {tutor.highest_education}
                                        {tutor.major ? ` • ${tutor.major}` : ''}
                                    </p>
                                    {tutor.public_bio && (
                                        <p className="mt-3 text-sm leading-relaxed text-slate-600">{tutor.public_bio}</p>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                </section>

                {/* Sarana Prasarana & TBM */}
                <section className="grid gap-8 lg:grid-cols-12">
                    <div className="lg:col-span-7">
                        <div className="flex items-center gap-2">
                            <Building2 className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                            <h2 className="font-editorial text-2xl font-bold text-slate-900">
                                Sarana &amp; Prasarana Belajar
                            </h2>
                        </div>
                        <div className="mt-5 grid gap-4 sm:grid-cols-2">
                            {facilities.map((facility) => (
                                <div key={facility.id} className="rounded-xl border border-[#E5E2DC] bg-white p-5">
                                    <div className="flex items-center justify-between gap-2">
                                        <Badge tone="neutral">{labelKategoriSarpras(facility.category)}</Badge>
                                        {facility.capacity && (
                                            <span className="font-mono text-xs text-slate-500 tabular-nums">
                                                Kap. {facility.capacity} org
                                            </span>
                                        )}
                                    </div>
                                    <h3 className="mt-3 text-sm font-bold text-slate-900">{facility.name}</h3>
                                    {facility.description && (
                                        <p className="mt-1.5 text-xs leading-relaxed text-slate-600">
                                            {facility.description}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="lg:col-span-5">
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <BookMarked className="h-5 w-5 text-[#B85D19]" aria-hidden="true" />
                                <h2 className="font-editorial text-2xl font-bold text-slate-900">
                                    Taman Bacaan (TBM)
                                </h2>
                            </div>
                            <span className="font-mono text-xs font-semibold text-[#14533D] tabular-nums">
                                {tbmTotalTitles} judul tercatat
                            </span>
                        </div>
                        <div className="mt-5 rounded-xl border border-[#E5E2DC] bg-white divide-y divide-slate-100">
                            {tbmCollections.map((book) => (
                                <div key={book.id} className="p-4 flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="text-sm font-semibold text-slate-900">{book.title}</p>
                                        <p className="mt-0.5 text-xs text-slate-500">
                                            {book.author} &bull; {book.category}
                                            {book.publication_year ? ` (${book.publication_year})` : ''}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded bg-[#E9F3EE] px-2 py-0.5 font-mono text-xs font-semibold text-[#14533D] tabular-nums">
                                        {book.stock_available}/{book.stock_total}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </div>
        </PublicLayout>
    );
}
