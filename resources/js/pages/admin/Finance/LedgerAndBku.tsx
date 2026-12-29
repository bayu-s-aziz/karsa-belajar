import { router, useForm } from '@inertiajs/react';
import { FileDown, FileSpreadsheet, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatRupiah, formatTanggal } from '@/lib/utils';
import type { Paginated } from '@/types';

interface AccountItem {
    id: number;
    code: string;
    name: string;
    category: string;
    normal_balance: string;
    fund_restriction: string;
    is_cash_account: boolean;
    is_bop_cash: boolean;
    current_balance: number;
}

interface BkuRow {
    id: number;
    entry_date: string;
    entry_number: string;
    account_code: string;
    account_name: string;
    reference_type: string;
    description: string;
    debit: number;
    credit: number;
    running_balance: number;
    status: string;
}

interface JournalRow {
    id: number;
    entry_number: string;
    entry_date: string;
    reference_type: string;
    description: string;
    total_debit: number;
    total_credit: number;
    status: string;
    reversal_reason: string | null;
    creator_name: string;
    lines: Array<{
        id: number;
        account_code: string;
        account_name: string;
        debit: number;
        credit: number;
        memo: string | null;
    }>;
}

interface Props {
    activeTab: 'bku' | 'jurnal';
    canManage: boolean;
    filters: {
        dari: string;
        sampai: string;
        akun_kas: number | string;
    };
    bku: {
        opening_balance: number;
        total_receipts: number;
        total_disbursements: number;
        closing_balance: number;
        rows: BkuRow[];
    };
    accounts: AccountItem[];
    cashAccounts: AccountItem[];
    operationalCashAccounts: AccountItem[];
    journalEntries: Paginated<JournalRow>;
    exports: {
        bku_pdf_url: string;
        bku_xlsx_url: string;
    };
}

