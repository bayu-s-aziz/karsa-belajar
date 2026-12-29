import { router, useForm } from '@inertiajs/react';
import {
    Ban,
    CheckCircle2,
    ExternalLink,
    FileDown,
    Plus,
    QrCode,
    Search,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelJenisSurat,
    labelStatusPengajuanSurat,
    toneStatusPengajuanSurat,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface LetterRow {
    id: number;
    letter_number: string;
    letter_type: string;
    recipient_name: string;
    recipient_subtitle: string | null;
    subject: string;
    purpose: string | null;
    destination_institution: string | null;
    issued_date: string;
    status: string;
    revoked_reason: string | null;
    issuer_name: string;
    academic_year_name: string | null;
    verification_code: string | null;
    verification_url: string | null;
    pdf_url: string;
}

interface RequestRow {
    id: number;
    request_code: string;
    letter_type: string;
    purpose: string;
    destination_institution: string | null;
    notes: string | null;
    status: string;
    review_notes: string | null;
    reviewed_at: string | null;
    created_at: string | null;
    student_name: string;
    student_nis: string;
    student_status: string;
    program_name: string;
    requester_name: string;
    reviewer_name: string | null;
    official_letter_number: string | null;
    official_letter_pdf_url: string | null;
    verification_code: string | null;
}

interface Props {
    activeTab: 'arsip' | 'pengajuan';
    canManage: boolean;
    filters: {
        jenis: string;
        status: string;
        cari: string;
    };
    summary: {
        total_issued: number;
        total_revoked: number;
        pending_requests: number;
        issued_this_month: number;
    };
    letters: Paginated<LetterRow>;
    letterRequests: Paginated<RequestRow>;
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    students: Array<{ id: number; nis_local: string; full_name: string; status: string; program_name: string }>;
    tutors: Array<{ id: number; employee_number: string; display_name: string; specialization: string }>;
}

export default function AdminLettersIndex({
    activeTab,
    canManage,
    filters,
    summary,
    letters,
    letterRequests,
    academicYears,
    students,
    tutors,
}: Props) {
    const [searchText, setSearchText] = useState(filters.cari);
    const [typeFilter, setTypeFilter] = useState(filters.jenis);
    const [statusFilter, setStatusFilter] = useState(filters.status);

    const [createOpen, setCreateOpen] = useState(false);
    const [reviewTarget, setReviewTarget] = useState<RequestRow | null>(null);
    const [revokeTarget, setRevokeTarget] = useState<LetterRow | null>(null);

    const activeYear = academicYears.find((y) => y.is_active) ?? academicYears[0];

    const issueForm = useForm({
        letter_type: 'aktif_belajar',
        academic_year_id: activeYear ? String(activeYear.id) : '',
        recipient_student_id: students[0] ? String(students[0].id) : '',
        recipient_tutor_id: tutors[0] ? String(tutors[0].id) : '',
        recipient_name: '',
        recipient_subtitle: '',
        subject: 'Surat Keterangan Aktif Belajar',
        purpose: '',
        destination_institution: '',
        event_or_effective_date: '',
        event_time_or_duration: '',
        event_location: '',
        body_notes: '',
        issued_date: new Date().toISOString().slice(0, 10),
    });

    const reviewForm = useForm({
        decision: 'disetujui' as 'disetujui' | 'ditolak',
        review_notes: '',
    });

    const revokeForm = useForm({
        revoked_reason: '',
    });

    const switchTab = (tab: 'arsip' | 'pengajuan'): void => {
        router.get(
            '/admin/persuratan',
            { tab, jenis: typeFilter, status: statusFilter, cari: searchText },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const applyFilter = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/persuratan',
            { tab: activeTab, jenis: typeFilter, status: statusFilter, cari: searchText },
            { preserveState: true, replace: true },
        );
    };

    const handleLetterTypeChange = (nextType: string): void => {
        issueForm.setData({
            ...issueForm.data,
            letter_type: nextType,
            subject: labelJenisSurat(nextType),
        });
    };

    const submitIssue = (e: React.FormEvent): void => {
        e.preventDefault();
        issueForm.post('/admin/persuratan', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                issueForm.reset('purpose', 'destination_institution', 'body_notes', 'recipient_name', 'recipient_subtitle');
            },
        });
    };

    const openReviewModal = (req: RequestRow, defaultDecision: 'disetujui' | 'ditolak'): void => {
        reviewForm.setData({
            decision: defaultDecision,
            review_notes: '',
        });
        reviewForm.clearErrors();
        setReviewTarget(req);
    };

    const submitReview = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!reviewTarget) {
            return;
        }
        reviewForm.post(`/admin/persuratan/pengajuan/${reviewTarget.id}/proses`, {
            preserveScroll: true,
            onSuccess: () => {
                setReviewTarget(null);
            },
        });
    };

    const submitRevoke = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!revokeTarget) {
            return;
        }
        revokeForm.post(`/admin/persuratan/${revokeTarget.id}/cabut`, {
            preserveScroll: true,
            onSuccess: () => {
                setRevokeTarget(null);
                revokeForm.reset();
            },
        });
    };

    const isStudentLetter = ['aktif_belajar', 'mutasi_pindah', 'keterangan_lulus'].includes(issueForm.data.letter_type);
    const isTutorLetter = issueForm.data.letter_type === 'tugas_tutor';
    const isInvitation = issueForm.data.letter_type === 'undangan_resmi';

    return (
        <AdminLayout>
            <SeoHead title="Persuratan Resmi & Pengajuan WB" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Persuratan Resmi &amp; Pengajuan WB</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Penomoran surat PKBM otomatis ber-QR Code verifikasi publik serta layanan persetujuan pengajuan surat Warga Belajar.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Terbitkan Surat Resmi
                        </Button>
                    )}
                </div>

                {/* KPI Strip */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Surat Resmi Terbit</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.total_issued}
                        </p>
                        <p className="text-xs text-slate-500">Terverifikasi QR publik</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Terbit Bulan Ini</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.issued_this_month}
                        </p>
                        <p className="text-xs text-slate-500">Penomoran arsip berjalan</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Antrean Pengajuan WB</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#B85D19] tabular-nums">
                            {summary.pending_requests}
                        </p>
                        <p className="text-xs text-slate-500">Menunggu verifikasi Tata Usaha</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Surat Dicabut</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-700 tabular-nums">
                            {summary.total_revoked}
                        </p>
                        <p className="text-xs text-slate-500">Tercatat pada riwayat audit</p>
                    </Card>
                </div>

                {/* Single-row Tab Bar */}
                <div role="tablist" aria-label="Kategori persuratan" className="flex gap-6 border-b border-slate-200">
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'arsip'}
                        onClick={() => switchTab('arsip')}
                        className={`pb-3 text-sm font-semibold border-b-2 transition-colors ${
                            activeTab === 'arsip'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-800'
                        }`}
                    >
                        Arsip Surat Resmi ({letters.total})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'pengajuan'}
                        onClick={() => switchTab('pengajuan')}
                        className={`pb-3 text-sm font-semibold border-b-2 transition-colors flex items-center gap-2 ${
                            activeTab === 'pengajuan'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-800'
                        }`}
                    >
                        Pengajuan Mandiri WB ({letterRequests.total})
                        {summary.pending_requests > 0 && (
                            <Badge tone="warning">{summary.pending_requests} baru</Badge>
                        )}
                    </button>
                </div>

                {activeTab === 'arsip' ? (
                    <Card className="p-5 space-y-4">
                        <form onSubmit={applyFilter} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-5">
                                <div className="relative">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <Input
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Cari nomor surat, penerima, atau perihal..."
                                        className="pl-9"
                                        aria-label="Cari surat resmi"
                                    />
                                </div>
                            </div>
                            <div className="md:col-span-3">
                                <SelectNative
                                    value={typeFilter}
                                    onChange={(e) => setTypeFilter(e.target.value)}
                                    aria-label="Filter jenis surat"
                                >
                                    <option value="">Semua Jenis Surat</option>
                                    <option value="aktif_belajar">Surat Keterangan Aktif Belajar</option>
                                    <option value="mutasi_pindah">Surat Keterangan Mutasi / Pindah</option>
                                    <option value="tugas_tutor">Surat Tugas Pendidik / Tutor</option>
                                    <option value="undangan_resmi">Surat Undangan Resmi</option>
                                    <option value="keterangan_lulus">Surat Keterangan Kelulusan</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={statusFilter}
                                    onChange={(e) => setStatusFilter(e.target.value)}
                                    aria-label="Filter status surat"
                                >
                                    <option value="">Semua Status</option>
                                    <option value="terbit">Terbit</option>
                                    <option value="dicabut">Dicabut</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2 flex gap-2">
                                <Button type="submit" variant="secondary" className="w-full">
                                    Terapkan
                                </Button>
                            </div>
                        </form>

                        {letters.data.length === 0 ? (
                            <EmptyState
                                title="Belum ada surat resmi sesuai filter"
                                description="Terbitkan surat resmi baru menggunakan tombol di kanan atas atau ubah kriteria pencarian."
                            />
                        ) : (
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Tabel arsip surat resmi PKBM"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[820px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                        <tr>
                                            <th scope="col" className="px-3 py-2.5">Nomor &amp; Tanggal</th>
                                            <th scope="col" className="px-3 py-2.5">Jenis &amp; Perihal</th>
                                            <th scope="col" className="px-3 py-2.5">Penerima</th>
                                            <th scope="col" className="px-3 py-2.5">Kode QR &amp; Status</th>
                                            <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {letters.data.map((letter) => (
                                            <tr key={letter.id} className="hover:bg-slate-50/70">
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                        {letter.letter_number}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {formatTanggal(letter.issued_date)}
                                                    </p>
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <Badge tone="neutral">{labelJenisSurat(letter.letter_type)}</Badge>
                                                    <p className="mt-1 font-semibold text-slate-900">{letter.subject}</p>
                                                    {letter.purpose && (
                                                        <p className="text-xs text-slate-500">Keperluan: {letter.purpose}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-medium text-slate-900">{letter.recipient_name}</p>
                                                    {letter.recipient_subtitle && (
                                                        <p className="text-xs text-slate-500">{letter.recipient_subtitle}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top space-y-1">
                                                    <div>
                                                        <Badge tone={letter.status === 'terbit' ? 'success' : 'danger'}>
                                                            {letter.status === 'terbit' ? 'Terbit Sah' : 'Dicabut'}
                                                        </Badge>
                                                    </div>
                                                    {letter.verification_code && letter.verification_url && (
                                                        <a
                                                            href={letter.verification_url}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="inline-flex items-center gap-1 font-mono text-[11px] font-semibold text-[#14533D] hover:underline"
                                                        >
                                                            <QrCode className="h-3 w-3" aria-hidden="true" />
                                                            {letter.verification_code}
                                                        </a>
                                                    )}
                                                    {letter.revoked_reason && (
                                                        <p className="text-[11px] text-red-700">Alasan: {letter.revoked_reason}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top text-right">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Button asChild variant="outline" size="sm">
                                                            <a href={letter.pdf_url} target="_blank" rel="noreferrer">
                                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                PDF
                                                            </a>
                                                        </Button>
                                                        {canManage && letter.status === 'terbit' && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                className="text-red-700 hover:bg-red-50 hover:text-red-800"
                                                                onClick={() => {
                                                                    revokeForm.reset();
                                                                    revokeForm.clearErrors();
                                                                    setRevokeTarget(letter);
                                                                }}
                                                            >
                                                                <Ban className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Cabut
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

                        <PaginationNav data={letters} />
                    </Card>
                ) : (
                    <Card className="p-5 space-y-4">
                        {letterRequests.data.length === 0 ? (
                            <EmptyState
                                title="Belum ada pengajuan surat mandiri"
                                description="Pengajuan surat yang dikirim oleh Warga Belajar atau Wali melalui portal /belajar akan muncul di sini."
                            />
                        ) : (
                            <div
                                tabIndex={0}
                                role="region"
                                aria-label="Tabel antrean pengajuan surat mandiri Warga Belajar"
                                className="table-scroll-region"
                            >
                                <table className="w-full min-w-[820px] text-left text-sm">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                        <tr>
                                            <th scope="col" className="px-3 py-2.5">Kode &amp; Tanggal</th>
                                            <th scope="col" className="px-3 py-2.5">Warga Belajar</th>
                                            <th scope="col" className="px-3 py-2.5">Jenis &amp; Keperluan</th>
                                            <th scope="col" className="px-3 py-2.5">Status</th>
                                            <th scope="col" className="px-3 py-2.5 text-right">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {letterRequests.data.map((req) => (
                                            <tr key={req.id} className="hover:bg-slate-50/70">
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-mono text-xs font-bold text-slate-900 tabular-nums">
                                                        {req.request_code}
                                                    </p>
                                                    <p className="text-xs text-slate-500">
                                                        {formatTanggal(req.created_at, true)}
                                                    </p>
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-semibold text-slate-900">{req.student_name}</p>
                                                    <p className="text-xs text-slate-500">
                                                        NIS {req.student_nis} &bull; {req.program_name}
                                                    </p>
                                                    <p className="text-[11px] text-slate-400">Diajukan oleh: {req.requester_name}</p>
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <Badge tone="primary">{labelJenisSurat(req.letter_type)}</Badge>
                                                    <p className="mt-1 text-slate-800">{req.purpose}</p>
                                                    {req.destination_institution && (
                                                        <p className="text-xs text-slate-500">Tujuan: {req.destination_institution}</p>
                                                    )}
                                                    {req.notes && <p className="text-xs text-slate-500">Catatan: {req.notes}</p>}
                                                </td>
                                                <td className="px-3 py-3 align-top space-y-1">
                                                    <Badge tone={toneStatusPengajuanSurat(req.status)}>
                                                        {labelStatusPengajuanSurat(req.status)}
                                                    </Badge>
                                                    {req.official_letter_number && (
                                                        <p className="font-mono text-[11px] font-semibold text-[#14533D]">
                                                            {req.official_letter_number}
                                                        </p>
                                                    )}
                                                    {req.review_notes && (
                                                        <p className="text-[11px] text-slate-600">Catatan TU: {req.review_notes}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top text-right">
                                                    {req.status === 'diajukan' && canManage ? (
                                                        <div className="inline-flex items-center gap-1.5">
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                onClick={() => openReviewModal(req, 'disetujui')}
                                                            >
                                                                <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Setujui &amp; Terbitkan
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => openReviewModal(req, 'ditolak')}
                                                            >
                                                                <XCircle className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Tolak
                                                            </Button>
                                                        </div>
                                                    ) : req.official_letter_pdf_url ? (
                                                        <Button asChild variant="outline" size="sm">
                                                            <a href={req.official_letter_pdf_url} target="_blank" rel="noreferrer">
                                                                <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Cetak PDF
                                                            </a>
                                                        </Button>
                                                    ) : (
                                                        <span className="text-xs text-slate-400">Selesai</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <PaginationNav data={letterRequests} />
                    </Card>
                )}
            </div>

            {/* Modal Terbitkan Surat Resmi */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent
                    title="Terbitkan Surat Resmi PKBM"
                    description="Nomor surat berformat arsip lembaga dan kode QR verifikasi publik akan dibuat otomatis saat disimpan."
                >
                    <form onSubmit={submitIssue} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="letter_type" required>
                                    Jenis Surat Resmi
                                </FieldLabel>
                                <SelectNative
                                    id="letter_type"
                                    value={issueForm.data.letter_type}
                                    onChange={(e) => handleLetterTypeChange(e.target.value)}
                                >
                                    <option value="aktif_belajar">Surat Keterangan Aktif Belajar</option>
                                    <option value="mutasi_pindah">Surat Keterangan Mutasi / Pindah</option>
                                    <option value="tugas_tutor">Surat Tugas Pendidik / Tutor</option>
                                    <option value="undangan_resmi">Surat Undangan Resmi PKBM</option>
                                    <option value="keterangan_lulus">Surat Keterangan Kelulusan / Pengantar SKL</option>
                                </SelectNative>
                                <FieldError message={issueForm.errors.letter_type} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="issued_date" required>
                                    Tanggal Terbit
                                </FieldLabel>
                                <Input
                                    id="issued_date"
                                    type="date"
                                    value={issueForm.data.issued_date}
                                    onChange={(e) => issueForm.setData('issued_date', e.target.value)}
                                />
                                <FieldError message={issueForm.errors.issued_date} />
                            </div>
                        </div>

                        {isStudentLetter && (
                            <div>
                                <FieldLabel htmlFor="recipient_student_id" required>
                                    Warga Belajar Penerima
                                </FieldLabel>
                                <SelectNative
                                    id="recipient_student_id"
                                    value={issueForm.data.recipient_student_id}
                                    onChange={(e) => issueForm.setData('recipient_student_id', e.target.value)}
                                >
                                    <option value="">-- Pilih Warga Belajar --</option>
                                    {students.map((st) => (
                                        <option key={st.id} value={st.id}>
                                            {st.nis_local} — {st.full_name} ({st.program_name}, {st.status})
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={issueForm.errors.recipient_student_id} />
                            </div>
                        )}

                        {isTutorLetter && (
                            <div>
                                <FieldLabel htmlFor="recipient_tutor_id" required>
                                    Pendidik / Tutor yang Ditugaskan
                                </FieldLabel>
                                <SelectNative
                                    id="recipient_tutor_id"
                                    value={issueForm.data.recipient_tutor_id}
                                    onChange={(e) => issueForm.setData('recipient_tutor_id', e.target.value)}
                                >
                                    <option value="">-- Pilih Pendidik / Tutor --</option>
                                    {tutors.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.employee_number} — {t.display_name} ({t.specialization})
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={issueForm.errors.recipient_tutor_id} />
                            </div>
                        )}

                        {isInvitation && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="recipient_name" required>
                                        Penerima Undangan
                                    </FieldLabel>
                                    <Input
                                        id="recipient_name"
                                        value={issueForm.data.recipient_name}
                                        onChange={(e) => issueForm.setData('recipient_name', e.target.value)}
                                        placeholder="Contoh: Bapak/Ibu Orang Tua / Wali Warga Belajar"
                                    />
                                    <FieldError message={issueForm.errors.recipient_name} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="recipient_subtitle">Keterangan Penerima</FieldLabel>
                                    <Input
                                        id="recipient_subtitle"
                                        value={issueForm.data.recipient_subtitle}
                                        onChange={(e) => issueForm.setData('recipient_subtitle', e.target.value)}
                                        placeholder="Contoh: Rombel Paket B & C"
                                    />
                                </div>
                            </div>
                        )}

                        <div>
                            <FieldLabel htmlFor="subject" required>
                                Perihal Surat
                            </FieldLabel>
                            <Input
                                id="subject"
                                value={issueForm.data.subject}
                                onChange={(e) => issueForm.setData('subject', e.target.value)}
                            />
                            <FieldError message={issueForm.errors.subject} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="purpose">Keperluan / Tujuan</FieldLabel>
                                <Input
                                    id="purpose"
                                    value={issueForm.data.purpose}
                                    onChange={(e) => issueForm.setData('purpose', e.target.value)}
                                    placeholder="Contoh: Persyaratan pendaftaran beasiswa / PIP"
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="destination_institution">Instansi / Satuan Tujuan</FieldLabel>
                                <Input
                                    id="destination_institution"
                                    value={issueForm.data.destination_institution}
                                    onChange={(e) => issueForm.setData('destination_institution', e.target.value)}
                                    placeholder="Opsional (untuk mutasi/tujuan eksternal)"
                                />
                            </div>
                        </div>

                        {(isInvitation || isTutorLetter) && (
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <FieldLabel htmlFor="event_or_effective_date">Tanggal Acara / Efektif</FieldLabel>
                                    <Input
                                        id="event_or_effective_date"
                                        type="date"
                                        value={issueForm.data.event_or_effective_date}
                                        onChange={(e) => issueForm.setData('event_or_effective_date', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="event_time_or_duration">Waktu / Durasi</FieldLabel>
                                    <Input
                                        id="event_time_or_duration"
                                        value={issueForm.data.event_time_or_duration}
                                        onChange={(e) => issueForm.setData('event_time_or_duration', e.target.value)}
                                        placeholder="09.00 – 11.30 WIB"
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="event_location">Tempat / Lokasi</FieldLabel>
                                    <Input
                                        id="event_location"
                                        value={issueForm.data.event_location}
                                        onChange={(e) => issueForm.setData('event_location', e.target.value)}
                                        placeholder="Aula PKBM Karsa Belajar"
                                    />
                                </div>
                            </div>
                        )}

                        <div>
                            <FieldLabel htmlFor="body_notes">Rincian Tambahan Isi Surat</FieldLabel>
                            <Textarea
                                id="body_notes"
                                rows={3}
                                value={issueForm.data.body_notes}
                                onChange={(e) => issueForm.setData('body_notes', e.target.value)}
                                placeholder="Keterangan tambahan yang akan dicantumkan pada badan surat PDF..."
                            />
                        </div>

                        <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={issueForm.processing}>
                                {issueForm.processing ? 'Menerbitkan...' : 'Terbitkan Surat & QR'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Verifikasi Pengajuan WB */}
            <Dialog open={reviewTarget !== null} onOpenChange={(open) => !open && setReviewTarget(null)}>
                <DialogContent
                    title="Proses Pengajuan Surat Warga Belajar"
                    description={
                        reviewTarget
                            ? `${reviewTarget.request_code} — ${reviewTarget.student_name} (${labelJenisSurat(reviewTarget.letter_type)})`
                            : undefined
                    }
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={submitReview} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="review_decision" required>
                                Keputusan Verifikasi
                            </FieldLabel>
                            <SelectNative
                                id="review_decision"
                                value={reviewForm.data.decision}
                                onChange={(e) =>
                                    reviewForm.setData('decision', e.target.value as 'disetujui' | 'ditolak')
                                }
                            >
                                <option value="disetujui">Setujui &amp; Terbitkan Surat Resmi Otomatis</option>
                                <option value="ditolak">Tolak Pengajuan Surat</option>
                            </SelectNative>
                            <FieldError message={reviewForm.errors.decision} />
                        </div>

                        <div>
                            <FieldLabel htmlFor="review_notes">Catatan untuk Warga Belajar / Wali</FieldLabel>
                            <Textarea
                                id="review_notes"
                                rows={3}
                                value={reviewForm.data.review_notes}
                                onChange={(e) => reviewForm.setData('review_notes', e.target.value)}
                                placeholder="Tuliskan informasi pengambilan surat fisik atau alasan jika ditolak..."
                            />
                            <FieldError message={reviewForm.errors.review_notes} />
                        </div>

                        <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setReviewTarget(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant={reviewForm.data.decision === 'ditolak' ? 'danger' : 'primary'}
                                disabled={reviewForm.processing}
                            >
                                {reviewForm.processing ? 'Memproses...' : 'Simpan Keputusan'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Cabut Surat Resmi */}
            <Dialog open={revokeTarget !== null} onOpenChange={(open) => !open && setRevokeTarget(null)}>
                <DialogContent
                    title="Cabut Keabsahan Surat Resmi?"
                    description={
                        revokeTarget
                            ? `Surat ${revokeTarget.letter_number} atas nama ${revokeTarget.recipient_name} akan ditandai Dicabut pada halaman verifikasi QR publik.`
                            : undefined
                    }
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={submitRevoke} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="revoked_reason" required>
                                Alasan Pencabutan Surat
                            </FieldLabel>
                            <Textarea
                                id="revoked_reason"
                                rows={3}
                                value={revokeForm.data.revoked_reason}
                                onChange={(e) => revokeForm.setData('revoked_reason', e.target.value)}
                                placeholder="Contoh: Terdapat perbaikan penulisan data tujuan, diganti dengan nomor surat baru."
                            />
                            <FieldError message={revokeForm.errors.revoked_reason} />
                        </div>

                        <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setRevokeTarget(null)}
                            >
                                Batal &amp; Pertahankan
                            </Button>
                            <Button type="submit" variant="danger" disabled={revokeForm.processing}>
                                {revokeForm.processing ? 'Mencabut...' : 'Ya, Cabut Surat'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
