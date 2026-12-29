import { Head, Link, usePage } from '@inertiajs/react';
import type * as React from 'react';
import type { Paginated, SharedProps } from '@/types';

export function SeoHead({
    title,
    description,
    type = 'website',
}: {
    title?: string;
    description?: string;
    type?: string;
}) {
    const { site, appName } = usePage<SharedProps>().props;
    const resolvedTitle = title || site.institution?.seo_default_title || appName;
    const resolvedDesc = description || site.institution?.seo_default_description || '';

    return (
        <Head title={title}>
            <meta name="description" content={resolvedDesc} />
            <meta property="og:title" content={resolvedTitle} />
            <meta property="og:description" content={resolvedDesc} />
            <meta property="og:type" content={type} />
        </Head>
    );
}

export function PaginationNav<T>({ data }: { data: Paginated<T> }) {
    if (data.last_page <= 1) {
        return null;
    }

    return (
        <nav aria-label="Navigasi halaman" className="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
            <p className="text-xs text-slate-600 tabular-nums">
                Menampilkan {data.from ?? 0}–{data.to ?? 0} dari {data.total} data
            </p>
            <div className="flex flex-wrap items-center gap-1.5">
                {data.links.map((link, idx) => {
                    const label = link.label
                        .replace('&laquo; Previous', 'Sebelumnya')
                        .replace('Next &raquo;', 'Berikutnya')
                        .replace('&laquo;', '«')
                        .replace('&raquo;', '»');

                    if (!link.url) {
                        return (
                            <span
                                key={`${label}-${idx}`}
                                className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-400"
                            >
                                {label}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${label}-${idx}`}
                            href={link.url}
                            preserveScroll
                            aria-current={link.active ? 'page' : undefined}
                            className={
                                link.active
                                    ? 'rounded-lg bg-[#14533D] px-3 py-1.5 text-xs font-semibold text-white'
                                    : 'rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50'
                            }
                        >
                            {label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}

export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: React.ReactNode;
}) {
    return (
        <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-6 py-10 text-center">
            <h3 className="text-sm font-semibold text-slate-900">{title}</h3>
            <p className="mx-auto mt-1 max-w-md text-sm text-slate-600">{description}</p>
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
