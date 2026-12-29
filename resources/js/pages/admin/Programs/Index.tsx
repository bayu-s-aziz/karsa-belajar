import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { labelKategoriProgram } from '@/lib/utils';

interface ProgramRow {
    id: number;
    code: string;
    slug: string;
    name: string;
    equivalency_label: string;
    category: string;
    target_age_description: string;
    learning_modes_json: string[];
    duration_description: string;
    total_skk_target: number;
    requirements_json: string[];
    curriculum_highlights_json: string[];
    summary: string;
    body_html: string;
    is_active: boolean;
    is_accepting_ppdb: boolean;
    sort_order: number;
    meta_title: string;
    meta_description: string;
    active_students_count: number;
}

export default function AdminProgramsIndex({ programs }: { programs: ProgramRow[] }) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<ProgramRow | null>(null);

    const form = useForm({
        code: '',
        slug: '',
        name: '',
        equivalency_label: '',
        category: 'kesetaraan',
        target_age_description: '',
        learning_modes_json: ['tatap_muka', 'tutorial', 'mandiri'] as string[],
        duration_description: '',
        total_skk_target: 0,
        requirements_text: '',
        highlights_text: '',
        summary: '',
        body_html: '',
        is_active: true,
        is_accepting_ppdb: true,
        sort_order: 1,
        meta_title: '',
        meta_description: '',
    });

    const openCreate = (): void => {
        setEditing(null);
        form.reset();
        form.setData({
            code: '',
            slug: '',
            name: '',
            equivalency_label: '',
            category: 'kesetaraan',
            target_age_description: '',
            learning_modes_json: ['tatap_muka', 'tutorial'],
            duration_description: '',
            total_skk_target: 36,
            requirements_text: 'Fotokopi Kartu Keluarga (KK)\nFotokopi Akta Lahir / KTP',
            highlights_text: 'Pembelajaran kontekstual berbasis SKK',
            summary: '',
            body_html: '<p>Deskripsi program pendidikan.</p>',
            is_active: true,
            is_accepting_ppdb: true,
            sort_order: programs.length + 1,
            meta_title: '',
            meta_description: '',
        });
        setDialogOpen(true);
    };

    const openEdit = (row: ProgramRow): void => {
        setEditing(row);
        form.setData({
            code: row.code,
            slug: row.slug,
            name: row.name,
            equivalency_label: row.equivalency_label,
            category: row.category,
            target_age_description: row.target_age_description,
            learning_modes_json: row.learning_modes_json,
            duration_description: row.duration_description,
            total_skk_target: row.total_skk_target,
            requirements_text: row.requirements_json.join('\n'),
            highlights_text: row.curriculum_highlights_json.join('\n'),
            summary: row.summary,
            body_html: row.body_html,
            is_active: row.is_active,
            is_accepting_ppdb: row.is_accepting_ppdb,
            sort_order: row.sort_order,
            meta_title: row.meta_title,
            meta_description: row.meta_description,
        });
        setDialogOpen(true);
    };

    const toggleMode = (mode: string): void => {
        const exists = form.data.learning_modes_json.includes(mode);
        form.setData(
            'learning_modes_json',
            exists
                ? form.data.learning_modes_json.filter((m) => m !== mode)
                : [...form.data.learning_modes_json, mode],
        );
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        const payload = {
            ...form.data,
            requirements_json: form.data.requirements_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean),
            curriculum_highlights_json: form.data.highlights_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean),
        };

        const url = editing ? `/admin/program-pendidikan/${editing.id}` : '/admin/program-pendidikan';
        router.post(url, payload, {
            onSuccess: () => setDialogOpen(false),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Kelola Program Pendidikan" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Master Program Pendidikan</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Kelola layanan Paket A, Paket B, Paket C, Keaksaraan, dan Kursus Keterampilan yang tampil di Website Publik.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah Program
                    </Button>
                </div>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Daftar Program Pendidikan">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Kode &amp; Nama Program</th>
                                    <th className="px-4 py-3">Kategori</th>
                                    <th className="px-4 py-3 text-right">Target SKK</th>
                                    <th className="px-4 py-3 text-right">WB Aktif</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {programs.map((program) => (
                                    <tr key={program.id} className="hover:bg-slate-50/70">
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{program.name}</p>
                                            <p className="text-xs text-slate-500">
                                                <span className="font-mono">{program.code}</span> &bull; {program.equivalency_label}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-700">
                                            {labelKategoriProgram(program.category)}
                                        </td>
                                        <td className="px-4 py-3 text-right font-mono font-semibold tabular-nums">
                                            {program.total_skk_target}
                                        </td>
                                        <td className="px-4 py-3 text-right font-mono tabular-nums">
                                            {program.active_students_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                <Badge tone={program.is_active ? 'success' : 'neutral'}>
                                                    {program.is_active ? 'Aktif' : 'Nonaktif'}
                                                </Badge>
                                                {program.is_accepting_ppdb && <Badge tone="accent">PPDB Buka</Badge>}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="inline-flex gap-1">
                                                <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(program)}>
                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                    Ubah
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (window.confirm(`Hapus program ${program.name}?`)) {
                                                            router.delete(`/admin/program-pendidikan/${program.id}`);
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

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent
                    title={editing ? `Ubah Program: ${editing.name}` : 'Tambah Program Pendidikan'}
                    maxWidth="max-w-3xl"
                >
                    <form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <FieldLabel htmlFor="prog_code" required>Kode Program</FieldLabel>
                            <Input id="prog_code" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} className="font-mono uppercase" required />
                            <FieldError message={form.errors.code} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="prog_slug">Slug URL</FieldLabel>
                            <Input id="prog_slug" value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value)} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_name" required>Nama Program</FieldLabel>
                            <Input id="prog_name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="prog_eq" required>Label Kesetaraan</FieldLabel>
                            <Input id="prog_eq" value={form.data.equivalency_label} onChange={(e) => form.setData('equivalency_label', e.target.value)} placeholder="Contoh: Setara SMA / MA" required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="prog_cat" required>Kategori</FieldLabel>
                            <SelectNative id="prog_cat" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                <option value="kesetaraan">Pendidikan Kesetaraan</option>
                                <option value="keaksaraan">Pendidikan Keaksaraan</option>
                                <option value="kursus_keterampilan">Kursus &amp; Kecakapan Hidup</option>
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="prog_skk" required>Target Total SKK</FieldLabel>
                            <Input id="prog_skk" type="number" min={0} value={form.data.total_skk_target} onChange={(e) => form.setData('total_skk_target', Number(e.target.value))} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="prog_sort" required>Urutan Tampil</FieldLabel>
                            <Input id="prog_sort" type="number" min={0} value={form.data.sort_order} onChange={(e) => form.setData('sort_order', Number(e.target.value))} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_age" required>Sasaran Usia / Peserta</FieldLabel>
                            <Input id="prog_age" value={form.data.target_age_description} onChange={(e) => form.setData('target_age_description', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_dur" required>Deskripsi Durasi</FieldLabel>
                            <Input id="prog_dur" value={form.data.duration_description} onChange={(e) => form.setData('duration_description', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel required>Modus Pembelajaran</FieldLabel>
                            <div className="flex flex-wrap gap-4 text-sm">
                                {(
                                    [
                                        ['tatap_muka', 'Tatap Muka'],
                                        ['tutorial', 'Tutorial'],
                                        ['mandiri', 'Mandiri / Daring'],
                                    ] as const
                                ).map(([val, lbl]) => (
                                    <label key={val} className="inline-flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            checked={form.data.learning_modes_json.includes(val)}
                                            onChange={() => toggleMode(val)}
                                        />
                                        {lbl}
                                    </label>
                                ))}
                            </div>
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_summary" required>Ringkasan Singkat</FieldLabel>
                            <Textarea id="prog_summary" rows={2} value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_req" required>Persyaratan Berkas (Satu baris per syarat)</FieldLabel>
                            <Textarea id="prog_req" rows={3} value={form.data.requirements_text} onChange={(e) => form.setData('requirements_text', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_high">Poin Sorotan Kurikulum (Satu baris per poin)</FieldLabel>
                            <Textarea id="prog_high" rows={3} value={form.data.highlights_text} onChange={(e) => form.setData('highlights_text', e.target.value)} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="prog_body" required>Penjelasan Lengkap (HTML Aman)</FieldLabel>
                            <Textarea id="prog_body" rows={4} value={form.data.body_html} onChange={(e) => form.setData('body_html', e.target.value)} required />
                        </div>
                        <div className="flex items-center gap-5 sm:col-span-2 text-sm">
                            <label className="inline-flex items-center gap-2">
                                <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                                Program Aktif
                            </label>
                            <label className="inline-flex items-center gap-2">
                                <input type="checkbox" checked={form.data.is_accepting_ppdb} onChange={(e) => form.setData('is_accepting_ppdb', e.target.checked)} />
                                Membuka Pendaftaran PPDB
                            </label>
                        </div>
                        <div className="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>Batal</Button>
                            <Button type="submit">Simpan Program</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
