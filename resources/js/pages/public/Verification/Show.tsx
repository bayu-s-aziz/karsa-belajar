import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Search, ShieldCheck, XCircle } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldLabel, Input } from '@/components/ui/form-controls';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal } from '@/lib/utils';

interface VerificationProps {
    searchedCode: string | null;
    verification: {
        verification_code: string;
        document_type: string;
        document_number: string;
        holder_name: string;
        holder_identifier_masked: string | null;
        summary: Record<string, string>;
        issued_at: string;
        signer_name: string;
        signer_role: string;
        status: string;
        revoked_reason: string | null;
        scan_count: number;
    } | null;
}

const DOC_TYPE_LABELS: Record<string, string> = {
    rapor: 'e-Rapor Pendidikan Kesetaraan',
    skl: 'Surat Keterangan Lulus (SKL)',
    surat_resmi: 'Surat Keterangan Resmi PKBM',
    kuitansi: 'Kuitansi Pembayaran Resmi',
    bukti_ppdb: 'Bukti Pendaftaran PPDB',
};

export default function VerificationShow({ searchedCode, verification }: VerificationProps) {
    const [codeInput, setCodeInput] = useState(searchedCode ?? '');

    const handleSearch = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        const cleaned = codeInput.trim().toUpperCase();
        if (!cleaned) {
            return;
        }
        router.get(`/verifikasi/${encodeURIComponent(cleaned)}`);
    };

    return (
        <PublicLayout>
            <SeoHead
                title="Verifikasi Keaslian Dokumen QR"
                description="Periksa keaslian Rapor Kesetaraan, Surat Keterangan Lulus (SKL), Kuitansi, dan Surat Resmi yang diterbitkan PKBM."
            />

            <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="rounded-2xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                    <div className="flex items-center gap-2 text-[#14533D]">
                        <ShieldCheck className="h-6 w-6" aria-hidden="true" />
                        <Badge tone="primary">Registri Keaslian Dokumen Elektronik</Badge>
                    </div>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900">
                        Verifikasi Keaslian Dokumen Resmi
                    </h1>
                    <p className="mt-2 text-sm text-slate-600">
                        Masukkan kode verifikasi yang tercetak di bawah QR Code pada Rapor, SKL, Kuitansi, atau Surat Resmi PKBM.
                    </p>

                    <form onSubmit={handleSearch} className="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div className="flex-1">
                            <FieldLabel htmlFor="verification_code" required>
                                Kode Verifikasi Dokumen
                            </FieldLabel>
                            <Input
                                id="verification_code"
                                value={codeInput}
                                onChange={(e) => setCodeInput(e.target.value)}
                                placeholder="Contoh: KRS-2026-VALID001"
                                className="font-mono uppercase"
                                spellCheck={false}
                                required
                            />
                        </div>
                        <Button type="submit" size="md" className="sm:h-10">
                            <Search className="h-4 w-4" aria-hidden="true" />
                            Periksa Dokumen
                        </Button>
                    </form>

                    {searchedCode && !verification && (
                        <div className="mt-8 rounded-xl border border-red-200 bg-red-50 p-6">
                            <div className="flex items-start gap-3">
                                <XCircle className="mt-0.5 h-6 w-6 shrink-0 text-red-700" aria-hidden="true" />
                                <div>
                                    <h2 className="text-base font-bold text-red-900">
                                        Dokumen Tidak Terdaftar di Sistem
                                    </h2>
                                    <p className="mt-1 text-sm text-red-800">
                                        Kode <span className="font-mono font-bold">{searchedCode}</span> tidak ditemukan pada registri dokumen resmi kami. Pastikan kode diketik dengan benar atau hubungi sekretariat PKBM untuk klarifikasi.
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}

                    {verification && (
                        <div
                            className={
                                verification.status === 'valid'
                                    ? 'mt-8 rounded-xl border-2 border-emerald-600/30 bg-emerald-50/40 p-6'
                                    : 'mt-8 rounded-xl border-2 border-amber-500/40 bg-amber-50/60 p-6'
                            }
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                                <div className="flex items-center gap-2.5">
                                    {verification.status === 'valid' ? (
                                        <CheckCircle2 className="h-6 w-6 text-emerald-700" aria-hidden="true" />
                                    ) : (
                                        <AlertTriangle className="h-6 w-6 text-amber-700" aria-hidden="true" />
                                    )}
                                    <div>
                                        <p className="text-base font-bold text-slate-900">
                                            {verification.status === 'valid'
                                                ? 'Dokumen Asli & Terverifikasi'
                                                : 'Dokumen Telah Dicabut / Tidak Berlaku'}
                                        </p>
                                        <p className="text-xs text-slate-600">
                                            {DOC_TYPE_LABELS[verification.document_type] ?? verification.document_type}
                                        </p>
                                    </div>
                                </div>
                                <Badge tone={verification.status === 'valid' ? 'success' : 'danger'}>
                                    {verification.status.toUpperCase()}
                                </Badge>
                            </div>

                            {verification.revoked_reason && (
                                <div className="mt-4 rounded-lg border border-amber-300 bg-white p-3 text-xs text-amber-900">
                                    <strong>Keterangan Pencabutan:</strong> {verification.revoked_reason}
                                </div>
                            )}

                            <dl className="mt-4 divide-y divide-slate-200/70 text-sm">
                                <div className="py-2.5 flex justify-between gap-4">
                                    <dt className="text-slate-500">Kode Verifikasi</dt>
                                    <dd className="font-mono font-bold text-slate-900">{verification.verification_code}</dd>
                                </div>
                                <div className="py-2.5 flex justify-between gap-4">
                                    <dt className="text-slate-500">Nomor Dokumen</dt>
                                    <dd className="font-mono font-semibold text-slate-900">{verification.document_number}</dd>
                                </div>
                                <div className="py-2.5 flex justify-between gap-4">
                                    <dt className="text-slate-500">Atas Nama</dt>
                                    <dd className="font-semibold text-slate-900">{verification.holder_name}</dd>
                                </div>
                                {verification.holder_identifier_masked && (
                                    <div className="py-2.5 flex justify-between gap-4">
                                        <dt className="text-slate-500">Identitas Terdaftar</dt>
                                        <dd className="text-right text-slate-800">{verification.holder_identifier_masked}</dd>
                                    </div>
                                )}
                                {Object.entries(verification.summary).map(([key, value]) => (
                                    <div key={key} className="py-2.5 flex justify-between gap-4">
                                        <dt className="text-slate-500">{key}</dt>
                                        <dd className="text-right font-medium text-slate-800">{value}</dd>
                                    </div>
                                ))}
                                <div className="py-2.5 flex justify-between gap-4">
                                    <dt className="text-slate-500">Tanggal Terbit</dt>
                                    <dd className="text-slate-800">{formatTanggal(verification.issued_at)}</dd>
                                </div>
                                <div className="py-2.5 flex justify-between gap-4">
                                    <dt className="text-slate-500">Pejabat Penandatangan</dt>
                                    <dd className="text-right text-slate-800">
                                        <span className="font-semibold block">{verification.signer_name}</span>
                                        <span className="text-xs text-slate-500">{verification.signer_role}</span>
                                    </dd>
                                </div>
                            </dl>

                            <p className="mt-4 text-right text-[11px] text-slate-500 tabular-nums">
                                Total verifikasi tercatat: {verification.scan_count} kali
                            </p>
                        </div>
                    )}
                </div>
            </section>
        </PublicLayout>
    );
}
