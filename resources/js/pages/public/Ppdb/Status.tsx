import { Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Download,
    FileCheck2,
    Search,
    Upload,
    XCircle,
} from 'lucide-react';
import type * as React from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import {
    formatTanggal,
    labelJalurPendaftar,
    labelKategoriDokumen,
    labelModusBelajar,
    labelStatusPpdb,
    labelVerifikasiDokumen,
    toneStatusPpdb,
} from '@/lib/utils';

interface PpdbStatusResult {
    registration_number: string;
    full_name: string;
    masked_nik: string | null;
    birth_date: string;
    wave_name: string;
    program_name: string;
    equivalency_label: string;
    applicant_type: string;
    preferred_learning_mode: string;
    status: string;
    revision_notes: string | null;
    rejection_reason: string | null;
    assigned_level_name: string | null;
    assigned_study_group_name: string | null;
    converted_nis_local: string | null;
    created_at: string | null;
    verified_at: string | null;
    proof_pdf_url: string;
    documents: Array<{
        id: number;
        category: string;
        original_name: string;
        verification_status: string;
        verification_notes: string | null;
    }>;
}

interface PpdbStatusPageProps {
    initialNumber: string;
    result: PpdbStatusResult | null;
}

const UPLOAD_FIELDS = [
    ['doc_kk', 'Kartu Keluarga (KK)', '.pdf,.jpg,.jpeg,.png'],
    ['doc_akta_lahir', 'Akta Kelahiran', '.pdf,.jpg,.jpeg,.png'],
    ['doc_ktp_kia', 'KTP / KIA', '.pdf,.jpg,.jpeg,.png'],
    ['doc_pas_foto', 'Pas Foto 3x4 Terbaru', '.jpg,.jpeg,.png'],
    ['doc_ijazah_rapor', 'Ijazah / Rapor Terakhir', '.pdf,.jpg,.jpeg,.png'],
    ['doc_surat_pindah', 'Surat Pindah / Mutasi', '.pdf,.jpg,.jpeg,.png'],
] as const;

