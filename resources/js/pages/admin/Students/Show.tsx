import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Eye,
    FileUp,
    History,
    KeyRound,
    Plus,
    RefreshCw,
    Save,
    Trash2,
    Users,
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
    labelKategoriDokumen,
    labelStatusWb,
    toneStatusWb,
} from '@/lib/utils';

interface StudentShowProps {
    student: {
        id: number;
        nis_local: string;
        nisn: string;
        nik: string;
        kk_number: string;
        full_name: string;
        gender: string;
        birth_place: string;
        birth_date: string;
        religion: string;
        marital_status: string;
        occupation: string;
        phone: string;
        email: string;
        address: string;
        village: string;
        district: string;
        city: string;
        province: string;
        postal_code: string;
        education_program_id: number;
        program_name: string;
        current_program_level_id: number;
        level_name: string;
        current_study_group_id: number | null;
        study_group_name: string | null;
        homeroom_tutor_name: string | null;
        academic_year_name: string;
        entry_date: string;
        entry_type: string;
        preferred_learning_mode: string;
        dapodik_sync_status: string;
        status: string;
        graduation_date: string | null;
        diploma_serial_number: string | null;
        portal_account: {
            username: string;
            email: string | null;
            is_active: boolean;
            last_login_at: string | null;
        } | null;
        guardians: Array<{
            id: number;
            relationship: string;
            full_name: string;
            nik: string | null;
            phone: string | null;
            occupation: string | null;
            is_primary_contact: boolean;
            portal_username: string | null;
        }>;
        documents: Array<PreviewablePrivateDoc & { verification_status: string }>;
        status_histories: Array<{
            id: number;
            previous_status: string | null;
            new_status: string;
            from_study_group_name: string | null;
            to_study_group_name: string | null;
            effective_date: string;
            reference_number: string | null;
            reason: string;
            recorder_name: string;
        }>;
    };
    levels: Array<{ id: number; name: string }>;
    studyGroups: Array<{ id: number; name: string; code: string }>;
    canManage: boolean;
    canMutateStatus: boolean;
    canViewSensitiveNik: boolean;
}

