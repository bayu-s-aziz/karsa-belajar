import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelModusBelajar } from '@/lib/utils';
import type { Paginated } from '@/types';

interface EventRow {
    id: number;
    title: string;
    slug: string;
    description_html: string;
    location: string;
    learning_mode: string;
    starts_at: string;
    ends_at: string;
    status: string;
    creator_name: string;
}

export default function CmsEvents({ events }: { events: Paginated<EventRow> }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<EventRow | null>(null);

    const form = useForm({
        title: '',
        slug: '',
        description_html: '',
        location: '',
        learning_mode: 'tatap_muka',
        starts_at: '',
        ends_at: '',
        status: 'terbit',
    });

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            title: '',
            slug: '',
            description_html: '<p>Rincian kegiatan.</p>',
            location: 'Ruang Belajar PKBM',
            learning_mode: 'tatap_muka',
            starts_at: '',
            ends_at: '',
            status: 'terbit',
        });
        setOpen(true);
    };

    const openEdit = (row: EventRow): void => {
        setEditing(row);
        form.setData({
            title: row.title,
            slug: row.slug,
            description_html: row.description_html,
            location: row.location,
            learning_mode: row.learning_mode,
            starts_at: row.starts_at,
            ends_at: row.ends_at,
            status: row.status,
        });
        setOpen(true);
    };

    return (
        <AdminLayout>
            <SeoHead title="Agenda Kegiatan CMS" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Agenda Kegiatan PKBM</h1>
                        <p className="mt-1 text-sm text-slate-600">Agenda terbit otomatis tampil di Website Publik, Dashboard Tutor, dan Portal Belajar.</p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah Agenda
                    </Button>
                </div>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Agenda Kegiatan">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Kegiatan &amp; Lokasi</th>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">Modus</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {events.data.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{row.title}</p>
                                            <p className="text-xs text-slate-500">{row.location}</p>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-600">
                                            <div>{formatTanggal(row.starts_at, true)}</div>
                                            <div>s.d. {formatTanggal(row.ends_at, true)}</div>
                                        </td>
                                        <td className="px-4 py-3"><Badge tone="accent">{labelModusBelajar(row.learning_mode)}</Badge></td>
                                        <td className="px-4 py-3"><Badge tone={row.status === 'terbit' ? 'success' : 'warning'}>{row.status}</Badge></td>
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
                                                        if (window.confirm(`Hapus agenda "${row.title}"?`)) {
                                                            router.delete(`/admin/cms/agenda/${row.id}`);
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
                    <div className="px-4 pb-4"><PaginationNav data={events} /></div>
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? 'Ubah Agenda Kegiatan' : 'Tambah Agenda Kegiatan'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (editing) {
                                form.put(`/admin/cms/agenda/${editing.id}`, { onSuccess: () => setOpen(false) });
                            } else {
                                form.post('/admin/cms/agenda', { onSuccess: () => setOpen(false) });
                            }
                        }}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="ev_title" required>Judul Agenda</FieldLabel>
                            <Input id="ev_title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="ev_loc" required>Lokasi / Ruang</FieldLabel>
                            <Input id="ev_loc" value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ev_start" required>Waktu Mulai</FieldLabel>
                            <Input id="ev_start" type="datetime-local" value={form.data.starts_at} onChange={(e) => form.setData('starts_at', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ev_end" required>Waktu Selesai</FieldLabel>
                            <Input id="ev_end" type="datetime-local" value={form.data.ends_at} onChange={(e) => form.setData('ends_at', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ev_mode" required>Modus</FieldLabel>
                            <SelectNative id="ev_mode" value={form.data.learning_mode} onChange={(e) => form.setData('learning_mode', e.target.value)}>
                                <option value="tatap_muka">Tatap Muka</option>
                                <option value="tutorial">Tutorial</option>
                                <option value="mandiri">Mandiri / Daring</option>
                                <option value="umum">Terbuka / Umum</option>
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="ev_status" required>Status</FieldLabel>
                            <SelectNative id="ev_status" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                <option value="terbit">Terbit</option>
                                <option value="draft">Draft</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="ev_desc" required>Deskripsi Kegiatan</FieldLabel>
                            <Textarea id="ev_desc" rows={4} value={form.data.description_html} onChange={(e) => form.setData('description_html', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2 flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Simpan Agenda</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
