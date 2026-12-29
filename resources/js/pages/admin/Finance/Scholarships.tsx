import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, HandHeart, Plus, RefreshCw, ShieldCheck, XCircle } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatRupiah,
    labelKategoriBeasiswaInternal,
    labelTipePotongan,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface ScholarshipRow {
    id: number;
    scholarship_code: string;
    student_id: number;
    nis_local: string;
    student_name: string;
    program_name: string;
    academic_year_name: string;
    fee_component_name: string;
    aid_category: string;
    public_friendly_label: string;
    discount_type: string;
    discount_value: number;
    status: string;
    submission_notes: string | null;
    proposer_name: string;
    approver_name: string | null;
    approved_at: string | null;
    approval_notes: string | null;
}

interface Props {
    summary: {
        approved_count: number;
        pending_count: number;
        total_subsidy_applied: number;
    };
    scholarships: Paginated<ScholarshipRow>;
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    feeComponents: Array<{ id: number; code: string; name: string }>;
    activeStudents: Array<{ id: number; label: string }>;
    canManage: boolean;
    canApprove: boolean;
    filters: {
        academic_year_id: number | string;
        status: string;
    };
}

export default function ScholarshipsPage({
    summary,
    scholarships,
    academicYears,
    feeComponents,
    activeStudents,
    canManage,
    canApprove,
    filters,
}: Props) {
    const [createOpen, setCreateOpen] = useState(false);
    const [decideTarget, setDecideTarget] = useState<{ row: ScholarshipRow; decision: 'disetujui' | 'ditolak' } | null>(null);

    const createForm = useForm({
        student_id: String(activeStudents[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id),
        fee_component_id: '',
        aid_category: 'dhuafa',
        public_friendly_label: 'Beasiswa Pendidikan Karsa Belajar',
        discount_type: 'pembebasan_penuh',
        discount_value: '100',
        submission_notes: '',
    });

    const decideForm = useForm({
        decision: 'disetujui' as 'disetujui' | 'ditolak',
        approval_notes: '',
        apply_to_open_invoices: true,
    });

    const applyFilter = (key: 'academic_year_id' | 'status', value: string): void => {
        router.get(
            '/admin/keuangan/beasiswa',
            {
                academic_year_id: key === 'academic_year_id' ? value : filters.academic_year_id,
                status: key === 'status' ? value : filters.status,
            },
            { preserveScroll: true },
        );
    };

    const submitCreate = (e: React.FormEvent): void => {
        e.preventDefault();
        createForm.post('/admin/keuangan/beasiswa', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset('submission_notes');
            },
        });
    };

    const openDecision = (row: ScholarshipRow, decision: 'disetujui' | 'ditolak'): void => {
        decideForm.setData({
            decision,
            approval_notes:
                decision === 'disetujui'
                    ? 'Disetujui berdasarkan verifikasi dokumen sosial-ekonomi lembaga.'
                    : '',
            apply_to_open_invoices: true,
        });
        setDecideTarget({ row, decision });
    };

    const submitDecision = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!decideTarget) {
            return;
        }
        decideForm.post(`/admin/keuangan/beasiswa/${decideTarget.row.id}/keputusan`, {
            preserveScroll: true,
            onSuccess: () => setDecideTarget(null),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Beasiswa, Keringanan & Subsidi WB — Workspace Keuangan" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Beasiswa, Keringanan &amp; Subsidi Warga Belajar
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pengajuan pembebasan biaya penuh (100%), potongan persentase, atau nominal tetap dengan alur
                            persetujuan resmi Ketua PKBM dan label ramah privasi pada kuitansi/portal WB.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" size="sm" onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Ajukan Beasiswa / Subsidi
                        </Button>
                    )}
                </div>

                {/* KPI Cards */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Beasiswa Aktif Disetujui</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.approved_count} WB
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Menunggu Persetujuan Ketua PKBM</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-amber-700 tabular-nums">
                            {summary.pending_count} pengajuan
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Total Nilai Subsidi Diterapkan</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {formatRupiah(summary.total_subsidy_applied)}
                        </p>
                    </Card>
                </div>

                {/* Privacy Notice */}
                <div className="flex items-start gap-3 rounded-xl border border-[#14533D]/20 bg-[#E9F3EE]/60 px-4 py-3 text-xs text-slate-800">
                    <ShieldCheck className="h-4 w-4 shrink-0 mt-0.5 text-[#14533D]" aria-hidden="true" />
                    <p>
                        <strong>Perlindungan Martabat &amp; Privasi Warga Belajar:</strong> Kategori internal (seperti{' '}
                        <em>Yatim/Piatu</em>, <em>Dhuafa</em>, atau <em>Penerima Bansos</em>) hanya tampil di panel
                        pengelola ini. Pada kuitansi PDF dan portal <code>/belajar</code>, sistem hanya menampilkan{' '}
                        <strong>Label Ramah Privasi</strong>.
                    </p>
                </div>

                {/* Filters */}
                <Card className="p-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <FieldLabel htmlFor="sc-year">Tahun Ajaran</FieldLabel>
                            <SelectNative
                                id="sc-year"
                                value={String(filters.academic_year_id)}
                                onChange={(e) => applyFilter('academic_year_id', e.target.value)}
                            >
                                {academicYears.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {y.name} {y.is_active ? '(Aktif)' : ''}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="sc-status">Status Persetujuan</FieldLabel>
                            <SelectNative
                                id="sc-status"
                                value={filters.status}
                                onChange={(e) => applyFilter('status', e.target.value)}
                            >
                                <option value="">Semua Status</option>
                                <option value="diajukan">Menunggu Persetujuan Ketua</option>
                                <option value="disetujui">Disetujui</option>
                                <option value="ditolak">Ditolak</option>
                            </SelectNative>
                        </div>
                    </div>
                </Card>

                {/* Table */}
                <Card className="overflow-hidden">
                    {scholarships.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum Ada Pengajuan Beasiswa"
                                description="Gunakan tombol Ajukan Beasiswa / Subsidi untuk mengusulkan pembebasan atau keringanan biaya bagi Warga Belajar."
                            />
                        </div>
                    ) : (
                        <>
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Daftar pengajuan dan persetujuan beasiswa Warga Belajar"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[920px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Warga Belajar</th>
                                            <th className="px-4 py-3">Kategori Internal &amp; Label Kuitansi</th>
                                            <th className="px-3 py-3">Skema Potongan</th>
                                            <th className="px-3 py-3">Status &amp; Persetujuan</th>
                                            <th className="px-4 py-3 text-right">Aksi Ketua PKBM</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {scholarships.data.map((row) => (
                                            <tr key={row.id} className="hover:bg-slate-50/70">
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-bold text-[#14533D]">
                                                        {row.scholarship_code}
                                                    </p>
                                                    <p className="font-semibold text-slate-900">{row.student_name}</p>
                                                    <p className="text-xs text-slate-500">
                                                        NIS {row.nis_local} &bull; {row.program_name}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-xs space-y-1">
                                                    <Badge tone="neutral">
                                                        Internal: {labelKategoriBeasiswaInternal(row.aid_category)}
                                                    </Badge>
                                                    <p className="font-medium text-slate-800">
                                                        Label Kuitansi: &ldquo;{row.public_friendly_label}&rdquo;
                                                    </p>
                                                    <p className="text-slate-500">Cakupan: {row.fee_component_name}</p>
                                                </td>
                                                <td className="px-3 py-3 text-xs">
                                                    <p className="font-bold text-[#14533D]">
                                                        {labelTipePotongan(row.discount_type, row.discount_value)}
                                                    </p>
                                                    <p className="text-slate-500">Diusulkan: {row.proposer_name}</p>
                                                </td>
                                                <td className="px-3 py-3 text-xs space-y-1">
                                                    <Badge
                                                        tone={
                                                            row.status === 'disetujui'
                                                                ? 'success'
                                                                : row.status === 'ditolak'
                                                                  ? 'danger'
                                                                  : 'warning'
                                                        }
                                                    >
                                                        {row.status === 'disetujui'
                                                            ? 'Disetujui Ketua PKBM'
                                                            : row.status === 'ditolak'
                                                              ? 'Ditolak'
                                                              : 'Menunggu Ketua PKBM'}
                                                    </Badge>
                                                    {row.approver_name && (
                                                        <p className="text-slate-500">Oleh: {row.approver_name}</p>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    {canApprove ? (
                                                        <div className="flex flex-wrap justify-end gap-1.5">
                                                            {row.status === 'diajukan' && (
                                                                <>
                                                                    <Button
                                                                        type="button"
                                                                        size="sm"
                                                                        onClick={() => openDecision(row, 'disetujui')}
                                                                    >
                                                                        <CheckCircle2
                                                                            className="h-3.5 w-3.5"
                                                                            aria-hidden="true"
                                                                        />
                                                                        Setujui
                                                                    </Button>
                                                                    <Button
                                                                        type="button"
                                                                        variant="danger"
                                                                        size="sm"
                                                                        onClick={() => openDecision(row, 'ditolak')}
                                                                    >
                                                                        <XCircle
                                                                            className="h-3.5 w-3.5"
                                                                            aria-hidden="true"
                                                                        />
                                                                        Tolak
                                                                    </Button>
                                                                </>
                                                            )}
                                                            {row.status === 'disetujui' && (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        router.post(
                                                                            `/admin/keuangan/beasiswa/${row.id}/terapkan-tagihan`,
                                                                            {},
                                                                            { preserveScroll: true },
                                                                        )
                                                                    }
                                                                >
                                                                    <RefreshCw
                                                                        className="h-3.5 w-3.5"
                                                                        aria-hidden="true"
                                                                    />
                                                                    Terapkan ke Tagihan
                                                                </Button>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="text-xs text-slate-400">
                                                            Wewenang Ketua PKBM
                                                        </span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <div className="px-5 pb-4">
                                <PaginationNav data={scholarships} />
                            </div>
                        </>
                    )}
                </Card>
            </div>

            {/* Create Proposal Dialog */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent
                    title="Ajukan Beasiswa / Keringanan Biaya WB"
                    description="Pengajuan akan berstatus Menunggu Persetujuan hingga disahkan oleh Ketua PKBM."
                    maxWidth="max-w-xl"
                >
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="sc-wb" required>
                                Warga Belajar Penerima
                            </FieldLabel>
                            <SelectNative
                                id="sc-wb"
                                value={createForm.data.student_id}
                                onChange={(e) => createForm.setData('student_id', e.target.value)}
                            >
                                {activeStudents.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.label}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="sc-cat" required>
                                    Kategori Sasaran (Internal)
                                </FieldLabel>
                                <SelectNative
                                    id="sc-cat"
                                    value={createForm.data.aid_category}
                                    onChange={(e) => createForm.setData('aid_category', e.target.value)}
                                >
                                    <option value="yatim_piatu">Yatim / Piatu</option>
                                    <option value="dhuafa">Keluarga Dhuafa</option>
                                    <option value="penerima_bansos">Penerima Bansos / KIP / PKH</option>
                                    <option value="prestasi_akademik">Prestasi Akademik / Keterampilan</option>
                                    <option value="subsidi_silang_lembaga">Subsidi Silang Lembaga</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sc-comp">Cakupan Komponen Biaya</FieldLabel>
                                <SelectNative
                                    id="sc-comp"
                                    value={createForm.data.fee_component_id}
                                    onChange={(e) => createForm.setData('fee_component_id', e.target.value)}
                                >
                                    <option value="">Seluruh Komponen Biaya</option>
                                    {feeComponents.map((fc) => (
                                        <option key={fc.id} value={fc.id}>
                                            {fc.code} — {fc.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="sc-label" required>
                                Label Ramah Privasi (Tampil pada Kuitansi &amp; Portal WB)
                            </FieldLabel>
                            <Input
                                id="sc-label"
                                required
                                value={createForm.data.public_friendly_label}
                                onChange={(e) => createForm.setData('public_friendly_label', e.target.value)}
                                placeholder="Contoh: Beasiswa Pendidikan Karsa Belajar"
                            />
                            <FieldError message={createForm.errors.public_friendly_label} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="sc-type" required>
                                    Jenis Potongan
                                </FieldLabel>
                                <SelectNative
                                    id="sc-type"
                                    value={createForm.data.discount_type}
                                    onChange={(e) => createForm.setData('discount_type', e.target.value)}
                                >
                                    <option value="pembebasan_penuh">Pembebasan Penuh (100% Gratis)</option>
                                    <option value="persentase">Potongan Persentase (%)</option>
                                    <option value="nominal_tetap">Potongan Nominal Tetap (Rp)</option>
                                </SelectNative>
                            </div>
                            {createForm.data.discount_type !== 'pembebasan_penuh' && (
                                <div>
                                    <FieldLabel htmlFor="sc-val" required>
                                        {createForm.data.discount_type === 'persentase'
                                            ? 'Persentase Potongan (%)'
                                            : 'Nominal Potongan (Rp)'}
                                    </FieldLabel>
                                    <Input
                                        id="sc-val"
                                        type="number"
                                        min={1}
                                        max={createForm.data.discount_type === 'persentase' ? 100 : 999999999}
                                        required
                                        value={createForm.data.discount_value}
                                        onChange={(e) => createForm.setData('discount_value', e.target.value)}
                                    />
                                </div>
                            )}
                        </div>

                        <div>
                            <FieldLabel htmlFor="sc-notes">Catatan Verifikasi Internal</FieldLabel>
                            <Textarea
                                id="sc-notes"
                                rows={2}
                                value={createForm.data.submission_notes}
                                onChange={(e) => createForm.setData('submission_notes', e.target.value)}
                            />
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={createForm.processing}>
                                <HandHeart className="h-4 w-4" aria-hidden="true" />
                                Kirim ke Ketua PKBM
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Approval / Rejection Dialog */}
            <Dialog open={decideTarget !== null} onOpenChange={(o) => !o && setDecideTarget(null)}>
                <DialogContent
                    title={
                        decideTarget?.decision === 'disetujui'
                            ? `Setujui Beasiswa ${decideTarget.row.scholarship_code}`
                            : `Tolak Pengajuan ${decideTarget?.row.scholarship_code ?? ''}`
                    }
                    description={`${decideTarget?.row.student_name ?? ''} — ${decideTarget ? labelTipePotongan(decideTarget.row.discount_type, decideTarget.row.discount_value) : ''}`}
                    maxWidth="max-w-md"
                >
                    <form onSubmit={submitDecision} className="space-y-4">
                        {decideTarget?.decision === 'disetujui' && (
                            <label className="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300"
                                    checked={decideForm.data.apply_to_open_invoices}
                                    onChange={(e) =>
                                        decideForm.setData('apply_to_open_invoices', e.target.checked)
                                    }
                                />
                                Otomatis terapkan ke tagihan terbuka WB saat ini (beserta jurnal penyesuaian)
                            </label>
                        )}
                        <div>
                            <FieldLabel htmlFor="dec-notes">Catatan Keputusan Ketua PKBM</FieldLabel>
                            <Textarea
                                id="dec-notes"
                                rows={3}
                                value={decideForm.data.approval_notes}
                                onChange={(e) => decideForm.setData('approval_notes', e.target.value)}
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setDecideTarget(null)}>
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant={decideTarget?.decision === 'disetujui' ? 'primary' : 'danger'}
                                disabled={decideForm.processing}
                            >
                                {decideTarget?.decision === 'disetujui' ? 'Sahkan Beasiswa' : 'Tolak Pengajuan'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
