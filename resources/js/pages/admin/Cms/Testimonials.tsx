import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';

interface TestimonialRow {
    id: number;
    alumni_name: string;
    program_label: string;
    current_occupation_or_campus: string;
    quote_text: string;
    is_published: boolean;
    sort_order: number;
    curator_name: string | null;
}

export default function CmsTestimonials({ testimonials }: { testimonials: TestimonialRow[] }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<TestimonialRow | null>(null);

    const form = useForm({
        alumni_name: '',
        program_label: '',
        current_occupation_or_campus: '',
        quote_text: '',
        is_published: true,
        sort_order: testimonials.length + 1,
    });

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            alumni_name: '',
            program_label: 'Lulusan Paket C — Angkatan 2026',
            current_occupation_or_campus: '',
            quote_text: '',
            is_published: true,
            sort_order: testimonials.length + 1,
        });
        setOpen(true);
    };

    const openEdit = (row: TestimonialRow): void => {
        setEditing(row);
        form.setData({
            alumni_name: row.alumni_name,
            program_label: row.program_label,
            current_occupation_or_campus: row.current_occupation_or_campus,
            quote_text: row.quote_text,
            is_published: row.is_published,
            sort_order: row.sort_order,
        });
        setOpen(true);
    };

    return (
        <AdminLayout>
            <SeoHead title="Kurasi Testimoni Alumni" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Kurasi Testimoni Alumni</h1>
                        <p className="mt-1 text-sm text-slate-600">Testimoni yang ditandai Terbit akan tampil langsung di Beranda Website Publik.</p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah Testimoni
                    </Button>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    {testimonials.map((item) => (
                        <Card key={item.id} className="p-5 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <Badge tone={item.is_published ? 'success' : 'warning'}>
                                        {item.is_published ? 'Tayang di Beranda' : 'Draft Kurasi'}
                                    </Badge>
                                    <div className="inline-flex gap-1">
                                        <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(item)}>
                                            <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => {
                                                if (window.confirm(`Hapus testimoni ${item.alumni_name}?`)) {
                                                    router.delete(`/admin/cms/testimoni/${item.id}`);
                                                }
                                            }}
                                        >
                                            <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                        </Button>
                                    </div>
                                </div>
                                <p className="mt-3 text-sm italic text-slate-700">&ldquo;{item.quote_text}&rdquo;</p>
                            </div>
                            <div className="mt-4 border-t border-slate-100 pt-3">
                                <p className="text-sm font-bold text-slate-900">{item.alumni_name}</p>
                                <p className="text-xs font-semibold text-[#14533D]">{item.program_label}</p>
                                <p className="text-xs text-slate-500">{item.current_occupation_or_campus}</p>
                            </div>
                        </Card>
                    ))}
                </div>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? 'Ubah Testimoni Alumni' : 'Tambah Testimoni Alumni'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (editing) {
                                form.put(`/admin/cms/testimoni/${editing.id}`, { onSuccess: () => setOpen(false) });
                            } else {
                                form.post('/admin/cms/testimoni', { onSuccess: () => setOpen(false) });
                            }
                        }}
                        className="space-y-4"
                    >
                        <div>
                            <FieldLabel htmlFor="tm_name" required>Nama Alumni</FieldLabel>
                            <Input id="tm_name" value={form.data.alumni_name} onChange={(e) => form.setData('alumni_name', e.target.value)} required />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="tm_prog" required>Label Program &amp; Angkatan</FieldLabel>
                                <Input id="tm_prog" value={form.data.program_label} onChange={(e) => form.setData('program_label', e.target.value)} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="tm_order" required>Urutan</FieldLabel>
                                <Input id="tm_order" type="number" min={0} value={form.data.sort_order} onChange={(e) => form.setData('sort_order', Number(e.target.value))} required />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="tm_occ" required>Aktivitas Saat Ini (Kampus / Pekerjaan / Usaha)</FieldLabel>
                            <Input id="tm_occ" value={form.data.current_occupation_or_campus} onChange={(e) => form.setData('current_occupation_or_campus', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tm_quote" required>Kutipan Testimoni</FieldLabel>
                            <Textarea id="tm_quote" rows={4} value={form.data.quote_text} onChange={(e) => form.setData('quote_text', e.target.value)} required />
                        </div>
                        <label className="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />
                            Tampilkan di Beranda Website Publik
                        </label>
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
