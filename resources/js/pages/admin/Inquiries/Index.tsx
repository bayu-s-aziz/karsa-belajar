import { router, useForm } from '@inertiajs/react';
import { MessageCircle, Search } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, whatsappUrl } from '@/lib/utils';
import type { Paginated } from '@/types';

interface InquiryRow {
    id: number;
    ticket_code: string;
    sender_name: string;
    sender_phone: string;
    sender_email: string | null;
    subject: string;
    message: string;
    status: string;
    handler_name: string | null;
    internal_notes: string;
    replied_at: string | null;
    created_at: string | null;
}

export default function AdminInquiriesIndex({
    inquiries,
    filters,
    counts,
}: {
    inquiries: Paginated<InquiryRow>;
    filters: { status: string; cari: string };
    counts: { baru: number; diproses: number; selesai: number };
}) {
    const [search, setSearch] = useState(filters.cari);
    const [status, setStatus] = useState(filters.status);
    const [selected, setSelected] = useState<InquiryRow | null>(null);

    const form = useForm({
        status: 'diproses',
        internal_notes: '',
    });

    const openDetail = (row: InquiryRow): void => {
        setSelected(row);
        form.setData({
            status: row.status,
            internal_notes: row.internal_notes,
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Kotak Pesan Masyarakat" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Kotak Pesan Masyarakat</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Tindak lanjuti pesan dan pertanyaan warga yang dikirim melalui halaman Kontak Website Publik.
                    </p>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    <Card className="p-4 flex items-center justify-between">
                        <span className="text-xs font-semibold text-slate-600">Pesan Baru</span>
                        <span className="font-mono text-xl font-bold text-[#B85D19] tabular-nums">{counts.baru}</span>
                    </Card>
                    <Card className="p-4 flex items-center justify-between">
                        <span className="text-xs font-semibold text-slate-600">Sedang Diproses</span>
                        <span className="font-mono text-xl font-bold text-blue-700 tabular-nums">{counts.diproses}</span>
                    </Card>
                    <Card className="p-4 flex items-center justify-between">
                        <span className="text-xs font-semibold text-slate-600">Selesai Ditanggapi</span>
                        <span className="font-mono text-xl font-bold text-[#14533D] tabular-nums">{counts.selesai}</span>
                    </Card>
                </div>

                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/admin/kotak-pesan',
                                { ...(search ? { cari: search } : {}), ...(status ? { status } : {}) },
                                { preserveState: true, replace: true },
                            );
                        }}
                        className="grid gap-3 sm:grid-cols-12"
                    >
                        <div className="relative sm:col-span-6">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari kode tiket, nama pengirim, atau perihal..." className="pl-9" />
                        </div>
                        <div className="sm:col-span-4">
                            <SelectNative value={status} onChange={(e) => setStatus(e.target.value)}>
                                <option value="">Semua Status</option>
                                <option value="baru">Baru</option>
                                <option value="diproses">Diproses</option>
                                <option value="selesai">Selesai</option>
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" variant="outline" className="w-full">Filter</Button>
                        </div>
                    </form>
                </Card>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Kotak Pesan Publik">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Tiket &amp; Pengirim</th>
                                    <th className="px-4 py-3">Perihal</th>
                                    <th className="px-4 py-3">Masuk</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {inquiries.data.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-mono text-xs font-bold text-[#14533D]">{row.ticket_code}</p>
                                            <p className="font-semibold text-slate-900">{row.sender_name}</p>
                                            <p className="text-xs text-slate-500 tabular-nums">{row.sender_phone}</p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <p className="font-medium text-slate-900">{row.subject}</p>
                                            <p className="line-clamp-1 text-xs text-slate-500">{row.message}</p>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-600">{formatTanggal(row.created_at, true)}</td>
                                        <td className="px-4 py-3">
                                            <Badge tone={row.status === 'baru' ? 'accent' : row.status === 'diproses' ? 'info' : 'success'}>
                                                {row.status}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button type="button" size="sm" variant="outline" onClick={() => openDetail(row)}>
                                                Tindak Lanjuti
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="px-4 pb-4"><PaginationNav data={inquiries} /></div>
                </Card>
            </div>

            <Dialog open={selected !== null} onOpenChange={(o) => !o && setSelected(null)}>
                {selected && (
                    <DialogContent title={`Tiket ${selected.ticket_code}`} description={`Dari ${selected.sender_name} (${selected.sender_phone})`}>
                        <div className="space-y-4">
                            <div className="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
                                <p className="font-bold text-slate-900">{selected.subject}</p>
                                <p className="mt-2 whitespace-pre-line text-slate-700">{selected.message}</p>
                            </div>

                            <div className="flex justify-end">
                                <Button asChild variant="accent" size="sm">
                                    <a
                                        href={whatsappUrl(
                                            selected.sender_phone,
                                            `Halo ${selected.sender_name}, menanggapi pesan Anda (${selected.ticket_code}) di PKBM Karsa Belajar Nusantara...`,
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <MessageCircle className="h-4 w-4" aria-hidden="true" />
                                        Balas via WhatsApp
                                    </a>
                                </Button>
                            </div>

                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    form.patch(`/admin/kotak-pesan/${selected.id}`, {
                                        onSuccess: () => setSelected(null),
                                    });
                                }}
                                className="space-y-4 border-t border-slate-200 pt-4"
                            >
                                <div>
                                    <FieldLabel htmlFor="inq_status" required>Status Penanganan</FieldLabel>
                                    <SelectNative id="inq_status" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                        <option value="baru">Baru</option>
                                        <option value="diproses">Sedang Diproses</option>
                                        <option value="selesai">Selesai Ditanggapi</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="inq_notes">Catatan Internal Petugas</FieldLabel>
                                    <Textarea id="inq_notes" rows={3} value={form.data.internal_notes} onChange={(e) => form.setData('internal_notes', e.target.value)} />
                                </div>
                                <div className="flex justify-end gap-2">
                                    <Button type="button" variant="outline" onClick={() => setSelected(null)}>Tutup</Button>
                                    <Button type="submit" disabled={form.processing}>Simpan Status</Button>
                                </div>
                            </form>
                        </div>
                    </DialogContent>
                )}
            </Dialog>
        </AdminLayout>
    );
}
