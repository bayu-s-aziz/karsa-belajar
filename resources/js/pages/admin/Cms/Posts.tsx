import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import type { Paginated } from '@/types';

interface PostRow {
    id: number;
    category_id: number;
    category_name: string;
    author_name: string;
    title: string;
    slug: string;
    type: string;
    excerpt: string;
    content_html: string;
    status: string;
    is_pinned: boolean;
    published_at: string;
    views_count: number;
    meta_title: string;
    meta_description: string;
    thumbnail_url: string | null;
}

export default function CmsPosts({
    posts,
    categories,
    filters,
}: {
    posts: Paginated<PostRow>;
    categories: Array<{ id: number; name: string; type: string }>;
    filters: { cari: string; status: string; jenis: string };
}) {
    const [search, setSearch] = useState(filters.cari);
    const [statusFilter, setStatusFilter] = useState(filters.status);
    const [typeFilter, setTypeFilter] = useState(filters.jenis);
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<PostRow | null>(null);

    const form = useForm<{
        category_id: string;
        title: string;
        slug: string;
        type: string;
        excerpt: string;
        content_html: string;
        status: string;
        is_pinned: boolean;
        published_at: string;
        meta_title: string;
        meta_description: string;
        thumbnail_file: File | null;
    }>({
        category_id: String(categories[0]?.id ?? ''),
        title: '',
        slug: '',
        type: 'berita',
        excerpt: '',
        content_html: '',
        status: 'draft',
        is_pinned: false,
        published_at: '',
        meta_title: '',
        meta_description: '',
        thumbnail_file: null,
    });

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            category_id: String(categories[0]?.id ?? ''),
            title: '',
            slug: '',
            type: 'berita',
            excerpt: '',
            content_html: '<p>Tulis isi berita atau pengumuman di sini.</p>',
            status: 'terbit',
            is_pinned: false,
            published_at: '',
            meta_title: '',
            meta_description: '',
            thumbnail_file: null,
        });
        setOpen(true);
    };

    const openEdit = (row: PostRow): void => {
        setEditing(row);
        form.setData({
            category_id: String(row.category_id),
            title: row.title,
            slug: row.slug,
            type: row.type,
            excerpt: row.excerpt,
            content_html: row.content_html,
            status: row.status,
            is_pinned: row.is_pinned,
            published_at: row.published_at,
            meta_title: row.meta_title,
            meta_description: row.meta_description,
            thumbnail_file: null,
        });
        setOpen(true);
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        const url = editing ? `/admin/cms/artikel/${editing.id}` : '/admin/cms/artikel';
        form.post(url, {
            forceFormData: true,
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Kelola Berita & Pengumuman CMS" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Berita &amp; Pengumuman CMS</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Seluruh konten HTML disanitasi otomatis dari skrip berbahaya sebelum disimpan ke database.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tulis Artikel Baru
                    </Button>
                </div>

                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/admin/cms/artikel',
                                {
                                    ...(search ? { cari: search } : {}),
                                    ...(statusFilter ? { status: statusFilter } : {}),
                                    ...(typeFilter ? { jenis: typeFilter } : {}),
                                },
                                { preserveState: true, replace: true },
                            );
                        }}
                        className="grid gap-3 sm:grid-cols-12"
                    >
                        <div className="relative sm:col-span-5">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari judul artikel..." className="pl-9" />
                        </div>
                        <div className="sm:col-span-3">
                            <SelectNative value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)}>
                                <option value="">Semua Jenis</option>
                                <option value="berita">Berita</option>
                                <option value="pengumuman">Pengumuman</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <SelectNative value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
                                <option value="">Semua Status</option>
                                <option value="terbit">Terbit</option>
                                <option value="draft">Draft</option>
                                <option value="arsip">Arsip</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" variant="outline" className="w-full">Filter</Button>
                        </div>
                    </form>
                </Card>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Daftar Artikel CMS">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Judul &amp; Kategori</th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Dibaca</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {posts.data.map((post) => (
                                    <tr key={post.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{post.title}</p>
                                            <p className="text-xs text-slate-500">
                                                {post.category_name} &bull; Penulis: {post.author_name}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone={post.type === 'pengumuman' ? 'accent' : 'primary'}>{post.type}</Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone={post.status === 'terbit' ? 'success' : post.status === 'draft' ? 'warning' : 'neutral'}>
                                                {post.status}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right font-mono tabular-nums">{post.views_count}</td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="inline-flex gap-1">
                                                <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(post)}>
                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (window.confirm(`Hapus artikel "${post.title}"?`)) {
                                                            router.delete(`/admin/cms/artikel/${post.id}`);
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="px-4 pb-4">
                        <PaginationNav data={posts} />
                    </div>
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? 'Ubah Artikel CMS' : 'Tulis Berita / Pengumuman Baru'} maxWidth="max-w-3xl">
                    <form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="post_title" required>Judul Artikel</FieldLabel>
                            <Input id="post_title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                            <FieldError message={form.errors.title} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="post_cat" required>Kategori</FieldLabel>
                            <SelectNative id="post_cat" value={form.data.category_id} onChange={(e) => form.setData('category_id', e.target.value)}>
                                {categories.map((cat) => (
                                    <option key={cat.id} value={cat.id}>{cat.name}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="post_type" required>Jenis</FieldLabel>
                            <SelectNative id="post_type" value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                                <option value="berita">Berita</option>
                                <option value="pengumuman">Pengumuman</option>
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="post_status" required>Status Tayang</FieldLabel>
                            <SelectNative id="post_status" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                <option value="draft">Draft (Belum Tayang)</option>
                                <option value="terbit">Terbit (Publik)</option>
                                <option value="arsip">Arsip</option>
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="post_pub_at">Jadwal Tayang (Opsional)</FieldLabel>
                            <Input id="post_pub_at" type="datetime-local" value={form.data.published_at} onChange={(e) => form.setData('published_at', e.target.value)} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="post_excerpt" required>Ringkasan / Excerpt</FieldLabel>
                            <Textarea id="post_excerpt" rows={2} value={form.data.excerpt} onChange={(e) => form.setData('excerpt', e.target.value)} required />
                            <FieldError message={form.errors.excerpt} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="post_content" required>Isi Konten (HTML Editorial)</FieldLabel>
                            <Textarea id="post_content" rows={6} value={form.data.content_html} onChange={(e) => form.setData('content_html', e.target.value)} required />
                            <FieldError message={form.errors.content_html} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="post_thumb">Gambar Thumbnail (Opsional)</FieldLabel>
                            <Input id="post_thumb" type="file" accept="image/png,image/jpeg,image/webp" onChange={(e) => form.setData('thumbnail_file', e.target.files?.[0] ?? null)} />
                        </div>
                        <div className="flex items-end pb-2">
                            <label className="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={form.data.is_pinned} onChange={(e) => form.setData('is_pinned', e.target.checked)} />
                                Sematkan di posisi teratas
                            </label>
                        </div>
                        <div className="sm:col-span-2 flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Simpan Artikel</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
