import { router, useForm } from '@inertiajs/react';
import { Plus, XCircle } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';

interface TutorBookingsProps {
    facilities: Array<{ id: number; code: string; name: string; category: string; capacity: number | null }>;
    bookings: Array<{
        id: number;
        facility_name: string;
        purpose: string;
        notes: string | null;
        starts_at: string;
        ends_at: string;
        status: string;
        rejection_reason: string | null;
        approver_name: string | null;
    }>;
}

export default function TutorFacilityBookings({ facilities, bookings }: TutorBookingsProps) {
    const form = useForm({
        facility_id: String(facilities[0]?.id ?? ''),
        purpose: '',
        notes: '',
        starts_at: '',
        ends_at: '',
    });

    return (
        <TutorLayout>
            <SeoHead title="Peminjaman Ruang Belajar" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Peminjaman Ruang Belajar &amp; Lab Praktik</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Ajukan pemakaian ruang kelas, lab komputer, studio tata boga, atau TBM untuk sesi tutorial tambahan.
                    </p>
                </div>

                <Card className="p-6">
                    <h2 className="text-base font-bold text-slate-900">Ajukan Pemakaian Ruang</h2>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/tutor/peminjaman-ruang', {
                                onSuccess: () => form.reset('purpose', 'notes', 'starts_at', 'ends_at'),
                            });
                        }}
                        className="mt-4 grid gap-4 sm:grid-cols-2"
                    >
                        <div>
                            <FieldLabel htmlFor="t_fac" required>Pilih Ruang / Fasilitas</FieldLabel>
                            <SelectNative id="t_fac" value={form.data.facility_id} onChange={(e) => form.setData('facility_id', e.target.value)}>
                                {facilities.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.name} {f.capacity ? `(Kap. ${f.capacity})` : ''}
                                    </option>
                                ))}
                            </SelectNative>
                            <FieldError message={form.errors.facility_id} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="t_purpose" required>Keperluan Kegiatan</FieldLabel>
                            <Input id="t_purpose" value={form.data.purpose} onChange={(e) => form.setData('purpose', e.target.value)} placeholder="Contoh: Tutorial Tambahan Matematika Paket C" required />
                            <FieldError message={form.errors.purpose} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="t_start" required>Waktu Mulai</FieldLabel>
                            <Input id="t_start" type="datetime-local" value={form.data.starts_at} onChange={(e) => form.setData('starts_at', e.target.value)} required />
                            <FieldError message={form.errors.starts_at} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="t_end" required>Waktu Selesai</FieldLabel>
                            <Input id="t_end" type="datetime-local" value={form.data.ends_at} onChange={(e) => form.setData('ends_at', e.target.value)} required />
                            <FieldError message={form.errors.ends_at} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="t_notes">Catatan Kebutuhan Alat (Opsional)</FieldLabel>
                            <Textarea id="t_notes" rows={2} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        </div>
                        <div className="sm:col-span-2 flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                Kirim Pengajuan
                            </Button>
                        </div>
                    </form>
                </Card>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Riwayat Peminjaman Ruang Tutor">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Ruang &amp; Kegiatan</th>
                                    <th className="px-4 py-3">Jadwal</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {bookings.map((b) => (
                                    <tr key={b.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{b.facility_name}</p>
                                            <p className="text-xs text-slate-600">{b.purpose}</p>
                                            {b.rejection_reason && (
                                                <p className="mt-1 text-xs text-red-700">Alasan: {b.rejection_reason}</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-600">
                                            <div>{formatTanggal(b.starts_at, true)}</div>
                                            <div>s.d. {formatTanggal(b.ends_at, true)}</div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone={b.status === 'disetujui' ? 'success' : b.status === 'diajukan' ? 'warning' : b.status === 'ditolak' ? 'danger' : 'neutral'}>
                                                {b.status}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {(b.status === 'diajukan' || b.status === 'disetujui') && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() => router.patch(`/tutor/peminjaman-ruang/${b.id}/batal`)}
                                                >
                                                    <XCircle className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                                    Batalkan
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </TutorLayout>
    );
}
