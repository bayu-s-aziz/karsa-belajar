import { Link } from '@inertiajs/react';
import { Download, FileText } from 'lucide-react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { cn, formatTanggal, formatUkuranBerkas } from '@/lib/utils';

interface DownloadItem {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    original_filename: string;
    file_size_bytes: number;
    mime_type: string;
    download_count: number;
    category_name: string | null;
    updated_at: string | null;
    download_url: string;
}

export default function DownloadsIndex({
    downloads,
    categories,
    activeCategory,
}: {
    downloads: DownloadItem[];
    categories: Array<{ id: number; name: string; slug: string }>;
    activeCategory: string;
}) {
    return (
        <PublicLayout>
            <SeoHead
                title="Unduhan Publik"
                description="Unduh brosur resmi PPDB, kalender akademik pendidikan kesetaraan, dan panduan kurikulum SKK."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Dokumen &amp; Panduan Resmi</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Unduhan Publik
                    </h1>

                    <div className="mt-6 flex flex-wrap gap-2">
                        <Link
                            href="/unduhan"
                            className={cn(
                                'rounded-lg px-4 py-2 text-sm font-semibold',
                                activeCategory === ''
                                    ? 'bg-[#14533D] text-white'
                                    : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                            )}
                        >
                            Semua Berkas
                        </Link>
                        {categories.map((cat) => (
                            <Link
                                key={cat.id}
                                href={`/unduhan?kategori=${cat.slug}`}
                                className={cn(
                                    'rounded-lg px-4 py-2 text-sm font-semibold',
                                    activeCategory === cat.slug
                                        ? 'bg-[#14533D] text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                                )}
                            >
                                {cat.name}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                {downloads.length === 0 ? (
                    <EmptyState
                        title="Belum ada berkas unduhan"
                        description="Berkas publik pada kategori ini belum tersedia."
                    />
                ) : (
                    <div className="space-y-4">
                        {downloads.map((item) => (
                            <div
                                key={item.id}
                                className="flex flex-col gap-4 rounded-xl border border-[#E5E2DC] bg-white p-6 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="flex items-start gap-4">
                                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#E9F3EE] text-[#14533D]">
                                        <FileText className="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            {item.category_name && <Badge tone="accent">{item.category_name}</Badge>}
                                            <span className="font-mono text-xs text-slate-500 tabular-nums">
                                                {formatUkuranBerkas(item.file_size_bytes)} &bull; {item.download_count} unduhan
                                            </span>
                                        </div>
                                        <h2 className="mt-1.5 text-base font-bold text-slate-900">{item.title}</h2>
                                        {item.description && (
                                            <p className="mt-1 text-sm text-slate-600">{item.description}</p>
                                        )}
                                        <p className="mt-1 text-xs text-slate-400">
                                            Berkas: <span className="font-mono">{item.original_filename}</span>
                                            {item.updated_at && ` • Diperbarui ${formatTanggal(item.updated_at)}`}
                                        </p>
                                    </div>
                                </div>
                                <Button asChild variant="primary" size="sm" className="shrink-0">
                                    <a href={item.download_url}>
                                        <Download className="h-4 w-4" aria-hidden="true" />
                                        Unduh Berkas
                                    </a>
                                </Button>
                            </div>
                        ))}
                    </div>
                )}
            </section>
        </PublicLayout>
    );
}
