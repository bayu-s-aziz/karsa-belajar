import { Link, router, useForm } from '@inertiajs/react';
import {
    Ban,
    CheckCircle2,
    ExternalLink,
    Eye,
    FileDown,
    HandHeart,
    Plus,
    QrCode,
    Receipt,
    RotateCcw,
    Search,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import {
    PrivateDocPreviewModal,
    type PreviewablePrivateDoc,
} from '@/components/common/PrivateDocPreviewModal';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatRupiah,
    formatTanggal,
    labelMetodeBayar,
    labelStatusPembayaran,
    labelStatusTagihan,
    toneStatusPembayaran,
    toneStatusTagihan,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface InvoiceRow {
    id: number;
    invoice_number: string;
    student_id: number;
    nis_local: string;
    student_name: string;
    program_name: string;
    study_group_name: string;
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

interface PaymentRow {
    id: number;
    receipt_number: string | null;
    invoice_number: string;
    invoice_title: string;
    nis_local: string;
    student_name: string;
    cash_account_label: string | null;
    payment_date: string;
    amount: number;
    payment_method: string;
    reference_number: string | null;
    status: string;
    notes: string | null;
    reversal_reason: string | null;
    receiver_name: string | null;
    proof_document: PreviewablePrivateDoc | null;
    verification_code: string | null;
    verification_url: string | null;
    receipt_pdf_url: string | null;
}

interface FeeComponentItem {
    id: number;
    code: string;
    name: string;
    education_program_id: number | null;
    program_name: string;
    category: string;
    billing_frequency: string;
    default_amount: number;
    is_mandatory: boolean;
    is_active: boolean;
}

interface Props {
    activeTab: 'tagihan' | 'pembayaran' | 'komponen';
    canManage: boolean;
    summary: {
        total_net_billed: number;
        total_paid: number;
        total_discount: number;
        total_outstanding: number;
        pending_verification_count: number;
    };
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    programs: Array<{ id: number; name: string }>;
    studyGroups: Array<{ id: number; code: string; name: string }>;
    activeStudents: Array<{ id: number; label: string }>;
    cashAccounts: Array<{ id: number; code: string; name: string; current_balance: number }>;
    feeComponents: FeeComponentItem[];
    invoices: Paginated<InvoiceRow>;
    payments: Paginated<PaymentRow>;
    filters: {
        academic_year_id: number | string;
        status: string;
        cari: string;
    };
}

export default function BillingAndPayments({
    activeTab,
    canManage,
    summary,
    academicYears,
    programs,
    studyGroups,
    activeStudents,
    cashAccounts,
    feeComponents,
    invoices,
    payments,
    filters,
}: Props) {
    const [searchText, setSearchText] = useState(filters.cari);
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [issueOpen, setIssueOpen] = useState(false);
    const [payInvoiceTarget, setPayInvoiceTarget] = useState<InvoiceRow | null>(null);
    const [confirmTarget, setConfirmTarget] = useState<PaymentRow | null>(null);
    const [rejectTarget, setRejectTarget] = useState<PaymentRow | null>(null);
    const [reverseTarget, setReverseTarget] = useState<PaymentRow | null>(null);
    const [feeDialogOpen, setFeeDialogOpen] = useState(false);

    const issueForm = useForm({
        academic_year_id: String(filters.academic_year_id),
        target_mode: 'rombel',
        student_id: String(activeStudents[0]?.id ?? ''),
        study_group_id: String(studyGroups[0]?.id ?? ''),
        fee_component_id: String(feeComponents[0]?.id ?? ''),
        title: feeComponents[0]?.name ?? 'Iuran Bulanan Pendidikan Kesetaraan',
        period_label: 'Desember 2026',
        due_date: new Date().toISOString().slice(0, 10),
        gross_amount: String(feeComponents[0]?.default_amount ?? 150000),
        notes: '',
    });

    const payForm = useForm<{
        student_invoice_id: string;
        cash_account_id: string;
        payment_date: string;
        amount: string;
        payment_method: string;
        reference_number: string;
        notes: string;
        proof_file: File | null;
    }>({
        student_invoice_id: '',
        cash_account_id: String(cashAccounts[0]?.id ?? ''),
        payment_date: new Date().toISOString().slice(0, 10),
        amount: '',
        payment_method: 'tunai',
        reference_number: '',
        notes: '',
        proof_file: null,
    });

    const confirmForm = useForm({
        cash_account_id: String(cashAccounts[1]?.id ?? cashAccounts[0]?.id ?? ''),
        notes: '',
    });

    const rejectForm = useForm({ reason: '' });
    const reverseForm = useForm({ reversal_reason: '' });

    const feeForm = useForm({
        code: '',
        name: '',
        education_program_id: '',
        category: 'iuran_bulanan',
        billing_frequency: 'bulanan',
        default_amount: '100000',
        is_mandatory: true,
        is_active: true,
    });

    const navigate = (patch: Partial<{ tab: string; academic_year_id: string; status: string; cari: string }>): void => {
        router.get(
            '/admin/keuangan/tagihan',
            {
                tab: patch.tab ?? activeTab,
                academic_year_id: patch.academic_year_id ?? filters.academic_year_id,
                status: patch.status ?? filters.status,
                cari: patch.cari ?? searchText,
            },
            { preserveScroll: true },
        );
    };

    const handleFeeComponentSelect = (componentId: string): void => {
        const comp = feeComponents.find((c) => String(c.id) === componentId);
        issueForm.setData({
            ...issueForm.data,
            fee_component_id: componentId,
            title: comp ? comp.name : issueForm.data.title,
            gross_amount: comp ? String(comp.default_amount) : issueForm.data.gross_amount,
        });
    };

    const openRecordPayment = (inv: InvoiceRow): void => {
        payForm.setData({
            student_invoice_id: String(inv.id),
            cash_account_id: String(cashAccounts[0]?.id ?? ''),
            payment_date: new Date().toISOString().slice(0, 10),
            amount: String(inv.remaining_amount),
            payment_method: 'tunai',
            reference_number: '',
            notes: '',
            proof_file: null,
        });
        setPayInvoiceTarget(inv);
    };

    const submitIssue = (e: React.FormEvent): void => {
        e.preventDefault();
        issueForm.post('/admin/keuangan/tagihan/terbitkan', {
            preserveScroll: true,
            onSuccess: () => setIssueOpen(false),
        });
    };

    const submitPayment = (e: React.FormEvent): void => {
        e.preventDefault();
        payForm.post('/admin/keuangan/pembayaran', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setPayInvoiceTarget(null),
        });
    };

    const submitConfirm = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!confirmTarget) {
            return;
        }
        confirmForm.post(`/admin/keuangan/pembayaran/${confirmTarget.id}/verifikasi`, {
            preserveScroll: true,
            onSuccess: () => setConfirmTarget(null),
        });
    };

    const submitReject = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!rejectTarget) {
            return;
        }
        rejectForm.post(`/admin/keuangan/pembayaran/${rejectTarget.id}/tolak`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    const submitReverse = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!reverseTarget) {
            return;
        }
        reverseForm.post(`/admin/keuangan/pembayaran/${reverseTarget.id}/batal`, {
            preserveScroll: true,
            onSuccess: () => {
                setReverseTarget(null);
                reverseForm.reset();
            },
        });
    };

    const submitFeeComponent = (e: React.FormEvent): void => {
        e.preventDefault();
        feeForm.post('/admin/keuangan/komponen-biaya', {
            preserveScroll: true,
            onSuccess: () => {
                setFeeDialogOpen(false);
                feeForm.reset();
            },
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Tagihan & Pembayaran Warga Belajar — Workspace Keuangan" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Tagihan Pendidikan &amp; Pembayaran Warga Belajar
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Kelola komponen biaya, terbitkan tagihan satuan/massal dengan potongan beasiswa otomatis,
                            verifikasi bukti bayar, serta cetak kuitansi resmi ber-QR Code.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <Link href="/admin/keuangan/beasiswa">
                                <HandHeart className="h-4 w-4" aria-hidden="true" />
                                Kelola Beasiswa
                            </Link>
                        </Button>
                        {canManage && (
                            <Button type="button" size="sm" onClick={() => setIssueOpen(true)}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                Terbitkan Tagihan
                            </Button>
                        )}
                    </div>
                </div>

                {/* Summary KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Tagihan Bersih Terbit</p>
                        <p className="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums">
                            {formatRupiah(summary.total_net_billed)}
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Subsidi beasiswa: {formatRupiah(summary.total_discount)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Total Diterima Sah</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#14533D] tabular-nums">
                            {formatRupiah(summary.total_paid)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Piutang Belum Terbayar</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#B85D19] tabular-nums">
                            {formatRupiah(summary.total_outstanding)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Bukti Bayar Menunggu Verifikasi</p>
                        <p className="mt-1 font-mono text-xl font-bold text-amber-700 tabular-nums">
                            {summary.pending_verification_count} transaksi
                        </p>
                    </Card>
                </div>

                {/* Accessible Tabs */}
                <div
                    role="tablist"
                    aria-label="Navigasi modul tagihan dan pembayaran"
                    className="flex flex-nowrap gap-2 overflow-x-auto border-b border-slate-200"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-tagihan"
                        aria-selected={activeTab === 'tagihan'}
                        onClick={() => navigate({ tab: 'tagihan' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'tagihan' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Daftar Tagihan WB ({invoices.total})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-pembayaran"
                        aria-selected={activeTab === 'pembayaran'}
                        onClick={() => navigate({ tab: 'pembayaran' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'pembayaran' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Riwayat Pembayaran &amp; Kuitansi ({payments.total})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-komponen"
                        aria-selected={activeTab === 'komponen'}
                        onClick={() => navigate({ tab: 'komponen' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'komponen' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Master Komponen Biaya ({feeComponents.length})
                    </button>
                </div>

                {/* TAB 1: INVOICES */}
                {activeTab === 'tagihan' && (
                    <div role="tabpanel" aria-labelledby="tab-tagihan" className="space-y-4">
                        <Card className="p-4">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    navigate({ cari: searchText });
                                }}
                                className="grid gap-3 sm:grid-cols-4 items-end"
                            >
                                <div>
                                    <FieldLabel htmlFor="f-ay">Tahun Ajaran</FieldLabel>
                                    <SelectNative
                                        id="f-ay"
                                        value={String(filters.academic_year_id)}
                                        onChange={(e) => navigate({ academic_year_id: e.target.value })}
                                    >
                                        {academicYears.map((y) => (
                                            <option key={y.id} value={y.id}>
                                                {y.name} {y.is_active ? '(Aktif)' : ''}
                                            </option>
                                        ))}
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="f-status">Status Tagihan</FieldLabel>
                                    <SelectNative
                                        id="f-status"
                                        value={filters.status}
                                        onChange={(e) => navigate({ status: e.target.value })}
                                    >
                                        <option value="">Semua Status</option>
                                        <option value="belum_bayar">Belum Dibayar</option>
                                        <option value="sebagian">Dibayar Sebagian</option>
                                        <option value="lunas">Lunas</option>
                                        <option value="bebas_biaya">Bebas Biaya (Beasiswa)</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="f-cari">Cari Nomor / Nama WB</FieldLabel>
                                    <Input
                                        id="f-cari"
                                        placeholder="NIS, nama WB, nomor tagihan..."
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                    />
                                </div>
                                <Button type="submit" variant="outline">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                    Terapkan Filter
                                </Button>
                            </form>
                        </Card>

                        <Card className="overflow-hidden">
                            {invoices.data.length === 0 ? (
                                <div className="p-6">
                                    <EmptyState
                                        title="Belum Ada Tagihan Pendidikan"
                                        description="Klik Terbitkan Tagihan untuk membuat tagihan satuan atau massal per rombel."
                                    />
                                </div>
                            ) : (
                                <>
                                    <div
                                        tabIndex={0}
                                        role="region"
                                        aria-label="Daftar tagihan pendidikan Warga Belajar"
                                        className="table-scroll-region"
                                    >
                                        <table className="w-full min-w-[920px] text-left text-sm">
                                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                                <tr>
                                                    <th className="px-4 py-3">Tagihan &amp; Jatuh Tempo</th>
                                                    <th className="px-4 py-3">Warga Belajar</th>
                                                    <th className="px-3 py-3 text-right">Bruto / Subsidi</th>
                                                    <th className="px-3 py-3 text-right">Tagihan Bersih</th>
                                                    <th className="px-3 py-3 text-right">Sisa Piutang</th>
                                                    <th className="px-3 py-3">Status</th>
                                                    <th className="px-4 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {invoices.data.map((inv) => (
                                                    <tr key={inv.id} className="hover:bg-slate-50/70">
                                                        <td className="px-4 py-3">
                                                            <p className="font-mono text-xs font-bold text-[#14533D]">
                                                                {inv.invoice_number}
                                                            </p>
                                                            <p className="font-semibold text-slate-900">{inv.title}</p>
                                                            <p className="text-[11px] text-slate-500">
                                                                Jatuh tempo: {formatTanggal(inv.due_date)}
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <p className="font-semibold text-slate-900">
                                                                {inv.student_name}
                                                            </p>
                                                            <p className="text-xs text-slate-500">
                                                                NIS {inv.nis_local} &bull; {inv.program_name}
                                                            </p>
                                                        </td>
                                                        <td className="px-3 py-3 text-right font-mono text-xs tabular-nums">
                                                            <p className="text-slate-700">
                                                                {formatRupiah(inv.gross_amount)}
                                                            </p>
                                                            {inv.discount_amount > 0 && (
                                                                <p className="text-[#14533D]">
                                                                    -{formatRupiah(inv.discount_amount)}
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
                                                            {canManage && inv.remaining_amount > 0 && (
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    onClick={() => openRecordPayment(inv)}
                                                                >
                                                                    <Receipt className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Catat Bayar
                                                                </Button>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="px-5 pb-4">
                                        <PaginationNav data={invoices} />
                                    </div>
                                </>
                            )}
                        </Card>
                    </div>
                )}

                {/* TAB 2: PAYMENTS & RECEIPTS */}
                {activeTab === 'pembayaran' && (
                    <div role="tabpanel" aria-labelledby="tab-pembayaran">
                        <Card className="overflow-hidden">
                            {payments.data.length === 0 ? (
                                <div className="p-6">
                                    <EmptyState
                                        title="Belum Ada Transaksi Pembayaran"
                                        description="Transaksi pembayaran tunai/transfer dari Bendahara maupun kiriman bukti bayar dari portal Warga Belajar akan muncul di sini."
                                    />
                                </div>
                            ) : (
                                <>
                                    <div
                                        tabIndex={0}
                                        role="region"
                                        aria-label="Riwayat pembayaran dan kuitansi"
                                        className="table-scroll-region"
                                    >
                                        <table className="w-full min-w-[960px] text-left text-sm">
                                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                                <tr>
                                                    <th className="px-4 py-3">Kuitansi &amp; Tanggal</th>
                                                    <th className="px-4 py-3">Warga Belajar &amp; Tagihan</th>
                                                    <th className="px-3 py-3 text-right">Nominal</th>
                                                    <th className="px-3 py-3">Metode &amp; Bukti</th>
                                                    <th className="px-3 py-3">Status &amp; QR</th>
                                                    <th className="px-4 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {payments.data.map((pay) => (
                                                    <tr key={pay.id} className="hover:bg-slate-50/70">
                                                        <td className="px-4 py-3">
                                                            <p className="font-mono text-xs font-bold text-[#14533D]">
                                                                {pay.receipt_number || `MENUNGGU #${pay.id}`}
                                                            </p>
                                                            <p className="text-[11px] text-slate-500">
                                                                {formatTanggal(pay.payment_date)}
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <p className="font-semibold text-slate-900">
                                                                {pay.student_name}
                                                            </p>
                                                            <p className="text-xs text-slate-500">
                                                                {pay.invoice_number} &bull; {pay.invoice_title}
                                                            </p>
                                                        </td>
                                                        <td className="px-3 py-3 text-right font-mono font-bold text-slate-900 tabular-nums">
                                                            {formatRupiah(pay.amount)}
                                                        </td>
                                                        <td className="px-3 py-3 text-xs space-y-1">
                                                            <p className="font-medium text-slate-700">
                                                                {labelMetodeBayar(pay.payment_method)}
                                                            </p>
                                                            {pay.proof_document && (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => setPreviewDoc(pay.proof_document)}
                                                                >
                                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Bukti Privat
                                                                </Button>
                                                            )}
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
                                                                <p className="text-[11px] text-red-700">
                                                                    Alasan: {pay.reversal_reason}
                                                                </p>
                                                            )}
                                                        </td>
                                                        <td className="px-4 py-3 text-right">
                                                            <div className="flex flex-wrap justify-end gap-1.5">
                                                                {canManage && pay.status === 'menunggu_verifikasi' && (
                                                                    <>
                                                                        <Button
                                                                            type="button"
                                                                            size="sm"
                                                                            onClick={() => setConfirmTarget(pay)}
                                                                        >
                                                                            <CheckCircle2
                                                                                className="h-3.5 w-3.5"
                                                                                aria-hidden="true"
                                                                            />
                                                                            Sahkan
                                                                        </Button>
                                                                        <Button
                                                                            type="button"
                                                                            variant="danger"
                                                                            size="sm"
                                                                            onClick={() => setRejectTarget(pay)}
                                                                        >
                                                                            <XCircle
                                                                                className="h-3.5 w-3.5"
                                                                                aria-hidden="true"
                                                                            />
                                                                            Tolak
                                                                        </Button>
                                                                    </>
                                                                )}
                                                                {pay.receipt_pdf_url && (
                                                                    <Button asChild variant="outline" size="sm">
                                                                        <a
                                                                            href={pay.receipt_pdf_url}
                                                                            target="_blank"
                                                                            rel="noreferrer"
                                                                        >
                                                                            <FileDown
                                                                                className="h-3.5 w-3.5"
                                                                                aria-hidden="true"
                                                                            />
                                                                            PDF
                                                                        </a>
                                                                    </Button>
                                                                )}
                                                                {canManage && pay.status === 'sah' && (
                                                                    <Button
                                                                        type="button"
                                                                        variant="danger"
                                                                        size="sm"
                                                                        onClick={() => setReverseTarget(pay)}
                                                                    >
                                                                        <RotateCcw
                                                                            className="h-3.5 w-3.5"
                                                                            aria-hidden="true"
                                                                        />
                                                                        Reversal
                                                                    </Button>
                                                                )}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="px-5 pb-4">
                                        <PaginationNav data={payments} />
                                    </div>
                                </>
                            )}
                        </Card>
                    </div>
                )}

                {/* TAB 3: FEE COMPONENTS */}
                {activeTab === 'komponen' && (
                    <div role="tabpanel" aria-labelledby="tab-komponen" className="space-y-4">
                        <div className="flex justify-end">
                            {canManage && (
                                <Button type="button" size="sm" onClick={() => setFeeDialogOpen(true)}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Tambah Komponen Biaya
                                </Button>
                            )}
                        </div>
                        <Card className="overflow-hidden">
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Master komponen biaya pendidikan"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Nama Komponen</th>
                                            <th className="px-4 py-3">Program</th>
                                            <th className="px-4 py-3">Frekuensi</th>
                                            <th className="px-4 py-3 text-right">Tarif Dasar</th>
                                            <th className="px-4 py-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {feeComponents.map((fc) => (
                                            <tr key={fc.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-bold text-[#14533D]">
                                                        {fc.code}
                                                    </p>
                                                    <p className="font-semibold text-slate-900">{fc.name}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">{fc.program_name}</td>
                                                <td className="px-4 py-3 text-xs capitalize text-slate-600">
                                                    {fc.billing_frequency}
                                                </td>
                                                <td className="px-4 py-3 text-right font-mono font-bold text-slate-900 tabular-nums">
                                                    {formatRupiah(fc.default_amount)}
                                                </td>
                                                <td className="px-4 py-3 text-center">
                                                    <Badge tone={fc.is_active ? 'success' : 'neutral'}>
                                                        {fc.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </div>
                )}
            </div>

            {/* Private Document Preview */}
            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />

            {/* Issue Invoice Dialog */}
            <Dialog open={issueOpen} onOpenChange={setIssueOpen}>
                <DialogContent
                    title="Terbitkan Tagihan Pendidikan Warga Belajar"
                    description="Potongan beasiswa yang telah disetujui Ketua PKBM akan otomatis diterapkan beserta ayat jurnal ISAK 335."
                    maxWidth="max-w-xl"
                >
                    <form onSubmit={submitIssue} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="iss-mode" required>
                                    Sasaran Penerbitan
                                </FieldLabel>
                                <SelectNative
                                    id="iss-mode"
                                    value={issueForm.data.target_mode}
                                    onChange={(e) => issueForm.setData('target_mode', e.target.value)}
                                >
                                    <option value="rombel">Massal per Rombel</option>
                                    <option value="satuan">Satuan (1 Warga Belajar)</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="iss-comp">Komponen Biaya</FieldLabel>
                                <SelectNative
                                    id="iss-comp"
                                    value={issueForm.data.fee_component_id}
                                    onChange={(e) => handleFeeComponentSelect(e.target.value)}
                                >
                                    <option value="">-- Kustom --</option>
                                    {feeComponents.map((fc) => (
                                        <option key={fc.id} value={fc.id}>
                                            {fc.code} — {fc.name} ({formatRupiah(fc.default_amount)})
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                        </div>

                        {issueForm.data.target_mode === 'rombel' ? (
                            <div>
                                <FieldLabel htmlFor="iss-group" required>
                                    Rombongan Belajar
                                </FieldLabel>
                                <SelectNative
                                    id="iss-group"
                                    value={issueForm.data.study_group_id}
                                    onChange={(e) => issueForm.setData('study_group_id', e.target.value)}
                                >
                                    {studyGroups.map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.code} — {g.name}
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={issueForm.errors.study_group_id} />
                            </div>
                        ) : (
                            <div>
                                <FieldLabel htmlFor="iss-wb" required>
                                    Warga Belajar
                                </FieldLabel>
                                <SelectNative
                                    id="iss-wb"
                                    value={issueForm.data.student_id}
                                    onChange={(e) => issueForm.setData('student_id', e.target.value)}
                                >
                                    {activeStudents.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.label}
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={issueForm.errors.student_id} />
                            </div>
                        )}

                        <div>
                            <FieldLabel htmlFor="iss-title" required>
                                Judul Tagihan
                            </FieldLabel>
                            <Input
                                id="iss-title"
                                required
                                value={issueForm.data.title}
                                onChange={(e) => issueForm.setData('title', e.target.value)}
                            />
                            <FieldError message={issueForm.errors.title} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="iss-period">Periode</FieldLabel>
                                <Input
                                    id="iss-period"
                                    value={issueForm.data.period_label}
                                    onChange={(e) => issueForm.setData('period_label', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="iss-due" required>
                                    Jatuh Tempo
                                </FieldLabel>
                                <Input
                                    id="iss-due"
                                    type="date"
                                    required
                                    value={issueForm.data.due_date}
                                    onChange={(e) => issueForm.setData('due_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="iss-gross" required>
                                    Nominal Bruto (Rp)
                                </FieldLabel>
                                <Input
                                    id="iss-gross"
                                    type="number"
                                    min={0}
                                    required
                                    value={issueForm.data.gross_amount}
                                    onChange={(e) => issueForm.setData('gross_amount', e.target.value)}
                                />
                                <FieldError message={issueForm.errors.gross_amount} />
                            </div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setIssueOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={issueForm.processing}>
                                {issueForm.processing ? 'Menerbitkan...' : 'Terbitkan Tagihan'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Direct Payment Dialog */}
            <Dialog open={payInvoiceTarget !== null} onOpenChange={(o) => !o && setPayInvoiceTarget(null)}>
                <DialogContent
                    title={`Catat Pembayaran — ${payInvoiceTarget?.invoice_number ?? ''}`}
                    description={`${payInvoiceTarget?.student_name ?? ''} • Sisa tagihan: ${formatRupiah(payInvoiceTarget?.remaining_amount ?? 0)}`}
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={submitPayment} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="pay-acc" required>
                                    Akun Kas / Bank Tujuan
                                </FieldLabel>
                                <SelectNative
                                    id="pay-acc"
                                    value={payForm.data.cash_account_id}
                                    onChange={(e) => payForm.setData('cash_account_id', e.target.value)}
                                >
                                    {cashAccounts.map((acc) => (
                                        <option key={acc.id} value={acc.id}>
                                            {acc.code} — {acc.name}
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={payForm.errors.cash_account_id} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="pay-method" required>
                                    Metode Bayar
                                </FieldLabel>
                                <SelectNative
                                    id="pay-method"
                                    value={payForm.data.payment_method}
                                    onChange={(e) => payForm.setData('payment_method', e.target.value)}
                                >
                                    <option value="tunai">Tunai</option>
                                    <option value="transfer_bank">Transfer Bank</option>
                                    <option value="qris">QRIS</option>
                                </SelectNative>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="pay-date" required>
                                    Tanggal Bayar
                                </FieldLabel>
                                <Input
                                    id="pay-date"
                                    type="date"
                                    required
                                    value={payForm.data.payment_date}
                                    onChange={(e) => payForm.setData('payment_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="pay-amt" required>
                                    Nominal Dibayar (Rp)
                                </FieldLabel>
                                <Input
                                    id="pay-amt"
                                    type="number"
                                    min={1}
                                    required
                                    value={payForm.data.amount}
                                    onChange={(e) => payForm.setData('amount', e.target.value)}
                                />
                                <FieldError message={payForm.errors.amount} />
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="pay-ref">Nomor Referensi Transfer (Opsional)</FieldLabel>
                            <Input
                                id="pay-ref"
                                value={payForm.data.reference_number}
                                onChange={(e) => payForm.setData('reference_number', e.target.value)}
                            />
                        </div>

                        <div>
                            <FieldLabel htmlFor="pay-proof">Unggah Bukti Bayar (Privat, Opsional)</FieldLabel>
                            <Input
                                id="pay-proof"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                onChange={(e) => payForm.setData('proof_file', e.target.files?.[0] ?? null)}
                            />
                            <FieldError message={payForm.errors.proof_file} />
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setPayInvoiceTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={payForm.processing}>
                                {payForm.processing ? 'Menyimpan...' : 'Sahkan & Terbitkan Kuitansi'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Confirm Pending Payment Dialog */}
            <Dialog open={confirmTarget !== null} onOpenChange={(o) => !o && setConfirmTarget(null)}>
                <DialogContent
                    title={`Verifikasi Bukti Pembayaran — ${confirmTarget?.student_name ?? ''}`}
                    description={`Nominal ${formatRupiah(confirmTarget?.amount ?? 0)} untuk ${confirmTarget?.invoice_number ?? ''}.`}
                    maxWidth="max-w-md"
                >
                    <form onSubmit={submitConfirm} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="conf-acc" required>
                                Masuk ke Akun Kas / Bank
                            </FieldLabel>
                            <SelectNative
                                id="conf-acc"
                                value={confirmForm.data.cash_account_id}
                                onChange={(e) => confirmForm.setData('cash_account_id', e.target.value)}
                            >
                                {cashAccounts.map((acc) => (
                                    <option key={acc.id} value={acc.id}>
                                        {acc.code} — {acc.name}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="conf-note">Catatan Verifikasi</FieldLabel>
                            <Input
                                id="conf-note"
                                value={confirmForm.data.notes}
                                onChange={(e) => confirmForm.setData('notes', e.target.value)}
                                placeholder="Dana terkonfirmasi masuk mutasi rekening"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setConfirmTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={confirmForm.processing}>
                                {confirmForm.processing ? 'Memverifikasi...' : 'Sahkan & Buat Kuitansi'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Reject Pending Payment Dialog */}
            <Dialog open={rejectTarget !== null} onOpenChange={(o) => !o && setRejectTarget(null)}>
                <DialogContent
                    title="Tolak Bukti Pembayaran Warga Belajar"
                    description="Warga Belajar akan melihat alasan penolakan pada portal untuk mengunggah bukti yang sesuai."
                    maxWidth="max-w-md"
                >
                    <form onSubmit={submitReject} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="rej-reason" required>
                                Alasan Penolakan
                            </FieldLabel>
                            <Textarea
                                id="rej-reason"
                                required
                                rows={3}
                                value={rejectForm.data.reason}
                                onChange={(e) => rejectForm.setData('reason', e.target.value)}
                            />
                            <FieldError message={rejectForm.errors.reason} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setRejectTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="danger" disabled={rejectForm.processing}>
                                Tolak Pengajuan
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Reversal Dialog */}
            <Dialog open={reverseTarget !== null} onOpenChange={(o) => !o && setReverseTarget(null)}>
                <DialogContent
                    title={`Batalkan (Reversal) Kuitansi ${reverseTarget?.receipt_number ?? ''}`}
                    description="Sistem akan membuat jurnal pembalik atomik, memulihkan sisa piutang tagihan, dan mencabut status QR kuitansi."
                    maxWidth="max-w-md"
                >
                    <form onSubmit={submitReverse} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="rev-reason" required>
                                Alasan Pembatalan / Koreksi
                            </FieldLabel>
                            <Textarea
                                id="rev-reason"
                                required
                                rows={3}
                                value={reverseForm.data.reversal_reason}
                                onChange={(e) => reverseForm.setData('reversal_reason', e.target.value)}
                                placeholder="Contoh: Koreksi nominal salah input pada transaksi tunai."
                            />
                            <FieldError message={reverseForm.errors.reversal_reason} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setReverseTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="danger" disabled={reverseForm.processing}>
                                <Ban className="h-4 w-4" aria-hidden="true" />
                                Ya, Buat Jurnal Pembalik
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Add Fee Component Dialog */}
            <Dialog open={feeDialogOpen} onOpenChange={setFeeDialogOpen}>
                <DialogContent title="Tambah Komponen Biaya Pendidikan" maxWidth="max-w-lg">
                    <form onSubmit={submitFeeComponent} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="fc-code" required>
                                    Kode Komponen
                                </FieldLabel>
                                <Input
                                    id="fc-code"
                                    required
                                    placeholder="IUR-PC-BLN"
                                    value={feeForm.data.code}
                                    onChange={(e) => feeForm.setData('code', e.target.value)}
                                />
                                <FieldError message={feeForm.errors.code} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="fc-prog">Program Pendidikan</FieldLabel>
                                <SelectNative
                                    id="fc-prog"
                                    value={feeForm.data.education_program_id}
                                    onChange={(e) => feeForm.setData('education_program_id', e.target.value)}
                                >
                                    <option value="">Lintas Semua Program</option>
                                    {programs.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="fc-name" required>
                                Nama Komponen Biaya
                            </FieldLabel>
                            <Input
                                id="fc-name"
                                required
                                value={feeForm.data.name}
                                onChange={(e) => feeForm.setData('name', e.target.value)}
                            />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="fc-cat">Kategori</FieldLabel>
                                <SelectNative
                                    id="fc-cat"
                                    value={feeForm.data.category}
                                    onChange={(e) => feeForm.setData('category', e.target.value)}
                                >
                                    <option value="pendaftaran">Pendaftaran</option>
                                    <option value="iuran_bulanan">Iuran Bulanan</option>
                                    <option value="ujian_praktik">Ujian / Praktik</option>
                                    <option value="modul_keterampilan">Modul &amp; Keterampilan</option>
                                    <option value="lainnya">Lainnya</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="fc-freq">Frekuensi</FieldLabel>
                                <SelectNative
                                    id="fc-freq"
                                    value={feeForm.data.billing_frequency}
                                    onChange={(e) => feeForm.setData('billing_frequency', e.target.value)}
                                >
                                    <option value="sekali">Sekali</option>
                                    <option value="bulanan">Bulanan</option>
                                    <option value="semester">Per Semester</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="fc-amt" required>
                                    Tarif Dasar (Rp)
                                </FieldLabel>
                                <Input
                                    id="fc-amt"
                                    type="number"
                                    min={0}
                                    required
                                    value={feeForm.data.default_amount}
                                    onChange={(e) => feeForm.setData('default_amount', e.target.value)}
                                />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setFeeDialogOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={feeForm.processing}>
                                Simpan Komponen
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
