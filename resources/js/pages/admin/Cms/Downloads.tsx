import { router, useForm } from '@inertiajs/react';
import { Download, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatUkuranBerkas } from '@/lib/utils';

interface DownloadRow {
    id: number;
    category_id: number;
    category_name: string;
    title: string;
    slug: string;
    description: string;
    original_filename: string;
    file_size_bytes: number;
    download_count: number;
    is_published: boolean;
    download_url: string;
}

export default function CmsDownloads({
    downloads,
    categories,
}: {
    downloads: DownloadRow[];
    categories: Array<{ id: number; name: string }>;
}) {
    const [open, setOpen] = useState(false);

    const form = useForm<{
        category_id: string;
        title: string;
        description: string;
        is_published: boolean;
        document_file: File | null;
    }>({
        category_id: String(categories[0]?.id ?? ''),
        title: '',
        description: '',
        is_published: true,
        document_file: null,
    });

    return (
        <AdminLayout>
            <SeoHead title="Unduhan Publik CMS" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Berkas Unduhan Publik</h1>
                        <p className="mt-1 text-sm text-slate-600">Unggah brosur PPDB, kalender akademik, dan panduan belajar untuk diakses warga.</p>
                    </div>
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Unggah Berkas Publik
                    </Button>
                </div>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Berkas Unduhan Publik">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Judul &amp; Nama Berkas</th>
                                    <th className="px-4 py-3">Kategori</th>
                                    <th className="px-4 py-3 text-right">Ukuran</th>
                                    <th className="px-4 py-3 text-right">Diunduh</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {downloads.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{item.title}</p>
                                            <p className="font-mono text-xs text-slate-500">{item.original_filename}</p>
                                        </td>
                                        <td className="px-4 py-3 text-xs">{item.category_name}</td>
                                        <td className="px-4 py-3 text-right font-mono text-xs tabular-nums">{formatUkuranBerkas(item.file_size_bytes)}</td>
                                        <td className="px-4 py-3 text-right font-mono font-semibold tabular-nums">{item.download_count}</td>
                                        <td className="px-4 py-3">
                                            <Badge tone={item.is_published ? 'success' : 'warning'}>{item.is_published ? 'Terbit' : 'Draft'}</Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="inline-flex gap-1">
                                                <Button asChild variant="ghost" size="sm">
                                                    <a href={item.download_url}><Download className="h-3.5 w-3.5" aria-hidden="true" /></a>
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (window.confirm(`Hapus berkas "${item.title}"?`)) {
                                                            router.delete(`/admin/cms/unduhan/${item.id}`);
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
                <DialogContent title="Unggah Berkas Unduhan Publik">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/cms/unduhan', {
                                forceFormData: true,
                                onSuccess: () => { form.reset(); setOpen(false); },
                            });
                        }}
                        className="space-y-4"
                    >
                        <div>
                            <FieldLabel htmlFor="dl_title" required>Judul Dokumen</FieldLabel>
                            <Input id="dl_title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="dl_cat" required>Kategori</FieldLabel>
                            <SelectNative id="dl_cat" value={form.data.category_id} onChange={(e) => form.setData('category_id', e.target.value)}>
                                {categories.map((cat) => (
                                    <option key={cat.id} value={cat.id}>{cat.name}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="dl_file" required>Berkas (PDF / DOC / XLS / Gambar, maks 10 MB)</FieldLabel>
                            <Input id="dl_file" type="file" required onChange={(e) => form.setData('document_file', e.target.files?.[0] ?? null)} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="dl_desc">Keterangan Singkat</FieldLabel>
                            <Textarea id="dl_desc" rows={3} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Unggah</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
