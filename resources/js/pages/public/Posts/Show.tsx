import { Link } from '@inertiajs/react';
import { ArrowLeft, Calendar, Eye, User } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal } from '@/lib/utils';

interface PostShowProps {
    post: {
        id: number;
        title: string;
        slug: string;
        type: string;
        excerpt: string;
        content_html: string;
        published_at: string | null;
        views_count: number;
        thumbnail_url: string | null;
        meta_title: string;
        meta_description: string;
        category: { name: string; slug: string } | null;
        author_name: string | null;
    };
    relatedPosts: Array<{
        id: number;
        title: string;
        slug: string;
        type: string;
        published_at: string | null;
        category_name: string | null;
    }>;
}

export default function PostShow({ post, relatedPosts }: PostShowProps) {
    return (
        <PublicLayout>
            <SeoHead title={post.meta_title} description={post.meta_description} type="article" />

            <article className="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
                <Link
                    href="/berita"
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533D] hover:underline"
                >
                    <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                    Kembali ke Berita &amp; Pengumuman
                </Link>

                <div className="mt-5 flex flex-wrap items-center gap-2">
                    <Badge tone={post.type === 'pengumuman' ? 'accent' : 'primary'}>
                        {post.type === 'pengumuman' ? 'Pengumuman' : 'Berita'}
                    </Badge>
                    {post.category && <Badge tone="neutral">{post.category.name}</Badge>}
                </div>

                <h1 className="mt-3 font-editorial text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">
                    {post.title}
                </h1>

                <div className="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-y border-[#E5E2DC] py-3 text-xs text-slate-600">
                    <span className="inline-flex items-center gap-1.5">
                        <Calendar className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                        {formatTanggal(post.published_at)}
                    </span>
                    {post.author_name && (
                        <span className="inline-flex items-center gap-1.5">
                            <User className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                            {post.author_name}
                        </span>
                    )}
                    <span className="inline-flex items-center gap-1.5 tabular-nums">
                        <Eye className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                        {post.views_count} kali dibaca
                    </span>
                </div>

                {post.thumbnail_url && (
                    <img
                        src={post.thumbnail_url}
                        alt={post.title}
                        className="mt-6 aspect-16/9 w-full rounded-xl border border-[#E5E2DC] object-cover"
                    />
                )}

                <div
                    className="prose-editorial mt-8 rounded-2xl border border-[#E5E2DC] bg-white p-6 sm:p-10"
                    dangerouslySetInnerHTML={{ __html: post.content_html }}
                />

                {relatedPosts.length > 0 && (
                    <section className="mt-12">
                        <h2 className="font-editorial text-xl font-bold text-slate-900">Publikasi Terkait</h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-3">
                            {relatedPosts.map((item) => (
                                <Link
                                    key={item.id}
                                    href={`/berita/${item.slug}`}
                                    className="rounded-xl border border-[#E5E2DC] bg-white p-4 hover:border-[#14533D]/40"
                                >
                                    <p className="text-[11px] font-semibold text-[#B85D19]">
                                        {item.category_name || item.type}
                                    </p>
                                    <p className="mt-1.5 text-sm font-bold text-slate-900 line-clamp-2">
                                        {item.title}
                                    </p>
                                    <p className="mt-2 text-xs text-slate-500">{formatTanggal(item.published_at)}</p>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </article>
        </PublicLayout>
    );
}