export default function PpdbStatusPage({ initialNumber, result }: PpdbStatusPageProps) {
    const lookupForm = useForm({
        registration_number: initialNumber || '',
        birth_date: '',
    });

    const revisionForm = useForm<{
        doc_kk: File | null;
        doc_akta_lahir: File | null;
        doc_ktp_kia: File | null;
        doc_pas_foto: File | null;
        doc_ijazah_rapor: File | null;
        doc_surat_pindah: File | null;
    }>({
        doc_kk: null,
        doc_akta_lahir: null,
        doc_ktp_kia: null,
        doc_pas_foto: null,
        doc_ijazah_rapor: null,
        doc_surat_pindah: null,
    });

    const handleLookup = (e: React.FormEvent): void => {
        e.preventDefault();
        lookupForm.post('/ppdb/cek-status', { preserveScroll: true });
    };

    const handleRevisionSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!result) {
            return;
        }
        revisionForm.post(`/ppdb/cek-status/${encodeURIComponent(result.registration_number)}/revisi`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => revisionForm.reset(),
        });
    };

    const timelineSteps = [
        {
            key: 'submitted',
            title: 'Formulir & Berkas Diterima',
            done: true,
            desc: result?.created_at ? formatTanggal(result.created_at, true) : '',
        },
        {
            key: 'verified',
            title:
                result?.status === 'perlu_revisi'
                    ? 'Perlu Perbaikan Berkas'
                    : result?.status === 'ditolak'
                      ? 'Keputusan Verifikasi: Belum Diterima'
                      : 'Verifikasi Berkas & Penempatan',
            done: result ? ['diterima', 'dikonversi_wb', 'ditolak'].includes(result.status) : false,
            warning: result?.status === 'perlu_revisi',
            danger: result?.status === 'ditolak',
            desc: result?.verified_at ? formatTanggal(result.verified_at, true) : 'Sedang diperiksa operator PPDB',
        },
        {
            key: 'enrolled',
            title: 'Terdaftar di Buku Induk Warga Belajar',
            done: result?.status === 'dikonversi_wb',
            desc: result?.converted_nis_local
                ? `NIS Lokal: ${result.converted_nis_local}`
                : 'Diterbitkan setelah calon WB dinyatakan diterima',
        },
    ];

    return (
        <PublicLayout>
            <SeoHead
                title="Cek Status Pendaftaran PPDB"
                description="Pantau status verifikasi berkas PPDB, unduh Bukti Pendaftaran PDF ber-QR Code, atau unggah ulang berkas revisi secara aman."
            />

            <section className="border-b border-[#E5E2DC] bg-white py-12">
                <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    <Link
                        href="/ppdb"
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        Kembali ke Formulir Pendaftaran PPDB
                    </Link>
                    <h1 className="mt-4 font-editorial text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        Cek Status Pendaftaran PPDB
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                        Masukkan Nomor Registrasi dan Tanggal Lahir calon Warga Belajar untuk memantau hasil verifikasi
                        berkas, mengunduh Bukti Pendaftaran PDF, atau melengkapi revisi berkas.
                    </p>
                </div>
            </section>

            <section className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
                {/* Lookup Form */}
                <Card className="p-6">
                    <form onSubmit={handleLookup} className="grid gap-4 md:grid-cols-12 md:items-end">
                        <div className="md:col-span-5">
                            <FieldLabel htmlFor="lookup-reg-number" required>
                                Nomor Registrasi PPDB
                            </FieldLabel>
                            <Input
                                id="lookup-reg-number"
                                value={lookupForm.data.registration_number}
                                onChange={(e) => lookupForm.setData('registration_number', e.target.value.toUpperCase())}
                                placeholder="Contoh: PPDB-2026-0001"
                                autoComplete="off"
                                required
                                aria-invalid={Boolean(lookupForm.errors.registration_number)}
                            />
                            <FieldError message={lookupForm.errors.registration_number} />
                        </div>
                        <div className="md:col-span-4">
                            <FieldLabel htmlFor="lookup-birth-date" required>
                                Tanggal Lahir Calon WB
                            </FieldLabel>
                            <Input
                                id="lookup-birth-date"
                                type="date"
                                value={lookupForm.data.birth_date}
                                onChange={(e) => lookupForm.setData('birth_date', e.target.value)}
                                autoComplete="bday"
                                required
                                aria-invalid={Boolean(lookupForm.errors.birth_date)}
                            />
                            <FieldError message={lookupForm.errors.birth_date} />
                        </div>
                        <div className="md:col-span-3">
                            <Button type="submit" variant="primary" className="w-full" disabled={lookupForm.processing}>
                                <Search className="h-4 w-4" aria-hidden="true" />
                                {lookupForm.processing ? 'Memeriksa...' : 'Cek Status'}
                            </Button>
                        </div>
                    </form>
                </Card>

                {/* Verified Result */}
                {result && (
                    <div className="space-y-6">
                        <Card className="p-6 sm:p-8">
                            <div className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                            {result.registration_number}
                                        </span>
                                        <Badge tone={toneStatusPpdb(result.status)}>
                                            {labelStatusPpdb(result.status)}
                                        </Badge>
                                    </div>
                                    <h2 className="mt-2 font-editorial text-2xl font-bold text-slate-900">
                                        {result.full_name}
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {result.program_name} ({result.equivalency_label}) &bull; {result.wave_name}
                                    </p>
                                </div>
                                <Button asChild variant="accent">
                                    <a href={result.proof_pdf_url} target="_blank" rel="noopener noreferrer">
                                        <Download className="h-4 w-4" aria-hidden="true" />
                                        Unduh Bukti Pendaftaran PDF
                                    </a>
                                </Button>
                            </div>

                            {/* Status Alert Banner */}
                            {result.status === 'perlu_revisi' && result.revision_notes && (
                                <div className="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                                    <div className="flex items-start gap-3">
                                        <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-amber-700" aria-hidden="true" />
                                        <div>
                                            <p className="font-bold">Catatan Perbaikan dari Panitia PPDB</p>
                                            <p className="mt-1 whitespace-pre-line">{result.revision_notes}</p>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {result.status === 'ditolak' && result.rejection_reason && (
                                <div className="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                                    <div className="flex items-start gap-3">
                                        <XCircle className="mt-0.5 h-5 w-5 shrink-0 text-red-700" aria-hidden="true" />
                                        <div>
                                            <p className="font-bold">Alasan Belum Dapat Diterima</p>
                                            <p className="mt-1 whitespace-pre-line">{result.rejection_reason}</p>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {result.status === 'dikonversi_wb' && result.converted_nis_local && (
                                <div className="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                                    <div className="flex items-start gap-3">
                                        <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-[#14533D]" aria-hidden="true" />
                                        <div>
                                            <p className="font-bold">Selamat! Anda Resmi Terdaftar Sebagai Warga Belajar</p>
                                            <p className="mt-1">
                                                NIS Lokal Anda:{' '}
                                                <strong className="font-mono">{result.converted_nis_local}</strong>
                                                {result.assigned_study_group_name
                                                    ? ` • Penempatan Rombel: ${result.assigned_study_group_name}.`
                                                    : '.'}{' '}
                                                Anda dapat masuk ke{' '}
                                                <Link href="/login" className="font-semibold underline">
                                                    Portal Warga Belajar
                                                </Link>{' '}
                                                menggunakan NIS Lokal dan kata sandi tanggal lahir (DDMMYYYY).
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* Timeline */}
                            <ol className="mt-6 grid gap-4 md:grid-cols-3">
                                {timelineSteps.map((step, index) => (
                                    <li
                                        key={step.key}
                                        className="rounded-lg border border-slate-200 bg-slate-50/80 p-4"
                                    >
                                        <div className="flex items-center gap-2">
                                            {step.done ? (
                                                <CheckCircle2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                            ) : step.warning ? (
                                                <AlertTriangle className="h-4 w-4 text-amber-600" aria-hidden="true" />
                                            ) : step.danger ? (
                                                <XCircle className="h-4 w-4 text-red-600" aria-hidden="true" />
                                            ) : (
                                                <Clock className="h-4 w-4 text-slate-400" aria-hidden="true" />
                                            )}
                                            <span className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                                Tahap {index + 1}
                                            </span>
                                        </div>
                                        <p className="mt-1.5 text-sm font-bold text-slate-900">{step.title}</p>
                                        <p className="mt-1 text-xs text-slate-600">{step.desc}</p>
                                    </li>
                                ))}
                            </ol>

                            {/* Summary Metadata */}
                            <dl className="mt-6 grid gap-4 border-t border-slate-200 pt-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <dt className="text-xs text-slate-500">NIK (Tersamarkan)</dt>
                                    <dd className="mt-0.5 font-mono font-semibold text-slate-900">
                                        {result.masked_nik || '-'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Jalur Pendaftaran</dt>
                                    <dd className="mt-0.5 font-semibold text-slate-900">
                                        {labelJalurPendaftar(result.applicant_type)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Modus Belajar Pilihan</dt>
                                    <dd className="mt-0.5 font-semibold text-slate-900">
                                        {labelModusBelajar(result.preferred_learning_mode)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Penempatan Fase / Rombel</dt>
                                    <dd className="mt-0.5 font-semibold text-slate-900">
                                        {result.assigned_level_name || '-'}
                                        {result.assigned_study_group_name ? ` • ${result.assigned_study_group_name}` : ''}
                                    </dd>
                                </div>
                            </dl>

                            {/* Document Checklist */}
                            <div className="mt-6 border-t border-slate-200 pt-6">
                                <h3 className="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <FileCheck2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Status Pemeriksaan Berkas Persyaratan
                                </h3>
                                <div className="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200">
                                    {result.documents.length === 0 ? (
                                        <p className="p-4 text-xs text-slate-500">
                                            Belum ada berkas digital yang diunggah (pendaftaran offline / berkas menyusul).
                                        </p>
                                    ) : (
                                        result.documents.map((doc) => (
                                            <div key={doc.id} className="flex flex-wrap items-center justify-between gap-3 p-3.5 text-sm">
                                                <div>
                                                    <p className="font-semibold text-slate-900">
                                                        {labelKategoriDokumen(doc.category)}
                                                    </p>
                                                    <p className="font-mono text-xs text-slate-500">{doc.original_name}</p>
                                                    {doc.verification_notes && (
                                                        <p className="mt-1 text-xs font-medium text-amber-800">
                                                            Catatan: {doc.verification_notes}
                                                        </p>
                                                    )}
                                                </div>
                                                <Badge
                                                    tone={
                                                        doc.verification_status === 'valid'
                                                            ? 'success'
                                                            : doc.verification_status === 'perlu_revisi'
                                                              ? 'warning'
                                                              : 'neutral'
                                                    }
                                                >
                                                    {labelVerifikasiDokumen(doc.verification_status)}
                                                </Badge>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        </Card>

                        {/* Revision Upload Panel */}
                        {result.status === 'perlu_revisi' && (
                            <Card className="border-amber-300 p-6 sm:p-8">
                                <div className="flex items-start gap-3">
                                    <Upload className="mt-0.5 h-5 w-5 text-[#B85D19]" aria-hidden="true" />
                                    <div>
                                        <h3 className="text-lg font-bold text-slate-900">Unggah Ulang Berkas Revisi</h3>
                                        <p className="mt-1 text-sm text-slate-600">
                                            Pilih hanya berkas yang diminta diperbaiki oleh panitia (PDF/JPG/PNG, maks. 4 MB;
                                            Pas Foto maks. 2 MB). Setelah dikirim, status pendaftaran otomatis kembali ke
                                            antrean verifikasi.
                                        </p>
                                    </div>
                                </div>

                                <form onSubmit={handleRevisionSubmit} className="mt-6 space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        {UPLOAD_FIELDS.map(([field, label, accept]) => (
                                            <div key={field}>
                                                <FieldLabel htmlFor={`revisi-${field}`}>{label}</FieldLabel>
                                                <Input
                                                    id={`revisi-${field}`}
                                                    type="file"
                                                    accept={accept}
                                                    onChange={(e) => revisionForm.setData(field, e.target.files?.[0] ?? null)}
                                                    className="file:mr-3 file:rounded file:border-0 file:bg-[#E9F3EE] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#14533D]"
                                                />
                                                <FieldError message={revisionForm.errors[field]} />
                                            </div>
                                        ))}
                                    </div>
                                    <FieldError message={(revisionForm.errors as Record<string, string>).doc_kk} />

                                    <div className="flex justify-end pt-2">
                                        <Button type="submit" variant="primary" disabled={revisionForm.processing}>
                                            <Upload className="h-4 w-4" aria-hidden="true" />
                                            {revisionForm.processing ? 'Mengunggah Berkas...' : 'Kirim Berkas Revisi'}
                                        </Button>
                                    </div>
                                </form>
                            </Card>
                        )}
                    </div>
                )}
            </section>
        </PublicLayout>
    );
}
