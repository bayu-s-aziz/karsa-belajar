import { Link } from '@inertiajs/react';
import { Calendar, Clock, MapPin } from 'lucide-react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { cn, formatTanggal, labelModusBelajar } from '@/lib/utils';
import type { Paginated } from '@/types';

interface EventItem {
    id: number;
    title: string;
    slug: string;
    description_html: string;
    location: string;
    learning_mode: string;
    starts_at: string;
    ends_at: string;
    is_past: boolean;
}

export default function EventsIndex({
    events,
    activeScope,
}: {
    events: Paginated<EventItem>;
    activeScope: string;
}) {
    const tabs = [
        { key: 'mendatang', label: 'Akan Datang' },
        { key: 'selesai', label: 'Telah Terlaksana' },
        { key: 'semua', label: 'Semua Agenda' },
    ];

    return (
        <PublicLayout>
            <SeoHead
                title="Agenda Kegiatan"
                description="Jadwal kegiatan akademik, kelas tutorial, praktik keterampilan, dan kegiatan literasi masyarakat PKBM."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Kalender Kegiatan PKBM</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Agenda Akademik &amp; Masyarakat
                    </h1>
                    <div className="mt-6 flex flex-wrap gap-2">
                        {tabs.map((tab) => (
                            <Link
                                key={tab.key}
                                href={`/agenda?waktu=${tab.key}`}
                                className={cn(
                                    'rounded-lg px-4 py-2 text-sm font-semibold transition-colors',
                                    activeScope === tab.key
                                        ? 'bg-[#14533D] text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                                )}
                            >
                                {tab.label}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                {events.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada agenda pada kategori waktu ini"
                        description="Silakan periksa tab waktu lain atau hubungi sekretariat PKBM untuk informasi jadwal terbaru."
                    />
                ) : (
                    <>
                        <div className="space-y-4">
                            {events.data.map((event) => (
                                <article
                                    key={event.id}
                                    className="rounded-xl border border-[#E5E2DC] bg-white p-6 grid gap-4 md:grid-cols-12 md:items-start"
                                >
                                    <div className="md:col-span-3 rounded-lg bg-[#FAF8F5] border border-[#E5E2DC] p-4">
                                        <p className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533D]">
                                            <Calendar className="h-3.5 w-3.5" aria-hidden="true" />
                                            Waktu Pelaksanaan
                                        </p>
                                        <p className="mt-1.5 text-sm font-bold text-slate-900">
                                            {formatTanggal(event.starts_at, true)} WIB
                                        </p>
                                        <p className="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                                            <Clock className="h-3 w-3" aria-hidden="true" />
                                            s.d. {formatTanggal(event.ends_at, true)} WIB
                                        </p>
                                    </div>
                                    <div className="md:col-span-9">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge tone={event.is_past ? 'neutral' : 'primary'}>
                                                {event.is_past ? 'Selesai' : 'Terjadwal'}
                                            </Badge>
                                            <Badge tone="accent">{labelModusBelajar(event.learning_mode)}</Badge>
                                        </div>
                                        <h2 className="mt-2 font-editorial text-xl font-bold text-slate-900">
                                            {event.title}
                                        </h2>
                                        <p className="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                                            <MapPin className="h-3.5 w-3.5 text-[#B85D19]" aria-hidden="true" />
                                            {event.location}
                                        </p>
                                        <div
                                            className="prose-editorial mt-3 text-sm"
                                            dangerouslySetInnerHTML={{ __html: event.description_html }}
                                        />
                                    </div>
                                </article>
                            ))}
                        </div>
                        <PaginationNav data={events} />
                    </>
                )}
            </section>
        </PublicLayout>
    );
}