export default function LedgerAndBku({
    activeTab,
    canManage,
    filters,
    bku,
    accounts,
    cashAccounts,
    operationalCashAccounts,
    journalEntries,
    exports: exportUrls,
}: Props) {
    const [dari, setDari] = useState(filters.dari);
    const [sampai, setSampai] = useState(filters.sampai);
    const [akunKas, setAkunKas] = useState(String(filters.akun_kas));
    const [receiptOpen, setReceiptOpen] = useState(false);

    const receiptForm = useForm({
        cash_account_id: String(operationalCashAccounts[0]?.id ?? ''),
        entry_date: new Date().toISOString().slice(0, 10),
        amount: '',
        description: '',
    });

    const navigate = (tabOverride?: string): void => {
        router.get(
            '/admin/keuangan/kas-jurnal',
            {
                tab: tabOverride ?? activeTab,
                dari,
                sampai,
                akun_kas: akunKas,
            },
            { preserveScroll: true },
        );
    };

    const submitGeneralReceipt = (e: React.FormEvent): void => {
        e.preventDefault();
        receiptForm.post('/admin/keuangan/kas-jurnal/kas-masuk', {
            preserveScroll: true,
            onSuccess: () => {
                setReceiptOpen(false);
                receiptForm.reset('amount', 'description');
            },
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Buku Kas Umum (BKU) & Jurnal ISAK 335 — Workspace Keuangan" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Buku Kas Umum (BKU) &amp; Jurnal Pembukuan ISAK 335
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pembukuan berpasangan entitas berorientasi nonlaba (memisahkan sumber daya Tanpa Pembatasan
                            dan Dengan Pembatasan Dana BOP) beserta ekspor resmi PDF &amp; Excel.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href={exportUrls.bku_pdf_url} target="_blank" rel="noreferrer">
                                <FileDown className="h-4 w-4" aria-hidden="true" />
                                Cetak BKU PDF
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a href={exportUrls.bku_xlsx_url}>
                                <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                Ekspor BKU (.xlsx)
                            </a>
                        </Button>
                        {canManage && (
                            <Button type="button" size="sm" onClick={() => setReceiptOpen(true)}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                Catat Kas Masuk / Donasi
                            </Button>
                        )}
                    </div>
                </div>

                {/* Cash Accounts Strip */}
                <div className="grid gap-4 sm:grid-cols-3">
                    {cashAccounts.map((acc) => (
                        <Card key={acc.id} className="p-4">
                            <div className="flex items-center justify-between gap-2">
                                <span className="font-mono text-xs font-bold text-[#14533D]">{acc.code}</span>
                                <Badge tone={acc.is_bop_cash ? 'accent' : 'primary'}>
                                    {acc.is_bop_cash ? 'Terikat BOP' : 'Operasional'}
                                </Badge>
                            </div>
                            <p className="mt-1 text-xs font-medium text-slate-600">{acc.name}</p>
                            <p className="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums">
                                {formatRupiah(acc.current_balance)}
                            </p>
                        </Card>
                    ))}
                </div>

                {/* Period Filter */}
                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            navigate();
                        }}
                        className="grid gap-3 sm:grid-cols-4 items-end"
                    >
                        <div>
                            <FieldLabel htmlFor="bku-dari">Dari Tanggal</FieldLabel>
                            <Input id="bku-dari" type="date" value={dari} onChange={(e) => setDari(e.target.value)} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="bku-sampai">Sampai Tanggal</FieldLabel>
                            <Input
                                id="bku-sampai"
                                type="date"
                                value={sampai}
                                onChange={(e) => setSampai(e.target.value)}
                            />
                        </div>
                        <div>
                            <FieldLabel htmlFor="bku-akun">Filter Akun Kas/Bank</FieldLabel>
                            <SelectNative id="bku-akun" value={akunKas} onChange={(e) => setAkunKas(e.target.value)}>
                                <option value="">Semua Kas &amp; Bank</option>
                                {cashAccounts.map((acc) => (
                                    <option key={acc.id} value={acc.id}>
                                        {acc.code} — {acc.name}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <Button type="submit" variant="outline">
                            <Search className="h-4 w-4" aria-hidden="true" />
                            Tampilkan Periode
                        </Button>
                    </form>
                </Card>

                {/* Accessible Tabs */}
                <div
                    role="tablist"
                    aria-label="Tampilan Buku Kas Umum dan Jurnal Umum"
                    className="flex flex-nowrap gap-2 overflow-x-auto border-b border-slate-200"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-bku"
                        aria-selected={activeTab === 'bku'}
                        onClick={() => navigate('bku')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'bku' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Buku Kas Umum ({bku.rows.length} mutasi)
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-jurnal"
                        aria-selected={activeTab === 'jurnal'}
                        onClick={() => navigate('jurnal')}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'jurnal' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Jurnal Berpasangan &amp; Bagan Akun ISAK 335 ({journalEntries.total})
                    </button>
                </div>

                {/* TAB 1: BKU */}
                {activeTab === 'bku' && (
                    <div role="tabpanel" aria-labelledby="tab-bku">
                        <Card className="overflow-hidden">
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Tabel Buku Kas Umum kronologis"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[880px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Tanggal &amp; Jurnal</th>
                                            <th className="px-4 py-3">Akun Kas / Bank</th>
                                            <th className="px-4 py-3">Uraian Transaksi</th>
                                            <th className="px-3 py-3 text-right">Penerimaan (Debit)</th>
                                            <th className="px-3 py-3 text-right">Pengeluaran (Kredit)</th>
                                            <th className="px-4 py-3 text-right">Saldo Berjalan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        <tr className="bg-slate-50/90 font-semibold text-xs">
                                            <td className="px-4 py-2.5">{formatTanggal(filters.dari)}</td>
                                            <td className="px-4 py-2.5">SALDO AWAL</td>
                                            <td className="px-4 py-2.5">Saldo Awal Periode</td>
                                            <td className="px-3 py-2.5 text-right font-mono">-</td>
                                            <td className="px-3 py-2.5 text-right font-mono">-</td>
                                            <td className="px-4 py-2.5 text-right font-mono tabular-nums">
                                                {formatRupiah(bku.opening_balance)}
                                            </td>
                                        </tr>
                                        {bku.rows.map((row) => (
                                            <tr key={row.id} className="hover:bg-slate-50/70">
                                                <td className="px-4 py-3 text-xs">
                                                    <p className="font-mono font-bold text-[#14533D]">
                                                        {row.entry_number}
                                                    </p>
                                                    <p className="text-slate-500">{formatTanggal(row.entry_date)}</p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-700">
                                                    {row.account_code} — {row.account_name}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-800">{row.description}</td>
                                                <td className="px-3 py-3 text-right font-mono text-xs font-semibold text-[#14533D] tabular-nums">
                                                    {row.debit > 0 ? formatRupiah(row.debit) : '-'}
                                                </td>
                                                <td className="px-3 py-3 text-right font-mono text-xs font-semibold text-red-700 tabular-nums">
                                                    {row.credit > 0 ? formatRupiah(row.credit) : '-'}
                                                </td>
                                                <td className="px-4 py-3 text-right font-mono text-xs font-bold text-slate-900 tabular-nums">
                                                    {formatRupiah(row.running_balance)}
                                                </td>
                                            </tr>
                                        ))}
                                        <tr className="bg-[#E9F3EE] font-bold text-xs">
                                            <td colSpan={3} className="px-4 py-3 text-right text-[#14533D]">
                                                TOTAL MUTASI &amp; SALDO AKHIR PERIODE
                                            </td>
                                            <td className="px-3 py-3 text-right font-mono text-[#14533D] tabular-nums">
                                                {formatRupiah(bku.total_receipts)}
                                            </td>
                                            <td className="px-3 py-3 text-right font-mono text-red-800 tabular-nums">
                                                {formatRupiah(bku.total_disbursements)}
                                            </td>
                                            <td className="px-4 py-3 text-right font-mono text-slate-900 tabular-nums">
                                                {formatRupiah(bku.closing_balance)}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </div>
                )}

                {/* TAB 2: DOUBLE-ENTRY JOURNAL & COA */}
                {activeTab === 'jurnal' && (
                    <div role="tabpanel" aria-labelledby="tab-jurnal" className="grid gap-6 lg:grid-cols-12">
                        <Card className="p-5 lg:col-span-7 space-y-4">
                            <h2 className="text-base font-bold text-slate-900">Jurnal Umum Berpasangan</h2>
                            <div className="space-y-3">
                                {journalEntries.data.map((entry) => (
                                    <div
                                        key={entry.id}
                                        className="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 text-xs space-y-2"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <span className="font-mono font-bold text-[#14533D]">
                                                    {entry.entry_number}
                                                </span>
                                                <span className="text-slate-500">
                                                    {formatTanggal(entry.entry_date)}
                                                </span>
                                            </div>
                                            <Badge tone={entry.status === 'diposting' ? 'success' : 'danger'}>
                                                {entry.status === 'diposting' ? 'Diposting' : 'Dibatalkan'}
                                            </Badge>
                                        </div>
                                        <p className="font-medium text-slate-900">{entry.description}</p>
                                        <table className="w-full text-left border-t border-slate-200 pt-1">
                                            <tbody className="divide-y divide-slate-200/70">
                                                {entry.lines.map((line) => (
                                                    <tr key={line.id}>
                                                        <td className="py-1 font-mono text-[11px] text-slate-600">
                                                            {line.account_code} {line.account_name}
                                                        </td>
                                                        <td className="py-1 text-right font-mono text-[11px] text-[#14533D] tabular-nums w-28">
                                                            {line.debit > 0 ? `D ${formatRupiah(line.debit)}` : ''}
                                                        </td>
                                                        <td className="py-1 text-right font-mono text-[11px] text-slate-700 tabular-nums w-28">
                                                            {line.credit > 0 ? `K ${formatRupiah(line.credit)}` : ''}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                ))}
                            </div>
                            <PaginationNav data={journalEntries} />
                        </Card>

                        <Card className="p-5 lg:col-span-5">
                            <h2 className="text-base font-bold text-slate-900">Bagan Akun &amp; Neraca Saldo ISAK 335</h2>
                            <div className="mt-3 divide-y divide-slate-100 text-xs">
                                {accounts.map((acc) => (
                                    <div key={acc.id} className="py-2 flex items-center justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="truncate font-semibold text-slate-900">
                                                <span className="font-mono text-[#14533D] mr-1.5">{acc.code}</span>
                                                {acc.name}
                                            </p>
                                            <p className="text-[11px] text-slate-500 capitalize">
                                                {acc.category.replace('_', ' ')} &bull;{' '}
                                                {acc.fund_restriction === 'dengan_pembatasan'
                                                    ? 'Dengan Pembatasan (BOP)'
                                                    : 'Tanpa Pembatasan'}
                                            </p>
                                        </div>
                                        <span className="shrink-0 font-mono font-bold text-slate-900 tabular-nums">
                                            {formatRupiah(acc.current_balance)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </Card>
                    </div>
                )}
            </div>

            {/* Record General Cash Receipt Dialog */}
            <Dialog open={receiptOpen} onOpenChange={setReceiptOpen}>
                <DialogContent title="Catat Penerimaan Kas Operasional / Donasi" maxWidth="max-w-lg">
                    <form onSubmit={submitGeneralReceipt} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="grc-acc" required>
                                    Akun Kas / Bank Tujuan
                                </FieldLabel>
                                <SelectNative
                                    id="grc-acc"
                                    value={receiptForm.data.cash_account_id}
                                    onChange={(e) => receiptForm.setData('cash_account_id', e.target.value)}
                                >
                                    {operationalCashAccounts.map((acc) => (
                                        <option key={acc.id} value={acc.id}>
                                            {acc.code} — {acc.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="grc-date" required>
                                    Tanggal Terima
                                </FieldLabel>
                                <Input
                                    id="grc-date"
                                    type="date"
                                    required
                                    value={receiptForm.data.entry_date}
                                    onChange={(e) => receiptForm.setData('entry_date', e.target.value)}
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="grc-amt" required>
                                Nominal (Rp)
                            </FieldLabel>
                            <Input
                                id="grc-amt"
                                type="number"
                                min={1}
                                required
                                value={receiptForm.data.amount}
                                onChange={(e) => receiptForm.setData('amount', e.target.value)}
                            />
                            <FieldError message={receiptForm.errors.amount} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="grc-desc" required>
                                Uraian Penerimaan
                            </FieldLabel>
                            <Textarea
                                id="grc-desc"
                                rows={2}
                                required
                                value={receiptForm.data.description}
                                onChange={(e) => receiptForm.setData('description', e.target.value)}
                                placeholder="Contoh: Donasi operasional pendidikan masyarakat dari mitra CSR."
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setReceiptOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={receiptForm.processing}>
                                Simpan Penerimaan Kas
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
