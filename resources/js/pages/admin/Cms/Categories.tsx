import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    type: string;
    sort_order: number;
    usage_count: number;
}

export default function CmsCategories({ categories }: { categories: CategoryRow[] }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<CategoryRow | null>(null);

    const form = useForm({
        name: '',
        slug: '',
        type: 'berita',
        sort_order: 1,
    });

    const openCreate = (): void => {
        setEditing(null);
        form.setData({ name: '', slug: '', type: 'berita', sort_order: categories.length + 1 });
        setOpen(true);
    };

    const openEdit = (row: CategoryRow): void => {
        setEditing(row);
        form.setData({ name: row.name, slug: row.slug, type: row.type, sort_order: row.sort_order });
        setOpen(true);
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/cms/kategori/${editing.id}`, { onSuccess: () => setOpen(false) });
        } else {
            form.post('/admin/cms/kategori', { onSuccess: () => setOpen(false) });
        }
    };

    return (
        <AdminLayout>
            <SeoHead title="Kategori Konten CMS" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Kategori Konten Website Publik</h1>
                        <p className="mt-1 text-sm text-slate-600">Kelola kategori untuk Berita, Pengumuman, Galeri, Unduhan, dan FAQ.</p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah Kategori
                    </Button>
                </div>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Kategori CMS">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Nama &amp; Slug</th>
                                    <th className="px-4 py-3">Jenis Konten</th>
                                    <th className="px-4 py-3 text-right">Urutan</th>
                                    <th className="px-4 py-3 text-right">Dipakai</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {categories.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{row.name}</p>
                                            <p className="font-mono text-xs text-slate-500">{row.slug}</p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone="primary">{row.type}</Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right font-mono tabular-nums">{row.sort_order}</td>
                                        <td className="px-4 py-3 text-right font-mono tabular-nums">{row.usage_count}</td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="inline-flex gap-1">
                                                <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(row)}>
                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (window.confirm(`Hapus kategori ${row.name}?`)) {
                                                            router.delete(`/admin/cms/kategori/${row.id}`);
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
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? 'Ubah Kategori CMS' : 'Tambah Kategori CMS'}>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="cat_name" required>Nama Kategori</FieldLabel>
                            <Input id="cat_name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                            <FieldError message={form.errors.name} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="cat_slug">Slug URL</FieldLabel>
                            <Input id="cat_slug" value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value)} />
                            <FieldError message={form.errors.slug} />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="cat_type" required>Jenis Konten</FieldLabel>
                                <SelectNative id="cat_type" value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                                    <option value="berita">Berita</option>
                                    <option value="pengumuman">Pengumuman</option>
                                    <option value="galeri">Galeri</option>
                                    <option value="unduhan">Unduhan</option>
                                    <option value="faq">FAQ</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="cat_order" required>Urutan</FieldLabel>
                                <Input id="cat_order" type="number" min={0} value={form.data.sort_order} onChange={(e) => form.setData('sort_order', Number(e.target.value))} required />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Simpan</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
