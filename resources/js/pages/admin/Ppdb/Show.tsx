import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Download,
    Eye,
    FileCheck2,
    Lock,
    UserCheck,
} from 'lucide-react';
import { useState } from 'react';
import {
    type PreviewablePrivateDoc,
    PrivateDocPreviewModal,
} from '@/components/common/PrivateDocPreviewModal';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    formatUkuranBerkas,
    labelJalurPendaftar,
    labelKategoriDokumen,
    labelKondisiEkonomi,
    labelModusBelajar,
    labelStatusPpdb,
    labelVerifikasiDokumen,
    toneStatusPpdb,
} from '@/lib/utils';

interface ApplicationDoc extends PreviewablePrivateDoc {
    verification_status: string;
    verification_notes: string;
}

interface PpdbShowProps {
    application: {
        id: number;
        registration_number: string;
        entry_channel: string;
        applicant_type: string;
        status: string;
        wave_name: string;
        program_name: string;
        equivalency_label: string;
        target_program_level_id: number | null;
        target_level_name: string | null;
        assigned_program_level_id: number | null;
        assigned_level_name: string | null;
        assigned_study_group_id: number | null;
        assigned_study_group_name: string | null;
        converted_student_id: number | null;
        converted_nis_local: string | null;
        full_name: string;
        nik: string | null;
        kk_number: string | null;
        nisn: string | null;
        gender: string;
        birth_place: string;
        birth_date: string;
        religion: string;
        marital_status: string;
        occupation: string | null;
        phone: string;
        email: string | null;
        address: string;
        rt_rw: string | null;
        village: string | null;
        district: string | null;
        city: string;
        province: string;
        postal_code: string | null;
        previous_school_name: string | null;
        previous_school_npsn: string | null;
        last_education_completed: string | null;
        leave_year: number | null;
        drop_out_reason: string | null;
        preferred_learning_mode: string;
        father_name: string | null;
        mother_name: string | null;
        guardian_name: string;
        guardian_relationship: string;
        guardian_phone: string;
        guardian_occupation: string | null;
        economic_condition: string;
        revision_notes: string;
        rejection_reason: string;
        verifier_name: string | null;
        verified_at: string | null;
        created_at: string | null;
        documents: ApplicationDoc[];
    };
    levels: Array<{ id: number; code: string; name: string; phase_code: string }>;
    studyGroups: Array<{
        id: number;
        code: string;
        name: string;
        program_level_id: number;
        capacity: number;
        active_students_count: number;
    }>;
    canVerify: boolean;
    canConvert: boolean;
}

