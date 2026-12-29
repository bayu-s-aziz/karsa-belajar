import { router, useForm } from '@inertiajs/react';
import {
    Ban,
    Eye,
    FileDown,
    FileSpreadsheet,
    Landmark,
    Plus,
    RotateCcw,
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
import { formatRupiah, formatTanggal, labelMetodeBayar, labelPosJuknisBop } from '@/lib/utils';
import type { Paginated } from '@/types';

interface BudgetItemRow {
    id: number;
    academic_year_id: number;
    fiscal_year: number;
    component_code: string;
    juknis_category: string;
    component_name: string;
    expense_account_id: number;
    expense_account_label: string;
    unit_label: string;
    allocated_amount: number;
    realized_amount: number;
    remaining_budget: number;
    absorption_percent: number;
    notes: string | null;
}

interface ExpenditureRow {
    id: number;
    voucher_number: string;
    expenditure_date: string;
    component_code: string;
    component_name: string;
    juknis_category: string;
    recipient_name: string;
    description: string;
    amount: number;
    payment_method: string;
    status: string;
    reversal_reason: string | null;
    recorder_name: string;
    proof_document: PreviewablePrivateDoc | null;
}

interface GrantRow {
    id: number;
    receipt_code: string;
    stage_label: string;
    received_date: string;
    amount: number;
    sp2d_or_reference_number: string | null;
    cash_account_label: string;
    recorder_name: string;
    notes: string | null;
}

interface Props {
    activeTab: 'rkas' | 'belanja' | 'pencairan';
    fiscalYear: number;
    canManage: boolean;
    summary: {
        bop_cash_balance: number;
        bop_cash_account_id: number | null;
        total_grants: number;
        total_allocated: number;
        total_realized: number;
        total_remaining: number;
        absorption_percent: number;
    };
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    bopExpenseAccounts: Array<{ id: number; code: string; name: string }>;
    budgetItems: BudgetItemRow[];
    expenditures: Paginated<ExpenditureRow>;
    grantReceipts: GrantRow[];
    exports: {
        spj_pdf_url: string;
        spj_xlsx_url: string;
    };
}

export default function BopManagement({
    activeTab,
    fiscalYear,
    canManage,
    summary,
    academicYears,
    bopExpenseAccounts,
    budgetItems,
    expenditures,
    grantReceipts,
    exports: exportUrls,
}: Props) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [rkasOpen, setRkasOpen] = useState(false);
    const [expOpen, setExpOpen] = useState(false);
    const [grantOpen, setGrantOpen] = useState(false);
    const [reverseTarget, setReverseTarget] = useState<ExpenditureRow | null>(null);

    const activeYearId = String(academicYears.find((y) => y.is_active)?.id ?? academicYears[0]?.id ?? '');

    const rkasForm = useForm({
        academic_year_id: activeYearId,
        fiscal_year: String(fiscalYear),
        component_code: '',
        juknis_category: 'penyelenggaraan_pembelajaran',
        component_name: '',
        expense_account_id: String(bopExpenseAccounts[0]?.id ?? ''),
        unit_label: 'Paket Kegiatan',
        allocated_amount: '',
        notes: '',
    });

    const expForm = useForm<{
        bop_budget_item_id: string;
        cash_account_id: string;
        expenditure_date: string;
        recipient_name: string;
        description: string;
        amount: string;
        payment_method: string;
        proof_file: File | null;
    }>({
        bop_budget_item_id: String(budgetItems[0]?.id ?? ''),
        cash_account_id: String(summary.bop_cash_account_id ?? ''),
        expenditure_date: new Date().toISOString().slice(0, 10),
        recipient_name: '',
        description: '',
        amount: '',
        payment_method: 'transfer_bank',
        proof_file: null,
    });

    const grantForm = useForm({
        academic_year_id: activeYearId,
        fiscal_year: String(fiscalYear),
        stage_label: 'Tahap II',
        received_date: new Date().toISOString().slice(0, 10),
        amount: '',
        sp2d_or_reference_number: '',
        notes: '',
    });

    const reverseForm = useForm({ reversal_reason: '' });

    const navigate = (tab: string): void => {
        router.get('/admin/keuangan/bop', { tab, tahun: fiscalYear }, { preserveScroll: true });
    };

    const selectedBudgetForExp = budgetItems.find(
        (b) => String(b.id) === String(expForm.data.bop_budget_item_id),
    );

    const submitRkas = (e: React.FormEvent): void => {
        e.preventDefault();
        rkasForm.post('/admin/keuangan/bop/rkas', {
            preserveScroll: true,
            onSuccess: () => {
                setRkasOpen(false);
                rkasForm.reset('component_code', 'component_name', 'allocated_amount', 'notes');
            },
        });
    };

    const submitExp = (e: React.FormEvent): void => {
        e.preventDefault();
        expForm.post('/admin/keuangan/bop/belanja', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setExpOpen(false);
                expForm.reset('recipient_name', 'description', 'amount', 'proof_file');
            },
        });
    };

    const submitGrant = (e: React.FormEvent): void => {
        e.preventDefault();
        grantForm.post('/admin/keuangan/bop/pencairan', {
            preserveScroll: true,
            onSuccess: () => {
                setGrantOpen(false);
                grantForm.reset('amount', 'sp2d_or_reference_number', 'notes');
            },
        });
    };

    const submitReverse = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!reverseTarget) {
            return;
        }
        reverseForm.post(`/admin/keuangan/bop/belanja/${reverseTarget.id}/batal`, {
            preserveScroll: true,
            onSuccess: () => {
                setReverseTarget(null);
                reverseForm.reset();
            },
        });
    };

    return (
        <AdminLayout>
            <SeoHead title={`Dana BOP Kesetaraan & RKAS TA ${fiscalYear} — Workspace Keuangan`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Dana BOP Kesetaraan, RKAS &amp; SPJ/LPJ (TA {fiscalYear})
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pengelolaan anggaran terikat Dana BOP Kemendikdasmen dengan validasi ketat anti-overbudget
                            per pos RKAS, anti-saldo kas negatif, dan arsip nota belanja di Private Storage.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href={exportUrls.spj_pdf_url} target="_blank" rel="noreferrer">
                                <FileDown className="h-4 w-4" aria-hidden="true" />
                                Rekap SPJ PDF
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a href={exportUrls.spj_xlsx_url}>
                                <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                Ekspor SPJ &amp; BKU (.xlsx)
                            </a>
                        </Button>
                        {canManage && (
                            <Button
                                type="button"
                                size="sm"
                                disabled={budgetItems.length === 0}
                                onClick={() => setExpOpen(true)}
                            >
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                Catat Belanja BOP
                            </Button>
                        )}
                    </div>
                </div>

                {/* KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Saldo Rekening Bank BOP (1103)</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#14533D] tabular-nums">
                            {formatRupiah(summary.bop_cash_balance)}
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Total pencairan: {formatRupiah(summary.total_grants)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Total Pagu RKAS BOP</p>
                        <p className="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums">
                            {formatRupiah(summary.total_allocated)}
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Realisasi SPJ Sah</p>
                        <p className="mt-1 font-mono text-xl font-bold text-[#B85D19] tabular-nums">
                            {formatRupiah(summary.total_realized)}
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Serapan: {summary.absorption_percent}% dari RKAS
                        </p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500">Sisa Pagu RKAS Tersedia</p>
                        <p className="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums">
                            {formatRupiah(summary.total_remaining)}
                        </p>
                    </Card>
                </div>

                {/* Accessible Tabs */}
                <div
                    role="tablist"
                    aria-label="Bagian pengelolaan dana BOP"
                    className="flex flex-nowrap gap-2 overflow-x-auto border-b border-slate-200"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-rkas"
                        aria-selected={activeTab === 'rkas'}
                        onClick={() => navigate('rkas')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'rkas' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        1. Pagu RKAS per Pos Juknis ({budgetItems.length})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-belanja"
                        aria-selected={activeTab === 'belanja'}
                        onClick={() => navigate('belanja')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'belanja' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        2. Realisasi Belanja &amp; Nota SPJ ({expenditures.total})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-pencairan"
                        aria-selected={activeTab === 'pencairan'}
                        onClick={() => navigate('pencairan')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'pencairan' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        3. Pencairan Masuk Dana BOP ({grantReceipts.length})
                    </button>
                </div>

                {/* TAB 1: RKAS BUDGET ITEMS */}
                {activeTab === 'rkas' && (
                    <div role="tabpanel" aria-labelledby="tab-rkas" className="space-y-4">
                        <div className="flex justify-end">
                            {canManage && (
                                <Button type="button" variant="outline" size="sm" onClick={() => setRkasOpen(true)}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Tambah Pos RKAS BOP
                                </Button>
                            )}
                        </div>
                        <Card className="overflow-hidden">
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Tabel pagu dan realisasi RKAS BOP"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[880px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Komponen RKAS</th>
                                            <th className="px-4 py-3">Akun Beban ISAK 335</th>
                                            <th className="px-3 py-3 text-right">Pagu RKAS</th>
                                            <th className="px-3 py-3 text-right">Realisasi</th>
                                            <th className="px-3 py-3 text-right">Sisa Pagu</th>
                                            <th className="px-4 py-3 w-40">Serapan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {budgetItems.map((item) => (
                                            <tr key={item.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-bold text-[#14533D]">
                                                        {item.component_code}
                                                    </p>
                                                    <p className="font-semibold text-slate-900">
                                                        {item.component_name}
                                                    </p>
                                                    <p className="text-[11px] text-slate-500">
                                                        {labelPosJuknisBop(item.juknis_category)}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">
                                                    {item.expense_account_label}
                                                </td>
                                                <td className="px-3 py-3 text-right font-mono font-semibold text-slate-900 tabular-nums">
                                                    {formatRupiah(item.allocated_amount)}
                                                </td>
                                                <td className="px-3 py-3 text-right font-mono font-semibold text-[#B85D19] tabular-nums">
                                                    {formatRupiah(item.realized_amount)}
                                                </td>
                                                <td className="px-3 py-3 text-right font-mono font-bold text-[#14533D] tabular-nums">
                                                    {formatRupiah(item.remaining_budget)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex justify-between text-[11px] font-mono tabular-nums">
                                                        <span>{item.absorption_percent}%</span>
                                                    </div>
                                                    <div className="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                                        <div
                                                            className="h-full rounded-full bg-[#14533D]"
                                                            style={{ width: `${item.absorption_percent}%` }}
                                                        />
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </div>
                )}

                {/* TAB 2: EXPENDITURES */}
                {activeTab === 'belanja' && (
                    <div role="tabpanel" aria-labelledby="tab-belanja">
                        <Card className="overflow-hidden">
                            {expenditures.data.length === 0 ? (
                                <div className="p-6">
                                    <EmptyState
                                        title="Belum Ada Realisasi Belanja BOP"
                                        description="Catat belanja sesuai pos RKAS lengkap dengan unggahan nota ke penyimpanan privat."
                                    />
                                </div>
                            ) : (
                                <>
                                    <div
                                        tabIndex={0}
                                        role="region"
                                        aria-label="Daftar realisasi belanja BOP"
                                        className="table-scroll-region"
                                    >
                                        <table className="w-full min-w-[940px] text-left text-sm">
                                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                                <tr>
                                                    <th className="px-4 py-3">No. SPJ &amp; Tanggal</th>
                                                    <th className="px-4 py-3">Pos RKAS &amp; Uraian</th>
                                                    <th className="px-3 py-3">Penerima</th>
                                                    <th className="px-3 py-3 text-right">Nominal</th>
                                                    <th className="px-3 py-3">Bukti Nota</th>
                                                    <th className="px-4 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {expenditures.data.map((exp) => (
                                                    <tr key={exp.id}>
                                                        <td className="px-4 py-3">
                                                            <p className="font-mono text-xs font-bold text-[#14533D]">
                                                                {exp.voucher_number}
                                                            </p>
                                                            <p className="text-[11px] text-slate-500">
                                                                {formatTanggal(exp.expenditure_date)}
                                                            </p>
                                                            <div className="mt-1">
                                                                <Badge
                                                                    tone={exp.status === 'sah' ? 'success' : 'danger'}
                                                                >
                                                                    {exp.status === 'sah' ? 'SPJ Sah' : 'Dibatalkan'}
                                                                </Badge>
                                                            </div>
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <p className="font-mono text-xs font-semibold text-slate-700">
                                                                {exp.component_code} — {exp.component_name}
                                                            </p>
                                                            <p className="text-xs text-slate-800 mt-0.5">
                                                                {exp.description}
                                                            </p>
                                                            {exp.reversal_reason && (
                                                                <p className="text-[11px] text-red-700 mt-0.5">
                                                                    Koreksi: {exp.reversal_reason}
                                                                </p>
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3 text-xs">
                                                            <p className="font-semibold text-slate-900">
                                                                {exp.recipient_name}
                                                            </p>
                                                            <p className="text-slate-500">
                                                                {labelMetodeBayar(exp.payment_method)}
                                                            </p>
                                                        </td>
                                                        <td className="px-3 py-3 text-right font-mono font-bold text-slate-900 tabular-nums">
                                                            {formatRupiah(exp.amount)}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {exp.proof_document ? (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => setPreviewDoc(exp.proof_document)}
                                                                >
                                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Nota Privat
                                                                </Button>
                                                            ) : (
                                                                <span className="text-xs text-slate-400">-</span>
                                                            )}
                                                        </td>
                                                        <td className="px-4 py-3 text-right">
                                                            {canManage && exp.status === 'sah' && (
                                                                <Button
                                                                    type="button"
                                                                    variant="danger"
                                                                    size="sm"
                                                                    onClick={() => setReverseTarget(exp)}
                                                                >
                                                                    <RotateCcw
                                                                        className="h-3.5 w-3.5"
                                                                        aria-hidden="true"
                                                                    />
                                                                    Reversal
                                                                </Button>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="px-5 pb-4">
                                        <PaginationNav data={expenditures} />
                                    </div>
                                </>
                            )}
                        </Card>
                    </div>
                )}

                {/* TAB 3: GRANT RECEIPTS */}
                {activeTab === 'pencairan' && (
                    <div role="tabpanel" aria-labelledby="tab-pencairan" className="space-y-4">
                        <div className="flex justify-end">
                            {canManage && (
                                <Button type="button" size="sm" onClick={() => setGrantOpen(true)}>
                                    <Landmark className="h-4 w-4" aria-hidden="true" />
                                    Catat Pencairan Dana BOP
                                </Button>
                            )}
                        </div>
                        <Card className="overflow-hidden">
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Daftar pencairan dana BOP masuk"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Kode &amp; Tahap</th>
                                            <th className="px-4 py-3">Tanggal Cair</th>
                                            <th className="px-4 py-3">No. SP2D / Referensi</th>
                                            <th className="px-4 py-3">Rekening Tujuan</th>
                                            <th className="px-4 py-3 text-right">Nominal Diterima</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {grantReceipts.map((g) => (
                                            <tr key={g.id}>
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-bold text-[#14533D]">
                                                        {g.receipt_code}
                                                    </p>
                                                    <p className="font-semibold text-slate-900">{g.stage_label}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">
                                                    {formatTanggal(g.received_date)}
                                                </td>
                                                <td className="px-4 py-3 font-mono text-xs text-slate-600">
                                                    {g.sp2d_or_reference_number || '-'}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">
                                                    {g.cash_account_label}
                                                </td>
                                                <td className="px-4 py-3 text-right font-mono font-bold text-[#14533D] tabular-nums">
                                                    {formatRupiah(g.amount)}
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

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />

            {/* Add RKAS Dialog */}
            <Dialog open={rkasOpen} onOpenChange={setRkasOpen}>
                <DialogContent title={`Tambah Pos RKAS BOP TA ${fiscalYear}`} maxWidth="max-w-xl">
                    <form onSubmit={submitRkas} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="rk-code" required>
                                    Kode Pos RKAS
                                </FieldLabel>
                                <Input
                                    id="rk-code"
                                    required
                                    placeholder="BOP-06"
                                    value={rkasForm.data.component_code}
                                    onChange={(e) => rkasForm.setData('component_code', e.target.value)}
                                />
                                <FieldError message={rkasForm.errors.component_code} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="rk-cat" required>
                                    Komponen Juknis BOP
                                </FieldLabel>
                                <SelectNative
                                    id="rk-cat"
                                    value={rkasForm.data.juknis_category}
                                    onChange={(e) => rkasForm.setData('juknis_category', e.target.value)}
                                >
                                    <option value="standar_isi_kurikulum">Pengembangan Kurikulum &amp; Perpustakaan</option>
                                    <option value="penyelenggaraan_pembelajaran">Penyelenggaraan Pembelajaran &amp; Tutorial</option>
                                    <option value="evaluasi_upk">Evaluasi Pembelajaran, e-Rapor &amp; UPK</option>
                                    <option value="sarana_tbm_praktik">Sarana Belajar, Praktik &amp; TBM</option>
                                    <option value="daya_jasa_pelaporan">Daya, Jasa &amp; Pelaporan Dapodik</option>
                                </SelectNative>
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="rk-name" required>
                                Nama Uraian Kegiatan RKAS
                            </FieldLabel>
                            <Input
                                id="rk-name"
                                required
                                value={rkasForm.data.component_name}
                                onChange={(e) => rkasForm.setData('component_name', e.target.value)}
                            />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="rk-acc" required>
                                    Akun Beban ISAK 335
                                </FieldLabel>
                                <SelectNative
                                    id="rk-acc"
                                    value={rkasForm.data.expense_account_id}
                                    onChange={(e) => rkasForm.setData('expense_account_id', e.target.value)}
                                >
                                    {bopExpenseAccounts.map((acc) => (
                                        <option key={acc.id} value={acc.id}>
                                            {acc.code} — {acc.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="rk-alloc" required>
                                    Pagu Anggaran (Rp)
                                </FieldLabel>
                                <Input
                                    id="rk-alloc"
                                    type="number"
                                    min={1}
                                    required
                                    value={rkasForm.data.allocated_amount}
                                    onChange={(e) => rkasForm.setData('allocated_amount', e.target.value)}
                                />
                                <FieldError message={rkasForm.errors.allocated_amount} />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setRkasOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={rkasForm.processing}>
                                Simpan Pos RKAS
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Record BOP Expenditure Dialog */}
            <Dialog open={expOpen} onOpenChange={setExpOpen}>
                <DialogContent
                    title="Catat Realisasi Belanja BOP & Unggah Nota SPJ"
                    description="Sistem menegakkan validasi anti-overbudget terhadap sisa pagu pos RKAS dan anti-saldo kas BOP negatif."
                    maxWidth="max-w-xl"
                >
                    <form onSubmit={submitExp} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="ex-pos" required>
                                Pos RKAS BOP
                            </FieldLabel>
                            <SelectNative
                                id="ex-pos"
                                value={expForm.data.bop_budget_item_id}
                                onChange={(e) => expForm.setData('bop_budget_item_id', e.target.value)}
                            >
                                {budgetItems.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.component_code} — {b.component_name} (Sisa: {formatRupiah(b.remaining_budget)})
                                    </option>
                                ))}
                            </SelectNative>
                            {selectedBudgetForExp && (
                                <p className="mt-1 text-xs font-medium text-[#14533D]">
                                    Sisa pagu pos terpilih: {formatRupiah(selectedBudgetForExp.remaining_budget)} &bull;
                                    Saldo Kas BOP: {formatRupiah(summary.bop_cash_balance)}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="ex-date" required>
                                    Tanggal Belanja
                                </FieldLabel>
                                <Input
                                    id="ex-date"
                                    type="date"
                                    required
                                    value={expForm.data.expenditure_date}
                                    onChange={(e) => expForm.setData('expenditure_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="ex-method" required>
                                    Metode Pembayaran
                                </FieldLabel>
                                <SelectNative
                                    id="ex-method"
                                    value={expForm.data.payment_method}
                                    onChange={(e) => expForm.setData('payment_method', e.target.value)}
                                >
                                    <option value="transfer_bank">Transfer Bank (Non-Tunai)</option>
                                    <option value="tunai">Tunai</option>
                                </SelectNative>
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="ex-rec" required>
                                    Nama Toko / Penerima
                                </FieldLabel>
                                <Input
                                    id="ex-rec"
                                    required
                                    value={expForm.data.recipient_name}
                                    onChange={(e) => expForm.setData('recipient_name', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="ex-amt" required>
                                    Nominal Belanja (Rp)
                                </FieldLabel>
                                <Input
                                    id="ex-amt"
                                    type="number"
                                    min={1}
                                    required
                                    value={expForm.data.amount}
                                    onChange={(e) => expForm.setData('amount', e.target.value)}
                                />
                                <FieldError message={expForm.errors.amount} />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="ex-desc" required>
                                Uraian Belanja SPJ
                            </FieldLabel>
                            <Textarea
                                id="ex-desc"
                                rows={2}
                                required
                                value={expForm.data.description}
                                onChange={(e) => expForm.setData('description', e.target.value)}
                            />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ex-proof" required>
                                Unggah Nota / Kuitansi Belanja (Private Storage, PDF/Gambar)
                            </FieldLabel>
                            <Input
                                id="ex-proof"
                                type="file"
                                required
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                onChange={(e) => expForm.setData('proof_file', e.target.files?.[0] ?? null)}
                            />
                            <FieldError message={expForm.errors.proof_file} />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setExpOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={expForm.processing}>
                                {expForm.processing ? 'Menyimpan...' : 'Simpan Realisasi SPJ BOP'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Record Grant Receipt Dialog */}
            <Dialog open={grantOpen} onOpenChange={setGrantOpen}>
                <DialogContent title={`Catat Pencairan Masuk Dana BOP TA ${fiscalYear}`} maxWidth="max-w-lg">
                    <form onSubmit={submitGrant} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="gr-stage" required>
                                    Tahap Pencairan
                                </FieldLabel>
                                <Input
                                    id="gr-stage"
                                    required
                                    value={grantForm.data.stage_label}
                                    onChange={(e) => grantForm.setData('stage_label', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="gr-date" required>
                                    Tanggal Masuk Rekening
                                </FieldLabel>
                                <Input
                                    id="gr-date"
                                    type="date"
                                    required
                                    value={grantForm.data.received_date}
                                    onChange={(e) => grantForm.setData('received_date', e.target.value)}
                                />
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="gr-amt" required>
                                    Nominal Pencairan (Rp)
                                </FieldLabel>
                                <Input
                                    id="gr-amt"
                                    type="number"
                                    min={1}
                                    required
                                    value={grantForm.data.amount}
                                    onChange={(e) => grantForm.setData('amount', e.target.value)}
                                />
                                <FieldError message={grantForm.errors.amount} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="gr-sp2d">Nomor SP2D / Referensi</FieldLabel>
                                <Input
                                    id="gr-sp2d"
                                    value={grantForm.data.sp2d_or_reference_number}
                                    onChange={(e) => grantForm.setData('sp2d_or_reference_number', e.target.value)}
                                />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setGrantOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={grantForm.processing}>
                                Catat Dana Masuk BOP
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Reversal BOP Expenditure Dialog */}
            <Dialog open={reverseTarget !== null} onOpenChange={(o) => !o && setReverseTarget(null)}>
                <DialogContent
                    title={`Batalkan (Reversal) Belanja BOP ${reverseTarget?.voucher_number ?? ''}`}
                    description="Jurnal pembalik akan mengembalikan saldo Rekening Bank BOP (1103) dan memulihkan sisa pagu pos RKAS."
                    maxWidth="max-w-md"
                >
                    <form onSubmit={submitReverse} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="rev-bop" required>
                                Alasan Koreksi / Pembatalan SPJ
                            </FieldLabel>
                            <Textarea
                                id="rev-bop"
                                required
                                rows={3}
                                value={reverseForm.data.reversal_reason}
                                onChange={(e) => reverseForm.setData('reversal_reason', e.target.value)}
                            />
                            <FieldError message={reverseForm.errors.reversal_reason} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" autoFocus onClick={() => setReverseTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="danger" disabled={reverseForm.processing}>
                                <Ban className="h-4 w-4" aria-hidden="true" />
                                Ya, Batalkan &amp; Pulihkan Pagu
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
