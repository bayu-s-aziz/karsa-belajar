import { Link, router } from '@inertiajs/react';
import { ArrowRight, Pin, Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Input, SelectNative } from '@/components/ui/form-controls';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal } from '@/lib/utils';
import type { Paginated } from '@/types';

interface PostItem {
    id: number;
    title: string;
    slug: string;
    type: string;
    excerpt: string;
    is_pinned: boolean;
    published_at: string | null;
    views_count: number;
    thumbnail_url: string | null;
    category: { name: string; slug: string } | null;
    author_name: string | null;
}

interface PostsIndexProps {
    posts: Paginated<PostItem>;
    categories: Array<{ id: number; name: string; slug: string; type: string }>;
    filters: {
        cari: string;
        jenis: string;
        kategori: string;
    };
}

export default function PostsIndex({ posts, categories, filters }: PostsIndexProps) {
    const [search, setSearch] = useState(filters.cari);
    const [type, setType] = useState(filters.jenis);
    const [category, setCategory] = useState(filters.kategori);

    const applyFilter = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        router.get(
            '/berita',
            {
                ...(search ? { cari: search } : {}),
                ...(type ? { jenis: type } : {}),
                ...(category ? { kategori: category } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <PublicLayout>
            <SeoHead
                title="Berita & Pengumuman"
                description="Berita kegiatan belajar, pengumuman akademik resmi, jadwal orientasi, dan kabar terbaru PKBM."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Publikasi &amp; Informasi Resmi</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Berita &amp; Pengumuman
                    </h1>

                    <form onSubmit={applyFilter} className="mt-6 grid gap-3 sm:grid-cols-12">
                        <div className="relative sm:col-span-5">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari judul berita atau pengumuman..."
                                aria-label="Cari artikel"
                                className="pl-9"
                            />
                        </div>
                        <div className="sm:col-span-3">
                            <SelectNative
                                value={type}
                                onChange={(e) => setType(e.target.value)}
                                aria-label="Filter jenis publikasi"
                            >
                                <option value="">Semua Jenis</option>
                                <option value="berita">Berita</option>
                                <option value="pengumuman">Pengumuman</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <SelectNative
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                aria-label="Filter kategori"
                            >
                                <option value="">Semua Kategori</option>
                                {categories.map((cat) => (
                                    <option key={cat.id} value={cat.slug}>
                                        {cat.name}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" className="w-full">
                                Terapkan
                            </Button>
                        </div>
                    </form>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                {posts.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada artikel yang cocok"
                        description="Coba ubah kata kunci pencarian atau pilih kategori lain."
                        action={
                            <Button asChild variant="outline" size="sm">
                                <Link href="/berita">Atur Ulang Filter</Link>
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            {posts.data.map((post) => (
                                <article
                                    key={post.id}
                                    className="flex flex-col overflow-hidden rounded-xl border border-[#E5E2DC] bg-white"
                                >
                                    {post.thumbnail_url && (
                                        <img
                                            src={post.thumbnail_url}
                                            alt={post.title}
                                            className="aspect-16/10 w-full object-cover"
                                        />
                                    )}
                                    <div className="flex flex-1 flex-col justify-between p-5">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2 text-xs">
                                                <Badge tone={post.type === 'pengumuman' ? 'accent' : 'primary'}>
                                                    {post.type === 'pengumuman' ? 'Pengumuman' : 'Berita'}
                                                </Badge>
                                                {post.is_pinned && (
                                                    <Badge tone="warning">
                                                        <Pin className="h-3 w-3" aria-hidden="true" />
                                                        Disematkan
                                                    </Badge>
                                                )}
                                                <span className="text-slate-500">
                                                    {formatTanggal(post.published_at)}
                                                </span>
                                            </div>
                                            <h2 className="mt-3 font-editorial text-lg font-bold leading-snug text-slate-900">
                                                <Link href={`/berita/${post.slug}`} className="hover:text-[#14533D]">
                                                    {post.title}
                                                </Link>
                                            </h2>
                                            <p className="mt-2 line-clamp-3 text-sm text-slate-600">{post.excerpt}</p>
                                        </div>
                                        <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                                            <span className="text-slate-500">{post.category?.name}</span>
                                            <Link
                                                href={`/berita/${post.slug}`}
                                                className="inline-flex items-center gap-1 font-semibold text-[#14533D] hover:underline"
                                            >
                                                Baca
                                                <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                            </Link>
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>
                        <PaginationNav data={posts} />
                    </>
                )}
            </section>
        </PublicLayout>
    );
}