export default function AdminPpdbShow({
    application,
    levels,
    studyGroups,
    canVerify,
    canConvert,
}: PpdbShowProps) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [createPortalAccount, setCreatePortalAccount] = useState(true);
    const [converting, setConverting] = useState(false);

    const verifyForm = useForm({
        status: application.status === 'dikonversi_wb' ? 'diterima' : application.status,
        revision_notes: application.revision_notes || '',
        rejection_reason: application.rejection_reason || '',
        assigned_program_level_id: String(
            application.assigned_program_level_id ?? application.target_program_level_id ?? levels[0]?.id ?? '',
        ),
        assigned_study_group_id: String(application.assigned_study_group_id ?? ''),
        document_reviews: application.documents.map((doc) => ({
            id: doc.id,
            verification_status: doc.verification_status,
            verification_notes: doc.verification_notes || '',
        })),
    });

    const handleVerify = (e: React.FormEvent): void => {
        e.preventDefault();
        verifyForm.post(`/admin/ppdb/${application.id}/verifikasi`, { preserveScroll: true });
    };

    const handleConvert = (): void => {
        setConverting(true);
        router.post(
            `/admin/ppdb/${application.id}/konversi`,
            { create_portal_account: createPortalAccount },
            { onFinish: () => setConverting(false) },
        );
    };

    const updateDocReview = (docId: number, patch: { verification_status?: string; verification_notes?: string }): void => {
        verifyForm.setData(
            'document_reviews',
            verifyForm.data.document_reviews.map((item) =>
                item.id === docId ? { ...item, ...patch } : item,
            ),
        );
    };

    return (
        <AdminLayout>
            <SeoHead title={`Verifikasi PPDB ${application.registration_number}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/ppdb"
                            className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                        >
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            Kembali ke Antrean PPDB
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-2.5">
                            <h1 className="text-2xl font-bold text-slate-900">{application.full_name}</h1>
                            <Badge tone={toneStatusPpdb(application.status)}>
                                {labelStatusPpdb(application.status)}
                            </Badge>
                        </div>
                        <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                            {application.registration_number} &bull; {application.wave_name} &bull;{' '}
                            {application.program_name}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={`/admin/ppdb/${application.id}/bukti-pdf`}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Download className="h-4 w-4" aria-hidden="true" />
                                Cetak Bukti PDF
                            </a>
                        </Button>
                        {application.converted_student_id && (
                            <Button asChild variant="primary" size="sm">
                                <Link href={`/admin/warga-belajar/${application.converted_student_id}`}>
                                    <UserCheck className="h-4 w-4" aria-hidden="true" />
                                    Buka Buku Induk ({application.converted_nis_local})
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {/* Conversion CTA Banner */}
                {application.status === 'diterima' && canConvert && !application.converted_student_id && (
                    <Card className="border-emerald-300 bg-emerald-50/70 p-5">
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <p className="flex items-center gap-2 text-sm font-bold text-emerald-950">
                                    <CheckCircle2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Pendaftar Siap Dikonversi ke Buku Induk Warga Belajar
                                </p>
                                <p className="mt-1 text-xs text-emerald-900">
                                    Konversi otomatis menerbitkan NIS Lokal, memindahkan kepemilikan arsip dokumen privat,
                                    mencatat riwayat status masuk, serta menempatkan WB pada Rombel terpilih.
                                </p>
                                <label className="mt-2 inline-flex items-center gap-2 text-xs font-medium text-emerald-950">
                                    <input
                                        type="checkbox"
                                        checked={createPortalAccount}
                                        onChange={(e) => setCreatePortalAccount(e.target.checked)}
                                        className="h-4 w-4 rounded border-emerald-400 text-[#14533D]"
                                    />
                                    Sekaligus buatkan akun login Portal Warga Belajar (/belajar) dengan kata sandi tanggal lahir (DDMMYYYY)
                                </label>
                            </div>
                            <Button
                                type="button"
                                variant="primary"
                                disabled={converting}
                                onClick={handleConvert}
                            >
                                <UserCheck className="h-4 w-4" aria-hidden="true" />
                                {converting ? 'Mengonversi...' : 'Konversi ke Buku Induk WB'}
                            </Button>
                        </div>
                    </Card>
                )}

                <div className="grid gap-6 lg:grid-cols-12">
                    {/* Left: Biodata & Documents */}
                    <div className="space-y-6 lg:col-span-7">
                        <Card className="p-6">
                            <h2 className="text-base font-bold text-slate-900">Identitas &amp; Domisili Calon WB</h2>
                            <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-xs text-slate-500">NIK</dt>
                                    <dd className="font-mono font-semibold text-slate-900">{application.nik || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Nomor KK</dt>
                                    <dd className="font-mono font-semibold text-slate-900">{application.kk_number || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">NISN</dt>
                                    <dd className="font-mono text-slate-900">{application.nisn || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Tempat, Tanggal Lahir</dt>
                                    <dd className="text-slate-900">
                                        {application.birth_place}, {formatTanggal(application.birth_date)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Jenis Kelamin / Agama</dt>
                                    <dd className="text-slate-900">
                                        {application.gender === 'L' ? 'Laki-laki' : 'Perempuan'} &bull; {application.religion}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Kontak Calon WB</dt>
                                    <dd className="text-slate-900">
                                        {application.phone}
                                        {application.email ? ` • ${application.email}` : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Jalur &amp; Modus Belajar</dt>
                                    <dd className="text-slate-900">
                                        {labelJalurPendaftar(application.applicant_type)} &bull;{' '}
                                        {labelModusBelajar(application.preferred_learning_mode)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Kondisi Sosial / Beasiswa</dt>
                                    <dd className="font-medium text-[#B85D19]">
                                        {labelKondisiEkonomi(application.economic_condition)}
                                    </dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-xs text-slate-500">Alamat Lengkap</dt>
                                    <dd className="text-slate-900">
                                        {application.address}
                                        {application.village ? `, Kel. ${application.village}` : ''}
                                        {application.district ? `, Kec. ${application.district}` : ''}, {application.city},{' '}
                                        {application.province}
                                    </dd>
                                </div>
                            </dl>
                        </Card>

                        <Card className="p-6">
                            <h2 className="text-base font-bold text-slate-900">Riwayat Pendidikan &amp; Wali</h2>
                            <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-xs text-slate-500">Sekolah Asal</dt>
                                    <dd className="text-slate-900">
                                        {application.previous_school_name || '-'}
                                        {application.previous_school_npsn ? ` (NPSN ${application.previous_school_npsn})` : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Pendidikan Terakhir</dt>
                                    <dd className="text-slate-900">
                                        {application.last_education_completed || '-'}
                                        {application.leave_year ? ` (${application.leave_year})` : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Nama Orang Tua / Wali</dt>
                                    <dd className="font-semibold text-slate-900">
                                        {application.guardian_name} ({application.guardian_relationship})
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-slate-500">Kontak &amp; Pekerjaan Wali</dt>
                                    <dd className="text-slate-900">
                                        {application.guardian_phone}
                                        {application.guardian_occupation ? ` • ${application.guardian_occupation}` : ''}
                                    </dd>
                                </div>
                            </dl>
                        </Card>

                        {/* Private Documents List */}
                        <Card className="p-6">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                    <FileCheck2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Berkas Persyaratan (Penyimpanan Privat)
                                </h2>
                                <Badge tone="primary">
                                    <Lock className="h-3 w-3" aria-hidden="true" />
                                    Signed URL
                                </Badge>
                            </div>

                            <div className="mt-4 space-y-3">
                                {application.documents.length === 0 ? (
                                    <p className="text-sm text-slate-500">
                                        Belum ada berkas persyaratan yang diunggah.
                                    </p>
                                ) : (
                                    application.documents.map((doc) => {
                                        const review = verifyForm.data.document_reviews.find((r) => r.id === doc.id);

                                        return (
                                            <div key={doc.id} className="rounded-lg border border-slate-200 p-4 space-y-3">
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <p className="text-sm font-bold text-slate-900">
                                                            {labelKategoriDokumen(doc.category)}
                                                        </p>
                                                        <p className="font-mono text-xs text-slate-500">
                                                            {doc.original_name} ({formatUkuranBerkas(doc.size_bytes)})
                                                        </p>
                                                    </div>
                                                    <div className="flex items-center gap-2">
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
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setPreviewDoc(doc)}
                                                        >
                                                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Pratinjau
                                                        </Button>
                                                    </div>
                                                </div>

                                                {canVerify && application.status !== 'dikonversi_wb' && review && (
                                                    <div className="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-12">
                                                        <div className="sm:col-span-4">
                                                            <SelectNative
                                                                aria-label={`Status berkas ${labelKategoriDokumen(doc.category)}`}
                                                                value={review.verification_status}
                                                                onChange={(e) =>
                                                                    updateDocReview(doc.id, {
                                                                        verification_status: e.target.value,
                                                                    })
                                                                }
                                                            >
                                                                <option value="menunggu">Menunggu</option>
                                                                <option value="valid">Valid</option>
                                                                <option value="perlu_revisi">Perlu Revisi</option>
                                                            </SelectNative>
                                                        </div>
                                                        <div className="sm:col-span-8">
                                                            <Input
                                                                aria-label={`Catatan berkas ${labelKategoriDokumen(doc.category)}`}
                                                                value={review.verification_notes}
                                                                onChange={(e) =>
                                                                    updateDocReview(doc.id, {
                                                                        verification_notes: e.target.value,
                                                                    })
                                                                }
                                                                placeholder="Catatan khusus berkas (mis. foto buram/terpotong)..."
                                                            />
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })
                                )}
                            </div>
                        </Card>
                    </div>

                    {/* Right: Verification Decision Form */}
                    <div className="lg:col-span-5">
                        <Card className="sticky top-20 p-6">
                            <h2 className="text-base font-bold text-slate-900">Keputusan Verifikasi &amp; Penempatan</h2>
                            {application.verifier_name && (
                                <p className="mt-1 text-xs text-slate-500">
                                    Terakhir diperiksa oleh {application.verifier_name} pada{' '}
                                    {formatTanggal(application.verified_at, true)}
                                </p>
                            )}

                            {application.status === 'dikonversi_wb' ? (
                                <div className="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                                    Pendaftar ini telah dikonversi menjadi Warga Belajar aktif dengan NIS Lokal{' '}
                                    <strong className="font-mono">{application.converted_nis_local}</strong>. Pengelolaan
                                    data selanjutnya dilakukan di menu Buku Induk Warga Belajar.
                                </div>
                            ) : canVerify ? (
                                <form onSubmit={handleVerify} className="mt-4 space-y-4">
                                    <div>
                                        <FieldLabel htmlFor="ver-status" required>
                                            Keputusan Status Pendaftaran
                                        </FieldLabel>
                                        <SelectNative
                                            id="ver-status"
                                            value={verifyForm.data.status}
                                            onChange={(e) => verifyForm.setData('status', e.target.value)}
                                        >
                                            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                                            <option value="perlu_revisi">Perlu Revisi Berkas</option>
                                            <option value="diterima">Diterima</option>
                                            <option value="ditolak">Ditolak</option>
                                        </SelectNative>
                                        <FieldError message={verifyForm.errors.status} />
                                    </div>

                                    <div>
                                        <FieldLabel htmlFor="ver-level">Penempatan Tingkatan / Fase</FieldLabel>
                                        <SelectNative
                                            id="ver-level"
                                            value={verifyForm.data.assigned_program_level_id}
                                            onChange={(e) => verifyForm.setData('assigned_program_level_id', e.target.value)}
                                        >
                                            <option value="">-- Pilih Tingkatan / Fase --</option>
                                            {levels.map((lvl) => (
                                                <option key={lvl.id} value={lvl.id}>
                                                    {lvl.name}
                                                </option>
                                            ))}
                                        </SelectNative>
                                        <FieldError message={verifyForm.errors.assigned_program_level_id} />
                                    </div>

                                    <div>
                                        <FieldLabel htmlFor="ver-rombel">Penempatan Rombongan Belajar (Rombel)</FieldLabel>
                                        <SelectNative
                                            id="ver-rombel"
                                            value={verifyForm.data.assigned_study_group_id}
                                            onChange={(e) => verifyForm.setData('assigned_study_group_id', e.target.value)}
                                        >
                                            <option value="">-- Belum Ditempatkan --</option>
                                            {studyGroups.map((group) => (
                                                <option key={group.id} value={group.id}>
                                                    {group.name} ({group.active_students_count}/{group.capacity} WB)
                                                </option>
                                            ))}
                                        </SelectNative>
                                        <FieldError message={verifyForm.errors.assigned_study_group_id} />
                                    </div>

                                    {verifyForm.data.status === 'perlu_revisi' && (
                                        <div>
                                            <FieldLabel htmlFor="ver-rev-notes" required>
                                                Catatan Revisi (Tampil di Halaman Cek Status Publik)
                                            </FieldLabel>
                                            <Textarea
                                                id="ver-rev-notes"
                                                value={verifyForm.data.revision_notes}
                                                onChange={(e) => verifyForm.setData('revision_notes', e.target.value)}
                                                placeholder="Sebutkan berkas yang harus diunggah ulang oleh pendaftar..."
                                                required
                                            />
                                            <FieldError message={verifyForm.errors.revision_notes} />
                                        </div>
                                    )}

                                    {verifyForm.data.status === 'ditolak' && (
                                        <div>
                                            <FieldLabel htmlFor="ver-rej-notes" required>
                                                Alasan Penolakan
                                            </FieldLabel>
                                            <Textarea
                                                id="ver-rej-notes"
                                                value={verifyForm.data.rejection_reason}
                                                onChange={(e) => verifyForm.setData('rejection_reason', e.target.value)}
                                                placeholder="Tuliskan alasan objektif penolakan..."
                                                required
                                            />
                                            <FieldError message={verifyForm.errors.rejection_reason} />
                                        </div>
                                    )}

                                    <Button type="submit" variant="primary" className="w-full" disabled={verifyForm.processing}>
                                        {verifyForm.processing ? 'Menyimpan Keputusan...' : 'Simpan Keputusan Verifikasi'}
                                    </Button>
                                </form>
                            ) : (
                                <p className="mt-4 text-sm text-slate-500">
                                    Akun Anda memiliki akses baca saja untuk data verifikasi PPDB.
                                </p>
                            )}
                        </Card>
                    </div>
                </div>
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </AdminLayout>
    );
}