export default function AdminStudentsShow({
    student,
    levels,
    studyGroups,
    canManage,
    canMutateStatus,
    canViewSensitiveNik,
}: StudentShowProps) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [syncingPortal, setSyncingPortal] = useState(false);

    const editForm = useForm({
        full_name: student.full_name,
        nik: student.nik,
        kk_number: student.kk_number,
        nisn: student.nisn,
        gender: student.gender,
        birth_place: student.birth_place,
        birth_date: student.birth_date,
        religion: student.religion,
        marital_status: student.marital_status,
        occupation: student.occupation,
        phone: student.phone,
        email: student.email,
        address: student.address,
        village: student.village,
        district: student.district,
        city: student.city,
        province: student.province,
        postal_code: student.postal_code,
        current_program_level_id: String(student.current_program_level_id),
        preferred_learning_mode: student.preferred_learning_mode,
        dapodik_sync_status: student.dapodik_sync_status,
    });

    const mutateForm = useForm({
        new_status: student.status,
        to_study_group_id: String(student.current_study_group_id ?? ''),
        effective_date: new Date().toISOString().slice(0, 10),
        reference_number: '',
        reason: '',
        graduation_date: student.graduation_date ?? '',
        diploma_serial_number: student.diploma_serial_number ?? '',
    });

    const guardianForm = useForm({
        relationship: 'ayah',
        full_name: '',
        nik: '',
        phone: '',
        occupation: '',
        is_primary_contact: false,
    });

    const docForm = useForm<{ category: string; document_file: File | null }>({
        category: 'kk',
        document_file: null,
    });

    const handleSaveBiodata = (e: React.FormEvent): void => {
        e.preventDefault();
        editForm.put(`/admin/warga-belajar/${student.id}`, { preserveScroll: true });
    };

    const handleMutate = (e: React.FormEvent): void => {
        e.preventDefault();
        mutateForm.post(`/admin/warga-belajar/${student.id}/mutasi`, {
            preserveScroll: true,
            onSuccess: () => mutateForm.setData('reason', ''),
        });
    };

    const handleAddGuardian = (e: React.FormEvent): void => {
        e.preventDefault();
        guardianForm.post(`/admin/warga-belajar/${student.id}/wali`, {
            preserveScroll: true,
            onSuccess: () => guardianForm.reset(),
        });
    };

    const handleUploadDoc = (e: React.FormEvent): void => {
        e.preventDefault();
        docForm.post(`/admin/warga-belajar/${student.id}/dokumen`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => docForm.reset('document_file'),
        });
    };

    const handleSyncPortal = (): void => {
        setSyncingPortal(true);
        router.post(
            `/admin/warga-belajar/${student.id}/akun-portal`,
            {},
            { preserveScroll: true, onFinish: () => setSyncingPortal(false) },
        );
    };

    return (
        <AdminLayout>
            <SeoHead title={`Buku Induk — ${student.full_name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/warga-belajar"
                            className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                        >
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            Kembali ke Buku Induk Warga Belajar
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-2.5">
                            <h1 className="text-2xl font-bold text-slate-900">{student.full_name}</h1>
                            <Badge tone={toneStatusWb(student.status)}>{labelStatusWb(student.status)}</Badge>
                        </div>
                        <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                            NIS {student.nis_local} &bull; {student.program_name} &bull;{' '}
                            {student.study_group_name ? `Rombel ${student.study_group_name}` : 'Belum masuk rombel'}
                            {student.homeroom_tutor_name ? ` (Wali: ${student.homeroom_tutor_name})` : ''}
                        </p>
                    </div>

                    {canManage && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={syncingPortal}
                            onClick={handleSyncPortal}
                        >
                            <KeyRound className="h-4 w-4" aria-hidden="true" />
                            {student.portal_account
                                ? `Reset Sandi Portal (${student.portal_account.username})`
                                : 'Aktifkan Akun Portal WB'}
                        </Button>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-12">
                    {/* Left 7 cols: Biodata, Guardians, Documents */}
                    <div className="space-y-6 lg:col-span-7">
                        <Card className="p-6">
                            <h2 className="text-base font-bold text-slate-900">Biodata Buku Induk &amp; Dapodik</h2>
                            {canManage && canViewSensitiveNik ? (
                                <form onSubmit={handleSaveBiodata} className="mt-4 space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="ed-name" required>Nama Lengkap</FieldLabel>
                                            <Input
                                                id="ed-name"
                                                value={editForm.data.full_name}
                                                onChange={(e) => editForm.setData('full_name', e.target.value)}
                                                required
                                            />
                                            <FieldError message={editForm.errors.full_name} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-nik" required>NIK (16 Digit)</FieldLabel>
                                            <Input
                                                id="ed-nik"
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={16}
                                                value={editForm.data.nik}
                                                onChange={(e) => editForm.setData('nik', e.target.value.replace(/\D/g, ''))}
                                                required
                                            />
                                            <FieldError message={editForm.errors.nik} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-kk">Nomor KK (16 Digit)</FieldLabel>
                                            <Input
                                                id="ed-kk"
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={16}
                                                value={editForm.data.kk_number}
                                                onChange={(e) => editForm.setData('kk_number', e.target.value.replace(/\D/g, ''))}
                                            />
                                            <FieldError message={editForm.errors.kk_number} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-nisn">NISN</FieldLabel>
                                            <Input
                                                id="ed-nisn"
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={10}
                                                value={editForm.data.nisn}
                                                onChange={(e) => editForm.setData('nisn', e.target.value.replace(/\D/g, ''))}
                                            />
                                            <FieldError message={editForm.errors.nisn} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-gender" required>Jenis Kelamin</FieldLabel>
                                            <SelectNative
                                                id="ed-gender"
                                                value={editForm.data.gender}
                                                onChange={(e) => editForm.setData('gender', e.target.value)}
                                            >
                                                <option value="L">Laki-laki</option>
                                                <option value="P">Perempuan</option>
                                            </SelectNative>
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-bplace" required>Tempat Lahir</FieldLabel>
                                            <Input
                                                id="ed-bplace"
                                                value={editForm.data.birth_place}
                                                onChange={(e) => editForm.setData('birth_place', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-bdate" required>Tanggal Lahir</FieldLabel>
                                            <Input
                                                id="ed-bdate"
                                                type="date"
                                                value={editForm.data.birth_date}
                                                onChange={(e) => editForm.setData('birth_date', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-phone">Telepon / WhatsApp</FieldLabel>
                                            <Input
                                                id="ed-phone"
                                                type="tel"
                                                value={editForm.data.phone}
                                                onChange={(e) => editForm.setData('phone', e.target.value)}
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-occ">Pekerjaan</FieldLabel>
                                            <Input
                                                id="ed-occ"
                                                value={editForm.data.occupation}
                                                onChange={(e) => editForm.setData('occupation', e.target.value)}
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-lvl" required>Tingkatan / Fase</FieldLabel>
                                            <SelectNative
                                                id="ed-lvl"
                                                value={editForm.data.current_program_level_id}
                                                onChange={(e) => editForm.setData('current_program_level_id', e.target.value)}
                                            >
                                                {levels.map((lvl) => (
                                                    <option key={lvl.id} value={lvl.id}>
                                                        {lvl.name}
                                                    </option>
                                                ))}
                                            </SelectNative>
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="ed-dapodik" required>Status Kelengkapan Dapodik</FieldLabel>
                                            <SelectNative
                                                id="ed-dapodik"
                                                value={editForm.data.dapodik_sync_status}
                                                onChange={(e) => editForm.setData('dapodik_sync_status', e.target.value)}
                                            >
                                                <option value="lengkap">Lengkap</option>
                                                <option value="belum_lengkap">Belum Lengkap</option>
                                                <option value="perlu_validasi">Perlu Validasi</option>
                                            </SelectNative>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="ed-addr" required>Alamat Domisili</FieldLabel>
                                            <Textarea
                                                id="ed-addr"
                                                value={editForm.data.address}
                                                onChange={(e) => editForm.setData('address', e.target.value)}
                                                required
                                            />
                                        </div>
                                    </div>
                                    <div className="flex justify-end">
                                        <Button type="submit" disabled={editForm.processing}>
                                            <Save className="h-4 w-4" aria-hidden="true" />
                                            {editForm.processing ? 'Menyimpan...' : 'Simpan Biodata'}
                                        </Button>
                                    </div>
                                </form>
                            ) : (
                                <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-xs text-slate-500">NIK (Tersamarkan)</dt>
                                        <dd className="font-mono font-semibold text-slate-900">{student.nik || '-'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-slate-500">NISN</dt>
                                        <dd className="font-mono text-slate-900">{student.nisn || '-'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-slate-500">Tempat, Tanggal Lahir</dt>
                                        <dd className="text-slate-900">
                                            {student.birth_place}, {formatTanggal(student.birth_date)}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-slate-500">Tingkatan / Fase</dt>
                                        <dd className="text-slate-900">{student.level_name}</dd>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <dt className="text-xs text-slate-500">Alamat</dt>
                                        <dd className="text-slate-900">
                                            {student.address}, {student.city}, {student.province}
                                        </dd>
                                    </div>
                                </dl>
                            )}
                        </Card>

                        {/* Guardians */}
                        <Card className="p-6 space-y-4">
                            <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                <Users className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                Data Orang Tua / Wali
                            </h2>
                            <div className="divide-y divide-slate-100">
                                {student.guardians.length === 0 ? (
                                    <p className="py-2 text-sm text-slate-500">Belum ada data orang tua/wali tercatat.</p>
                                ) : (
                                    student.guardians.map((g) => (
                                        <div key={g.id} className="flex items-start justify-between gap-3 py-3 text-sm">
                                            <div>
                                                <p className="font-semibold text-slate-900">
                                                    {g.full_name}{' '}
                                                    <Badge tone="neutral">{g.relationship}</Badge>
                                                    {g.is_primary_contact && (
                                                        <Badge tone="primary" className="ml-1">Kontak Utama</Badge>
                                                    )}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-500">
                                                    {g.phone || '-'} {g.occupation ? `• ${g.occupation}` : ''}
                                                    {g.nik ? ` • NIK ${g.nik}` : ''}
                                                </p>
                                            </div>
                                            {canManage && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Hapus wali ${g.full_name}`}
                                                    onClick={() =>
                                                        router.delete(`/admin/warga-belajar/wali/${g.id}`, {
                                                            preserveScroll: true,
                                                        })
                                                    }
                                                >
                                                    <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </div>

                            {canManage && (
                                <form onSubmit={handleAddGuardian} className="border-t border-slate-200 pt-4 space-y-3">
                                    <p className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Tambah Orang Tua / Wali
                                    </p>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <SelectNative
                                            value={guardianForm.data.relationship}
                                            onChange={(e) => guardianForm.setData('relationship', e.target.value)}
                                            aria-label="Hubungan wali"
                                        >
                                            <option value="ayah">Ayah</option>
                                            <option value="ibu">Ibu</option>
                                            <option value="wali">Wali</option>
                                            <option value="pasangan">Suami / Istri</option>
                                        </SelectNative>
                                        <Input
                                            value={guardianForm.data.full_name}
                                            onChange={(e) => guardianForm.setData('full_name', e.target.value)}
                                            placeholder="Nama lengkap wali"
                                            required
                                        />
                                        <Input
                                            value={guardianForm.data.phone}
                                            onChange={(e) => guardianForm.setData('phone', e.target.value)}
                                            placeholder="No. HP / WA"
                                        />
                                        <Input
                                            value={guardianForm.data.occupation}
                                            onChange={(e) => guardianForm.setData('occupation', e.target.value)}
                                            placeholder="Pekerjaan"
                                        />
                                    </div>
                                    <Button type="submit" variant="outline" size="sm" disabled={guardianForm.processing}>
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        Tambah Wali
                                    </Button>
                                </form>
                            )}
                        </Card>

                        {/* Private Documents */}
                        <Card className="p-6 space-y-4">
                            <h2 className="text-base font-bold text-slate-900">Arsip Dokumen Privat Warga Belajar</h2>
                            <div className="divide-y divide-slate-100">
                                {student.documents.length === 0 ? (
                                    <p className="py-2 text-sm text-slate-500">
                                        Belum ada dokumen persyaratan tersimpan (atau peran Anda tidak memiliki izin melihat berkas sensitif).
                                    </p>
                                ) : (
                                    student.documents.map((doc) => (
                                        <div key={doc.id} className="flex items-center justify-between gap-3 py-3 text-sm">
                                            <div>
                                                <p className="font-semibold text-slate-900">
                                                    {labelKategoriDokumen(doc.category)}
                                                </p>
                                                <p className="font-mono text-xs text-slate-500">
                                                    {doc.original_name} ({formatUkuranBerkas(doc.size_bytes)})
                                                </p>
                                            </div>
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
                                    ))
                                )}
                            </div>

                            {canManage && (
                                <form onSubmit={handleUploadDoc} className="border-t border-slate-200 pt-4 space-y-3">
                                    <p className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Unggah Dokumen Baru (Private Storage)
                                    </p>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <SelectNative
                                            value={docForm.data.category}
                                            onChange={(e) => docForm.setData('category', e.target.value)}
                                            aria-label="Kategori dokumen"
                                        >
                                            <option value="kk">Kartu Keluarga (KK)</option>
                                            <option value="akta_lahir">Akta Kelahiran</option>
                                            <option value="ktp_kia">KTP / KIA</option>
                                            <option value="pas_foto">Pas Foto 3x4</option>
                                            <option value="ijazah_sebelumnya">Ijazah Sebelumnya</option>
                                            <option value="rapor_sebelumnya">Rapor Sebelumnya</option>
                                            <option value="surat_pindah">Surat Pindah</option>
                                        </SelectNative>
                                        <Input
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            onChange={(e) => docForm.setData('document_file', e.target.files?.[0] ?? null)}
                                            required
                                        />
                                    </div>
                                    <FieldError message={docForm.errors.document_file} />
                                    <Button type="submit" variant="outline" size="sm" disabled={docForm.processing}>
                                        <FileUp className="h-3.5 w-3.5" aria-hidden="true" />
                                        {docForm.processing ? 'Mengunggah...' : 'Unggah ke Penyimpanan Privat'}
                                    </Button>
                                </form>
                            )}
                        </Card>
                    </div>

                    {/* Right 5 cols: Status Mutation & History */}
                    <div className="space-y-6 lg:col-span-5">
                        {canMutateStatus && (
                            <Card className="p-6">
                                <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                    <RefreshCw className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Mutasi Status &amp; Penempatan Rombel
                                </h2>
                                <form onSubmit={handleMutate} className="mt-4 space-y-4">
                                    <div>
                                        <FieldLabel htmlFor="mut-status" required>Status Kepesertaan</FieldLabel>
                                        <SelectNative
                                            id="mut-status"
                                            value={mutateForm.data.new_status}
                                            onChange={(e) => mutateForm.setData('new_status', e.target.value)}
                                        >
                                            <option value="aktif">Aktif Belajar</option>
                                            <option value="cuti">Cuti Belajar</option>
                                            <option value="mutasi_keluar">Mutasi Keluar</option>
                                            <option value="putus_belajar">Putus Belajar</option>
                                            <option value="lulus">Lulus / Alumni</option>
                                        </SelectNative>
                                    </div>
                                    <div>
                                        <FieldLabel htmlFor="mut-rombel">Penempatan Rombel</FieldLabel>
                                        <SelectNative
                                            id="mut-rombel"
                                            value={mutateForm.data.to_study_group_id}
                                            onChange={(e) => mutateForm.setData('to_study_group_id', e.target.value)}
                                        >
                                            <option value="">-- Lepas / Tanpa Rombel --</option>
                                            {studyGroups.map((g) => (
                                                <option key={g.id} value={g.id}>
                                                    {g.name} ({g.code})
                                                </option>
                                            ))}
                                        </SelectNative>
                                    </div>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <FieldLabel htmlFor="mut-date" required>Tanggal Efektif</FieldLabel>
                                            <Input
                                                id="mut-date"
                                                type="date"
                                                value={mutateForm.data.effective_date}
                                                onChange={(e) => mutateForm.setData('effective_date', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="mut-ref">No. Surat / SK (opsional)</FieldLabel>
                                            <Input
                                                id="mut-ref"
                                                value={mutateForm.data.reference_number}
                                                onChange={(e) => mutateForm.setData('reference_number', e.target.value)}
                                                placeholder="SK/012/2026"
                                            />
                                        </div>
                                    </div>

                                    {mutateForm.data.new_status === 'lulus' && (
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <FieldLabel htmlFor="mut-grad-date">Tanggal Kelulusan</FieldLabel>
                                                <Input
                                                    id="mut-grad-date"
                                                    type="date"
                                                    value={mutateForm.data.graduation_date}
                                                    onChange={(e) => mutateForm.setData('graduation_date', e.target.value)}
                                                />
                                            </div>
                                            <div>
                                                <FieldLabel htmlFor="mut-diploma">No. Seri Ijazah</FieldLabel>
                                                <Input
                                                    id="mut-diploma"
                                                    value={mutateForm.data.diploma_serial_number}
                                                    onChange={(e) =>
                                                        mutateForm.setData('diploma_serial_number', e.target.value)
                                                    }
                                                />
                                                <FieldError message={mutateForm.errors.diploma_serial_number} />
                                            </div>
                                        </div>
                                    )}

                                    <div>
                                        <FieldLabel htmlFor="mut-reason" required>Alasan / Keterangan Mutasi</FieldLabel>
                                        <Textarea
                                            id="mut-reason"
                                            value={mutateForm.data.reason}
                                            onChange={(e) => mutateForm.setData('reason', e.target.value)}
                                            placeholder="Contoh: Pindah rombel kelas akhir pekan karena jam kerja WB..."
                                            required
                                        />
                                        <FieldError message={mutateForm.errors.reason} />
                                    </div>

                                    <Button type="submit" className="w-full" disabled={mutateForm.processing}>
                                        {mutateForm.processing ? 'Mencatat Mutasi...' : 'Simpan Mutasi Status'}
                                    </Button>
                                </form>
                            </Card>
                        )}

                        <Card className="p-6">
                            <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                <History className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                Riwayat Status &amp; Rombel Buku Induk
                            </h2>
                            <ol className="mt-4 space-y-3">
                                {student.status_histories.length === 0 ? (
                                    <p className="text-sm text-slate-500">Belum ada riwayat perubahan status.</p>
                                ) : (
                                    student.status_histories.map((item) => (
                                        <li key={item.id} className="rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-xs">
                                            <div className="flex items-center justify-between gap-2">
                                                <Badge tone={toneStatusWb(item.new_status)}>
                                                    {item.previous_status
                                                        ? `${labelStatusWb(item.previous_status)} → ${labelStatusWb(item.new_status)}`
                                                        : labelStatusWb(item.new_status)}
                                                </Badge>
                                                <span className="text-slate-500">{formatTanggal(item.effective_date)}</span>
                                            </div>
                                            {(item.from_study_group_name || item.to_study_group_name) && (
                                                <p className="mt-1.5 font-semibold text-slate-800">
                                                    Rombel: {item.from_study_group_name || '-'} &rarr;{' '}
                                                    {item.to_study_group_name || 'Tanpa Rombel'}
                                                </p>
                                            )}
                                            <p className="mt-1 text-slate-700">{item.reason}</p>
                                            <p className="mt-1 text-[11px] text-slate-500">
                                                Dicatat oleh {item.recorder_name}
                                                {item.reference_number ? ` • Ref: ${item.reference_number}` : ''}
                                            </p>
                                        </li>
                                    ))
                                )}
                            </ol>
                        </Card>
                    </div>
                </div>
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </AdminLayout>
    );
}
