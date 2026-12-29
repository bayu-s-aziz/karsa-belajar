import { router, useForm } from '@inertiajs/react';
import * as Tabs from '@radix-ui/react-tabs';
import { Check, Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelKategoriSarpras } from '@/lib/utils';

interface FacilityRow {
    id: number;
    code: string;
    name: string;
    category: string;
    capacity: number | null;
    quantity: number;
    condition: string;
    description: string;
    is_public_featured: boolean;
    sort_order: number;
    bookings_count: number;
}

interface BookingRow {
    id: number;
    facility_id: number;
    facility_name: string;
    requester_name: string;
    approver_name: string | null;
    purpose: string;
    notes: string | null;
    starts_at: string;
    ends_at: string;
    status: string;
    rejection_reason: string | null;
}

interface TbmRow {
    id: number;
    code: string;
    title: string;
    author: string;
    publisher: string;
    publication_year: number | null;
    category: string;
    isbn: string;
    stock_total: number;
    stock_available: number;
    synopsis: string;
    is_featured_public: boolean;
}

export default function AdminFacilitiesIndex({
    facilities,
    bookings,
    tbmCollections,
    canManage,
    canApproveBooking,
}: {
    facilities: FacilityRow[];
    bookings: BookingRow[];
    tbmCollections: TbmRow[];
    canManage: boolean;
    canApproveBooking: boolean;
}) {
    const [facilityModal, setFacilityModal] = useState(false);
    const [editingFacility, setEditingFacility] = useState<FacilityRow | null>(null);
    const [tbmModal, setTbmModal] = useState(false);
    const [editingTbm, setEditingTbm] = useState<TbmRow | null>(null);

    const facilityForm = useForm({
        code: '',
        name: '',
        category: 'ruang_belajar',
        capacity: '20',
        quantity: 1,
        condition: 'baik',
        description: '',
        is_public_featured: true,
        sort_order: 1,
    });

    const bookingForm = useForm({
        facility_id: String(facilities[0]?.id ?? ''),
        purpose: '',
        notes: '',
        starts_at: '',
        ends_at: '',
    });

    const tbmForm = useForm({
        code: '',
        title: '',
        author: '',
        publisher: '',
        publication_year: '2025',
        category: 'Modul Kesetaraan',
        isbn: '',
        stock_total: 5,
        stock_available: 5,
        synopsis: '',
        is_featured_public: true,
    });

    const openFacilityCreate = (): void => {
        setEditingFacility(null);
        facilityForm.setData({
            code: '',
            name: '',
            category: 'ruang_belajar',
            capacity: '20',
            quantity: 1,
            condition: 'baik',
            description: '',
            is_public_featured: true,
            sort_order: facilities.length + 1,
        });
        setFacilityModal(true);
    };

    const openFacilityEdit = (row: FacilityRow): void => {
        setEditingFacility(row);
        facilityForm.setData({
            code: row.code,
            name: row.name,
            category: row.category,
            capacity: row.capacity !== null ? String(row.capacity) : '',
            quantity: row.quantity,
            condition: row.condition,
            description: row.description,
            is_public_featured: row.is_public_featured,
            sort_order: row.sort_order,
        });
        setFacilityModal(true);
    };

    const openTbmCreate = (): void => {
        setEditingTbm(null);
        tbmForm.setData({
            code: '',
            title: '',
            author: '',
            publisher: '',
            publication_year: '2025',
            category: 'Modul Kesetaraan',
            isbn: '',
            stock_total: 5,
            stock_available: 5,
            synopsis: '',
            is_featured_public: true,
        });
        setTbmModal(true);
    };

    const openTbmEdit = (row: TbmRow): void => {
        setEditingTbm(row);
        tbmForm.setData({
            code: row.code,
            title: row.title,
            author: row.author,
            publisher: row.publisher,
            publication_year: row.publication_year !== null ? String(row.publication_year) : '',
            category: row.category,
            isbn: row.isbn,
            stock_total: row.stock_total,
            stock_available: row.stock_available,
            synopsis: row.synopsis,
            is_featured_public: row.is_featured_public,
        });
        setTbmModal(true);
    };

    return (
        <AdminLayout>
            <SeoHead title="Sarpras, Pemakaian Ruang & TBM" />

            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Sarana Prasarana, Pemakaian Ruang &amp; TBM</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Kelola ruang belajar, inventaris alat keterampilan, jadwal pemakaian anti-bentrok, dan katalog Taman Bacaan Masyarakat.
                    </p>
                </div>

                <Tabs.Root defaultValue="sarpras" className="space-y-4">
                    <Tabs.List className="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                        <Tabs.Trigger value="sarpras" className="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-600 data-[state=active]:bg-[#14533D] data-[state=active]:text-white">
                            Inventaris Ruang &amp; Alat ({facilities.length})
                        </Tabs.Trigger>
                        <Tabs.Trigger value="pemakaian" className="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-600 data-[state=active]:bg-[#14533D] data-[state=active]:text-white">
                            Pemakaian Ruang ({bookings.length})
                        </Tabs.Trigger>
                        <Tabs.Trigger value="tbm" className="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-600 data-[state=active]:bg-[#14533D] data-[state=active]:text-white">
                            Koleksi Buku TBM ({tbmCollections.length})
                        </Tabs.Trigger>
                    </Tabs.List>

                    <Tabs.Content value="sarpras" className="space-y-4">
                        {canManage && (
                            <div className="flex justify-end">
                                <Button onClick={openFacilityCreate}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Tambah Sarana / Inventaris
                                </Button>
                            </div>
                        )}
                        <Card className="overflow-hidden">
                            <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Daftar Sarana Prasarana">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Nama</th>
                                            <th className="px-4 py-3">Kategori</th>
                                            <th className="px-4 py-3 text-right">Jumlah / Kapasitas</th>
                                            <th className="px-4 py-3">Kondisi</th>
                                            <th className="px-4 py-3">Web Publik</th>
                                            {canManage && <th className="px-4 py-3 text-right">Aksi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {facilities.map((row) => (
                                            <tr key={row.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-slate-900">{row.name}</p>
                                                    <p className="font-mono text-xs text-slate-500">{row.code}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs">{labelKategoriSarpras(row.category)}</td>
                                                <td className="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                                    {row.quantity} unit{row.capacity ? ` / ${row.capacity} org` : ''}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge tone={row.condition === 'baik' ? 'success' : row.condition === 'rusak_ringan' ? 'warning' : 'danger'}>
                                                        {row.condition.replace('_', ' ')}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge tone={row.is_public_featured ? 'primary' : 'neutral'}>
                                                        {row.is_public_featured ? 'Tampil' : 'Internal'}
                                                    </Badge>
                                                </td>
                                                {canManage && (
                                                    <td className="px-4 py-3 text-right">
                                                        <div className="inline-flex gap-1">
                                                            <Button type="button" variant="ghost" size="sm" onClick={() => openFacilityEdit(row)}>
                                                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() => {
                                                                    if (window.confirm(`Hapus sarana ${row.name}?`)) {
                                                                        router.delete(`/admin/sarpras/${row.id}`);
                                                                    }
                                                                }}
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="pemakaian" className="space-y-4">
                        {canManage && (
                            <Card className="p-5">
                                <h2 className="text-sm font-bold text-slate-900">Catat Pemakaian Ruang Baru</h2>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        bookingForm.post('/admin/sarpras/pemakaian', {
                                            onSuccess: () => bookingForm.reset('purpose', 'notes', 'starts_at', 'ends_at'),
                                        });
                                    }}
                                    className="mt-4 grid gap-3 sm:grid-cols-12 items-end"
                                >
                                    <div className="sm:col-span-3">
                                        <FieldLabel htmlFor="bk_fac" required>Ruang</FieldLabel>
                                        <SelectNative id="bk_fac" value={bookingForm.data.facility_id} onChange={(e) => bookingForm.setData('facility_id', e.target.value)}>
                                            {facilities.map((f) => (
                                                <option key={f.id} value={f.id}>{f.name}</option>
                                            ))}
                                        </SelectNative>
                                    </div>
                                    <div className="sm:col-span-3">
                                        <FieldLabel htmlFor="bk_purpose" required>Keperluan</FieldLabel>
                                        <Input id="bk_purpose" value={bookingForm.data.purpose} onChange={(e) => bookingForm.setData('purpose', e.target.value)} required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <FieldLabel htmlFor="bk_start" required>Mulai</FieldLabel>
                                        <Input id="bk_start" type="datetime-local" value={bookingForm.data.starts_at} onChange={(e) => bookingForm.setData('starts_at', e.target.value)} required />
                                        <FieldError message={bookingForm.errors.starts_at} />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <FieldLabel htmlFor="bk_end" required>Selesai</FieldLabel>
                                        <Input id="bk_end" type="datetime-local" value={bookingForm.data.ends_at} onChange={(e) => bookingForm.setData('ends_at', e.target.value)} required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button type="submit" className="w-full" disabled={bookingForm.processing}>Simpan</Button>
                                    </div>
                                </form>
                            </Card>
                        )}

                        <Card className="overflow-hidden">
                            <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Jadwal Pemakaian Ruang">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                        <tr>
                                            <th className="px-4 py-3">Ruang &amp; Keperluan</th>
                                            <th className="px-4 py-3">Pemohon</th>
                                            <th className="px-4 py-3">Waktu</th>
                                            <th className="px-4 py-3">Status</th>
                                            {canApproveBooking && <th className="px-4 py-3 text-right">Persetujuan</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {bookings.map((b) => (
                                            <tr key={b.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-slate-900">{b.facility_name}</p>
                                                    <p className="text-xs text-slate-600">{b.purpose}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">{b.requester_name}</td>
                                                <td className="px-4 py-3 text-xs text-slate-600">
                                                    <div>{formatTanggal(b.starts_at, true)}</div>
                                                    <div>s.d. {formatTanggal(b.ends_at, true)}</div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge tone={b.status === 'disetujui' ? 'success' : b.status === 'diajukan' ? 'warning' : b.status === 'ditolak' ? 'danger' : 'neutral'}>
                                                        {b.status}
                                                    </Badge>
                                                </td>
                                                {canApproveBooking && (
                                                    <td className="px-4 py-3 text-right">
                                                        {b.status === 'diajukan' && (
                                                            <div className="inline-flex gap-1">
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="primary"
                                                                    onClick={() => router.patch(`/admin/sarpras/pemakaian/${b.id}`, { decision: 'disetujui' })}
                                                                >
                                                                    <Check className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Setujui
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() => router.patch(`/admin/sarpras/pemakaian/${b.id}`, { decision: 'ditolak', rejection_reason: 'Ruang telah terjadwal.' })}
                                                                >
                                                                    <X className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Tolak
                                                                </Button>
                                                            </div>
                                                        )}
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="tbm" className="space-y-4">
                        {canManage && (
                            <div className="flex justify-end">
                                <Button onClick={openTbmCreate}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Tambah Koleksi Buku TBM
                                </Button>
                            </div>
                        )}
                        <Card className="overflow-hidden">
                            <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Koleksi Buku TBM">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Judul Buku</th>
                                            <th className="px-4 py-3">Penulis &amp; Kategori</th>
                                            <th className="px-4 py-3 text-right">Stok Tersedia</th>
                                            {canManage && <th className="px-4 py-3 text-right">Aksi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {tbmCollections.map((book) => (
                                            <tr key={book.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-slate-900">{book.title}</p>
                                                    <p className="font-mono text-xs text-slate-500">{book.code} {book.isbn ? `• ISBN ${book.isbn}` : ''}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-600">
                                                    <p className="font-medium text-slate-800">{book.author}</p>
                                                    <p>{book.category}</p>
                                                </td>
                                                <td className="px-4 py-3 text-right font-mono text-xs font-semibold tabular-nums">
                                                    {book.stock_available} / {book.stock_total}
                                                </td>
                                                {canManage && (
                                                    <td className="px-4 py-3 text-right">
                                                        <div className="inline-flex gap-1">
                                                            <Button type="button" variant="ghost" size="sm" onClick={() => openTbmEdit(book)}>
                                                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() => {
                                                                    if (window.confirm(`Hapus buku "${book.title}"?`)) {
                                                                        router.delete(`/admin/sarpras/tbm/${book.id}`);
                                                                    }
                                                                }}
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </Tabs.Content>
                </Tabs.Root>
            </div>

            <Dialog open={facilityModal} onOpenChange={setFacilityModal}>
                <DialogContent title={editingFacility ? 'Ubah Sarana Prasarana' : 'Tambah Sarana Prasarana'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            const payload = {
                                ...facilityForm.data,
                                capacity: facilityForm.data.capacity ? Number(facilityForm.data.capacity) : null,
                            };
                            if (editingFacility) {
                                router.put(`/admin/sarpras/${editingFacility.id}`, payload, { onSuccess: () => setFacilityModal(false) });
                            } else {
                                router.post('/admin/sarpras', payload, { onSuccess: () => setFacilityModal(false) });
                            }
                        }}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <div>
                            <FieldLabel htmlFor="fac_code" required>Kode</FieldLabel>
                            <Input id="fac_code" value={facilityForm.data.code} onChange={(e) => facilityForm.setData('code', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="fac_cat" required>Kategori</FieldLabel>
                            <SelectNative id="fac_cat" value={facilityForm.data.category} onChange={(e) => facilityForm.setData('category', e.target.value)}>
                                <option value="ruang_belajar">Ruang Belajar</option>
                                <option value="tbm">Taman Bacaan (TBM)</option>
                                <option value="bengkel_keterampilan">Lab / Studio Keterampilan</option>
                                <option value="kantor">Sekretariat &amp; Layanan</option>
                                <option value="inventaris_alat">Inventaris Alat Praktik</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="fac_name" required>Nama Sarana / Ruang</FieldLabel>
                            <Input id="fac_name" value={facilityForm.data.name} onChange={(e) => facilityForm.setData('name', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="fac_qty" required>Jumlah Unit</FieldLabel>
                            <Input id="fac_qty" type="number" min={1} value={facilityForm.data.quantity} onChange={(e) => facilityForm.setData('quantity', Number(e.target.value))} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="fac_cap">Kapasitas Orang</FieldLabel>
                            <Input id="fac_cap" type="number" min={1} value={facilityForm.data.capacity} onChange={(e) => facilityForm.setData('capacity', e.target.value)} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="fac_cond" required>Kondisi</FieldLabel>
                            <SelectNative id="fac_cond" value={facilityForm.data.condition} onChange={(e) => facilityForm.setData('condition', e.target.value)}>
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="fac_sort" required>Urutan</FieldLabel>
                            <Input id="fac_sort" type="number" min={0} value={facilityForm.data.sort_order} onChange={(e) => facilityForm.setData('sort_order', Number(e.target.value))} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="fac_desc">Keterangan</FieldLabel>
                            <Textarea id="fac_desc" rows={3} value={facilityForm.data.description} onChange={(e) => facilityForm.setData('description', e.target.value)} />
                        </div>
                        <label className="sm:col-span-2 inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={facilityForm.data.is_public_featured} onChange={(e) => facilityForm.setData('is_public_featured', e.target.checked)} />
                            Tampilkan di halaman Profil Website Publik
                        </label>
                        <div className="sm:col-span-2 flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setFacilityModal(false)}>Batal</Button>
                            <Button type="submit">Simpan</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={tbmModal} onOpenChange={setTbmModal}>
                <DialogContent title={editingTbm ? 'Ubah Koleksi TBM' : 'Tambah Koleksi Buku TBM'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            const payload = {
                                ...tbmForm.data,
                                publication_year: tbmForm.data.publication_year ? Number(tbmForm.data.publication_year) : null,
                            };
                            if (editingTbm) {
                                router.put(`/admin/sarpras/tbm/${editingTbm.id}`, payload, { onSuccess: () => setTbmModal(false) });
                            } else {
                                router.post('/admin/sarpras/tbm', payload, { onSuccess: () => setTbmModal(false) });
                            }
                        }}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <div>
                            <FieldLabel htmlFor="tbm_code" required>Kode Buku</FieldLabel>
                            <Input id="tbm_code" value={tbmForm.data.code} onChange={(e) => tbmForm.setData('code', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tbm_cat" required>Kategori</FieldLabel>
                            <Input id="tbm_cat" value={tbmForm.data.category} onChange={(e) => tbmForm.setData('category', e.target.value)} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="tbm_title" required>Judul Buku</FieldLabel>
                            <Input id="tbm_title" value={tbmForm.data.title} onChange={(e) => tbmForm.setData('title', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tbm_author" required>Penulis</FieldLabel>
                            <Input id="tbm_author" value={tbmForm.data.author} onChange={(e) => tbmForm.setData('author', e.target.value)} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tbm_pub">Penerbit</FieldLabel>
                            <Input id="tbm_pub" value={tbmForm.data.publisher} onChange={(e) => tbmForm.setData('publisher', e.target.value)} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tbm_total" required>Total Eksemplar</FieldLabel>
                            <Input id="tbm_total" type="number" min={1} value={tbmForm.data.stock_total} onChange={(e) => tbmForm.setData('stock_total', Number(e.target.value))} required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tbm_avail" required>Tersedia</FieldLabel>
                            <Input id="tbm_avail" type="number" min={0} value={tbmForm.data.stock_available} onChange={(e) => tbmForm.setData('stock_available', Number(e.target.value))} required />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="tbm_syn">Sinopsis Singkat</FieldLabel>
                            <Textarea id="tbm_syn" rows={2} value={tbmForm.data.synopsis} onChange={(e) => tbmForm.setData('synopsis', e.target.value)} />
                        </div>
                        <label className="sm:col-span-2 inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={tbmForm.data.is_featured_public} onChange={(e) => tbmForm.setData('is_featured_public', e.target.checked)} />
                            Tampilkan sebagai koleksi unggulan TBM di Website Publik
                        </label>
                        <div className="sm:col-span-2 flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setTbmModal(false)}>Batal</Button>
                            <Button type="submit">Simpan Koleksi</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
