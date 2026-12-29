import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';

interface FaqRow {
    id: number;
    category_id: number | null;
    category_name: string;
    question: string;
    answer_html: string;
    sort_order: number;
    is_published: boolean;
}

export default function CmsFaqs({
    faqs,
    categories,
}: {
    faqs: FaqRow[];
    categories: Array<{ id: number; name: string }>;
}) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<FaqRow | null>(null);

    const form = useForm({
        category_id: String(categories[0]?.id ?? ''),
        question: '',
        answer_html: '',
        sort_order: faqs.length + 1,
        is_published: true,
    });

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            category_id: String(categories[0]?.id ?? ''),
            question: '',
            answer_html: '<p></p>',
            sort_order: faqs.length + 1,
            is_published: true,
        });
        setOpen(true);
    };

    const openEdit = (row: FaqRow): void => {
        setEditing(row);
        form.setData({
            category_id: row.category_id ? String(row.category_id) : '',
            question: row.question,
            answer_html: row.answer_html,
            sort_order: row.sort_order,
            is_published: row.is_published,
        });
        setOpen(true);
    };

    return (
        <AdminLayout>
            <SeoHead title="Kelola FAQ Masyarakat" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Tanya Jawab (FAQ) Calon Warga Belajar</h1>
                        <p className="mt-1 text-sm text-slate-600">Susun jawaban resmi mengenai PPDB, SKK, ijazah kesetaraan, dan bantuan BOP.</p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah FAQ
                    </Button>
                </div>

                <Card className="divide-y divide-slate-100">
                    {faqs.map((faq) => (
                        <div key={faq.id} className="p-5 flex items-start justify-between gap-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone="neutral">{faq.category_name}</Badge>
                                    <Badge tone={faq.is_published ? 'success' : 'warning'}>{faq.is_published ? 'Terbit' : 'Draft'}</Badge>
                                    <span className="font-mono text-xs text-slate-400">#{faq.sort_order}</span>
                                </div>
                                <h2 className="mt-2 text-sm font-bold text-slate-900">{faq.question}</h2>
                                <div className="prose-editorial mt-1 text-xs" dangerouslySetInnerHTML={{ __html: faq.answer_html }} />
                            </div>
                            <div className="inline-flex shrink-0 gap-1">
                                <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(faq)}>
                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => {
                                        if (window.confirm('Hapus pertanyaan FAQ ini?')) {
                                            router.delete(`/admin/cms/faq/${faq.id}`);
                                        }
                                    }}
                                >
                                    <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                    ))}
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? 'Ubah FAQ' : 'Tambah FAQ Baru'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (editing) {
                                form.put(`/admin/cms/faq/${editing.id}`, { onSuccess: () => setOpen(false) });
                            } else {
                                form.post('/admin/cms/faq', { onSuccess: () => setOpen(false) });
                            }
                        }}
                        className="space-y-4"
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="faq_cat">Kategori</FieldLabel>
                                <SelectNative id="faq_cat" value={form.data.category_id} onChange={(e) => form.setData('category_id', e.target.value)}>
                                    <option value="">Umum</option>
                                    {categories.map((cat) => (
                                        <option key={cat.id} value={cat.id}>{cat.name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="faq_order" required>Urutan</FieldLabel>
                                <Input id="faq_order" type="number" min={0} value={form.data.sort_order} onChange={(e) => form.setData('sort_order', Number(e.target.value))} required />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="faq_q" required>Pertanyaan</FieldLabel>
                            <Input id="faq_q" value={form.data.question} onChange={(e) => form.setData('question', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="faq_a" required>Jawaban (HTML Aman)</FieldLabel>
                            <Textarea id="faq_a" rows={4} value={form.data.answer_html} onChange={(e) => form.setData('answer_html', e.target.value)} required />
                        </div>
                        <label className="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />
                            Tampilkan di Website Publik
                        </label>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Simpan FAQ</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
