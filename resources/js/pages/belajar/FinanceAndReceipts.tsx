import { router, useForm } from '@inertiajs/react';
import {
    ExternalLink,
    Eye,
    FileDown,
    HandHeart,
    QrCode,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import {
    PrivateDocPreviewModal,
    type PreviewablePrivateDoc,
} from '@/components/common/PrivateDocPreviewModal';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import {
    formatRupiah,
    formatTanggal,
    labelMetodeBayar,
    labelStatusPembayaran,
    labelStatusTagihan,
    labelTipePotongan,
    toneStatusPembayaran,
    toneStatusTagihan,
} from '@/lib/utils';

interface LinkedStudent {
    id: number;
    nis_local: string;
    full_name: string;
    program_name: string;
    study_group_name: string | null;
}

interface ActiveScholarship {
    id: number;
    public_friendly_label: string;
    discount_type: string;
    discount_value: number;
    academic_year_name: string;
    scope_label: string;
}

interface InvoiceItem {
    id: number;
    invoice_number: string;
    title: string;
    period_label: string | null;
    due_date: string;
    gross_amount: number;
    discount_amount: number;
    scholarship_public_label: string | null;
    net_amount: number;
    paid_amount: number;
    remaining_amount: number;
    status: string;
}

interface PaymentItem {
    id: number;
    receipt_number: string | null;
    invoice_number: string;
    invoice_title: string;
    payment_date: string;
    amount: number;
    payment_method: string;
    reference_number: string | null;
    status: string;
    reversal_reason: string | null;
    proof_document: PreviewablePrivateDoc | null;
    verification_code: string | null;
    verification_url: string | null;
    receipt_pdf_url: string | null;
}

interface Props {
    linkedStudents: LinkedStudent[];
    selectedStudentId: number | null;
    summary: {
        total_net: number;
        total_paid: number;
        total_outstanding: number;
        total_subsidy: number;
    };
    activeScholarships: ActiveScholarship[];
    invoices: InvoiceItem[];
    payments: PaymentItem[];
}

export default function FinanceAndReceipts({
    linkedStudents,
    selectedStudentId,
    summary,
    activeScholarships,
    invoices,
    payments,
}: Props) {
    const selectedStudent = linkedStudents.find((s) => s.id === selectedStudentId) ?? linkedStudents[0];
    const [uploadTarget, setUploadTarget] = useState<InvoiceItem | null>(null);
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);

    const proofForm = useForm<{
        student_invoice_id: string;
        payment_date: string;
        amount: string;
        payment_method: string;
        reference_number: string;
        notes: string;
        proof_file: File | null;
    }>({
        student_invoice_id: '',
        payment_date: new Date().toISOString().slice(0, 10),
        amount: '',
        payment_method: 'transfer_bank',
        reference_number: '',
        notes: '',
        proof_file: null,
    });

    const openUploadModal = (inv: InvoiceItem): void => {
        proofForm.setData({
            student_invoice_id: String(inv.id),
            payment_date: new Date().toISOString().slice(0, 10),
            amount: String(inv.remaining_amount),
            payment_method: 'transfer_bank',
            reference_number: '',
            notes: '',
            proof_file: null,
        });
        setUploadTarget(inv);
    };

    const submitProof = (e: React.FormEvent): void => {
        e.preventDefault();
        proofForm.post('/belajar/keuangan/bukti-bayar', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setUploadTarget(null),
        });
    };

    return (
        <BelajarLayout>
            <SeoHead title="Tagihan Pendidikan, Beasiswa & Kuitansi — Portal Warga Belajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Tagihan Pendidikan &amp; Kuitansi Resmi</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pantau rincian tagihan, keringanan beasiswa, unggah bukti transfer, serta unduh kuitansi
                            resmi ber-QR Code.
                        </p>
                    </div>

                    {linkedStudents.length > 1 && (
                        <div className="flex flex-wrap gap-2">
                            {linkedStudents.map((st) => (
                                <Button
                                    key={st.id}
                                    type="button"
                                    size="sm"
                                    variant={st.id === selectedStudent?.id ? 'primary' : 'outline'}
                                    onClick={() =>
                                        router.get('/belajar/keuangan', { wb: st.id }, { preserveScroll: true })
                                    }
                                >
                                    {st.full_name}
                                </Button>
                            ))}
                        </div>
                    )}
                </div>

                {/* Privacy-Friendly Scholarship Banner */}
                {activeScholarships.length > 0 && (
                    <Card className="border-[#14533D]/25 bg-[#E9F3EE]/60 p-5">
                        <div className="flex items-start gap-3">
                            <HandHeart className="h-5 w-5 shrink-0 text-[#14533D] mt-0.5" aria-hidden="true" />
                            <div className="space-y-1.5">
                                <p className="text-sm font-bold text-[#14533D]">
                                    Program Beasiswa / Keringanan Biaya Aktif
                                </p>
                                {activeScholarships.map((sc) => (
                                    <p key={sc.id} className="text-xs text-slate-800">
                                        <strong>{sc.public_friendly_label}</strong> &mdash;{' '}
                                        {labelTipePotongan(sc.discount_type, sc.discount_value)} ({sc.scope_label},{' '}
                                        {sc.academic_year_name})
                                    </p>
                                ))}
                            </div>
                        </div>
                    </Card>
                )}

                {/* KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Card className="p-4">
                        <p className="text-xs text-slate-500">Total Tagihan Bersih</p>
                        <p className="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums">
                            {formatRupiah(summary.total_net)}
                        </p>
                        {summary.total_subsidy > 0 && (
                            <p className="mt-0.5 text-[11px] text-[#14533D]">
                                Keringanan aktif: {formatRupiah(summary.total_subsidy)}
                            </p>
                        )}
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs text-slate-500">Total Sudah Dibayar</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#14533D] tabular-nums">
                            {formatRupiah(summary.total_paid)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs text-slate-500">Sisa Tagihan Belum Dibayar</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#B85D19] tabular-nums">
                            {formatRupiah(summary.total_outstanding)}
                        </p>
                    </Card>
                </div>

                {/* Invoices Table */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">Daftar Tagihan Pendidikan</h2>
                    </div>

                    {invoices.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Tidak Ada Tagihan Pendidikan"
                                description="Belum ada tagihan biaya pendidikan yang diterbitkan pada akun Warga Belajar ini."
                            />
                        </div>
                    ) : (
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Daftar tagihan pendidikan Warga Belajar"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[780px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-3">Tagihan &amp; Jatuh Tempo</th>
                                        <th className="px-3 py-3 text-right">Bruto / Keringanan</th>
                                        <th className="px-3 py-3 text-right">Tagihan Bersih</th>
                                        <th className="px-3 py-3 text-right">Sisa Bayar</th>
                                        <th className="px-3 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {invoices.map((inv) => (
                                        <tr key={inv.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">
                                                    {inv.invoice_number}
                                                </p>
                                                <p className="font-semibold text-slate-900">{inv.title}</p>
                                                <p className="text-[11px] text-slate-500">
                                                    Jatuh tempo: {formatTanggal(inv.due_date)}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 text-right text-xs font-mono tabular-nums">
                                                <p>{formatRupiah(inv.gross_amount)}</p>
                                                {inv.discount_amount > 0 && (
                                                    <p className="text-[#14533D]">
                                                        -{formatRupiah(inv.discount_amount)} (
                                                        {inv.scholarship_public_label || 'Beasiswa PKBM'})
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-right font-mono font-bold text-slate-900 tabular-nums">
                                                {formatRupiah(inv.net_amount)}
                                            </td>
                                            <td className="px-3 py-3 text-right font-mono font-bold text-[#B85D19] tabular-nums">
                                                {formatRupiah(inv.remaining_amount)}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge tone={toneStatusTagihan(inv.status)}>
                                                    {labelStatusTagihan(inv.status)}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {inv.remaining_amount > 0 && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() => openUploadModal(inv)}
                                                    >
                                                        <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                                        Kirim Bukti Transfer
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>

                {/* Payments & Receipts */}
                <Card className="overflow-hidden">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-base font-bold text-slate-900">Riwayat Pembayaran &amp; Kuitansi Resmi</h2>
                    </div>

                    {payments.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum Ada Riwayat Pembayaran"
                                description="Kuitansi resmi PDF ber-QR Code akan tersedia di sini setelah pembayaran diverifikasi oleh Bendahara PKBM."
                            />
                        </div>
                    ) : (
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Riwayat pembayaran dan kuitansi resmi"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[780px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-3">Nomor Kuitansi</th>
                                        <th className="px-4 py-3">Tagihan</th>
                                        <th className="px-3 py-3 text-right">Nominal</th>
                                        <th className="px-3 py-3">Status &amp; QR</th>
                                        <th className="px-4 py-3 text-right">Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {payments.map((pay) => (
                                        <tr key={pay.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">
                                                    {pay.receipt_number || 'Menunggu Verifikasi'}
                                                </p>
                                                <p className="text-[11px] text-slate-500">
                                                    {formatTanggal(pay.payment_date)} &bull;{' '}
                                                    {labelMetodeBayar(pay.payment_method)}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <p className="font-semibold text-slate-900">{pay.invoice_title}</p>
                                                <p className="text-slate-500">{pay.invoice_number}</p>
                                            </td>
                                            <td className="px-3 py-3 text-right font-mono font-bold text-slate-900 tabular-nums">
                                                {formatRupiah(pay.amount)}
                                            </td>
                                            <td className="px-3 py-3 space-y-1">
                                                <Badge tone={toneStatusPembayaran(pay.status)}>
                                                    {labelStatusPembayaran(pay.status)}
                                                </Badge>
                                                {pay.verification_code && pay.verification_url && (
                                                    <a
                                                        href={pay.verification_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="flex items-center gap-1 font-mono text-[11px] text-[#14533D] hover:underline"
                                                    >
                                                        <QrCode className="h-3 w-3" aria-hidden="true" />
                                                        {pay.verification_code}
                                                        <ExternalLink className="h-2.5 w-2.5" aria-hidden="true" />
                                                    </a>
                                                )}
                                                {pay.reversal_reason && (
                                                    <p className="text-[11px] text-red-700">{pay.reversal_reason}</p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <div className="flex justify-end gap-1.5">
                                                    {pay.proof_document && (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setPreviewDoc(pay.proof_document)}
                                                        >
                                                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Bukti
                                                        </Button>
                                                    )}
                                                    {pay.receipt_pdf_url && (
                                                        <Button asChild size="sm">
                                                            <a
                                                                href={pay.receipt_pdf_url}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                            >
                                                                <FileDown
                                                                    className="h-3.5 w-3.5"
                                                                    aria-hidden="true"
                                                                />
                                                                Kuitansi PDF
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />

            {/* Submit Payment Proof Dialog */}
            <Dialog open={uploadTarget !== null} onOpenChange={(o) => !o && setUploadTarget(null)}>
                <DialogContent
                    title={`Kirim Bukti Pembayaran — ${uploadTarget?.invoice_number ?? ''}`}
                    description={`Sisa tagihan: ${formatRupiah(uploadTarget?.remaining_amount ?? 0)}. Berkas disimpan aman di penyimpanan privat dan hanya dapat diakses Anda serta Bendahara PKBM.`}
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={submitProof} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="pr-date" required>
                                    Tanggal Transfer
                                </FieldLabel>
                                <Input
                                    id="pr-date"
                                    type="date"
                                    required
                                    value={proofForm.data.payment_date}
                                    onChange={(e) => proofForm.setData('payment_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="pr-method" required>
                                    Metode Transfer
                                </FieldLabel>
                                <SelectNative
                                    id="pr-method"
                                    value={proofForm.data.payment_method}
                                    onChange={(e) => proofForm.setData('payment_method', e.target.value)}
                                >
                                    <option value="transfer_bank">Transfer Bank</option>
                                    <option value="qris">QRIS</option>
                                </SelectNative>
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="pr-amt" required>
                                    Nominal Ditransfer (Rp)
                                </FieldLabel>
                                <Input
                                    id="pr-amt"
                                    type="number"
                                    min={1}
                                    required
                                    value={proofForm.data.amount}
                                    onChange={(e) => proofForm.setData('amount', e.target.value)}
                                />
                                <FieldError message={proofForm.errors.amount} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="pr-ref">No. Referensi (Opsional)</FieldLabel>
                                <Input
                                    id="pr-ref"
                                    value={proofForm.data.reference_number}
                                    onChange={(e) => proofForm.setData('reference_number', e.target.value)}
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="pr-file" required>
                                Berkas Bukti Transfer (PDF / JPG / PNG, maks. 4 MB)
                            </FieldLabel>
                            <Input
                                id="pr-file"
                                type="file"
                                required
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                onChange={(e) => proofForm.setData('proof_file', e.target.files?.[0] ?? null)}
                            />
                            <FieldError message={proofForm.errors.proof_file} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="pr-notes">Catatan Tambahan</FieldLabel>
                            <Textarea
                                id="pr-notes"
                                rows={2}
                                value={proofForm.data.notes}
                                onChange={(e) => proofForm.setData('notes', e.target.value)}
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setUploadTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={proofForm.processing}>
                                <Upload className="h-4 w-4" aria-hidden="true" />
                                {proofForm.processing ? 'Mengunggah...' : 'Kirim ke Bendahara'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </BelajarLayout>
    );
}
