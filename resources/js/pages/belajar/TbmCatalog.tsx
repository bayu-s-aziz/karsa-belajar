import { router } from '@inertiajs/react';
import { BookOpen, Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import type { Paginated } from '@/types';

interface TbmBook {
    id: number;
    code: string;
    title: string;
    author: string;
    publisher: string | null;
    publication_year: number | null;
    category: string;
    isbn: string | null;
    stock_total: number;
    stock_available: number;
    synopsis: string | null;
}

export default function BelajarTbmCatalog({
    collections,
    categories,
    filters,
}: {
    collections: Paginated<TbmBook>;
    categories: string[];
    filters: { cari: string; kategori: string };
}) {
    const [search, setSearch] = useState(filters.cari);
    const [category, setCategory] = useState(filters.kategori);

    return (
        <BelajarLayout>
            <SeoHead title="Katalog Taman Bacaan Masyarakat (TBM)" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Katalog Buku Taman Bacaan Masyarakat (TBM)</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Periksa ketersediaan modul kesetaraan, buku keterampilan usaha, dan bacaan umum di TBM PKBM.
                    </p>
                </div>

                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/belajar/tbm',
                                { ...(search ? { cari: search } : {}), ...(category ? { kategori: category } : {}) },
                                { preserveState: true, replace: true },
                            );
                        }}
                        className="grid gap-3 sm:grid-cols-12"
                    >
                        <div className="relative sm:col-span-6">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari judul buku, penulis, atau kode TBM..." className="pl-9" />
                        </div>
                        <div className="sm:col-span-4">
                            <SelectNative value={category} onChange={(e) => setCategory(e.target.value)}>
                                <option value="">Semua Kategori Buku</option>
                                {categories.map((cat) => (
                                    <option key={cat} value={cat}>{cat}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" variant="primary" className="w-full">Cari</Button>
                        </div>
                    </form>
                </Card>

                {collections.data.length === 0 ? (
                    <EmptyState
                        title="Buku tidak ditemukan"
                        description="Coba kata kunci atau kategori buku lainnya."
                    />
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {collections.data.map((book) => (
                                <Card key={book.id} className="p-5 flex flex-col justify-between">
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            <Badge tone="primary">{book.category}</Badge>
                                            <span className="font-mono text-xs text-slate-500">{book.code}</span>
                                        </div>
                                        <h2 className="mt-3 text-base font-bold text-slate-900">{book.title}</h2>
                                        <p className="mt-1 text-xs font-medium text-slate-600">
                                            {book.author}
                                            {book.publication_year ? ` (${book.publication_year})` : ''}
                                        </p>
                                        {book.synopsis && (
                                            <p className="mt-2 line-clamp-3 text-xs text-slate-600">{book.synopsis}</p>
                                        )}
                                    </div>
                                    <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                                        <span className="inline-flex items-center gap-1 text-slate-500">
                                            <BookOpen className="h-3.5 w-3.5" aria-hidden="true" />
                                            {book.publisher || 'TBM PKBM'}
                                        </span>
                                        <Badge tone={book.stock_available > 0 ? 'success' : 'warning'} className="font-mono tabular-nums">
                                            Tersedia {book.stock_available}/{book.stock_total}
                                        </Badge>
                                    </div>
                                </Card>
                            ))}
                        </div>
                        <PaginationNav data={collections} />
                    </>
                )}
            </div>
        </BelajarLayout>
    );
}
