import { Link, router, useForm } from '@inertiajs/react';
import { Eye, Plus, Search, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { labelModusBelajar, labelStatusWb, toneStatusWb } from '@/lib/utils';
import type { Paginated } from '@/types';

interface StudentRow {
    id: number;
    nis_local: string;
    nisn: string | null;
    nik: string | null;
    full_name: string;
    gender: string;
    program_name: string;
    level_name: string;
    study_group_name: string | null;
    preferred_learning_mode: string;
    dapodik_sync_status: string;
    status: string;
    has_portal_account: boolean;
}

interface ProgramOption {
    id: number;
    name: string;
    code: string;
    levels: Array<{ id: number; education_program_id: number; name: string }>;
}

interface StudentsIndexProps {
    students: Paginated<StudentRow>;
    statusCounts: {
        aktif: number;
        cuti: number;
        mutasi_keluar: number;
        putus_belajar: number;
        lulus: number;
    };
    programs: ProgramOption[];
    studyGroups: Array<{ id: number; name: string; education_program_id: number }>;
    academicYears: Array<{ id: number; name: string }>;
    filters: {
        cari: string;
        status: string;
        program_id: string | number;
        study_group_id: string | number;
        dapodik: string;
    };
    canManage: boolean;
    canViewSensitiveNik: boolean;
}

export default function AdminStudentsIndex({
    students,
    statusCounts,
    programs,
    studyGroups,
    academicYears,
    filters,
    canManage,
    canViewSensitiveNik,
}: StudentsIndexProps) {
    const [cari, setCari] = useState(filters.cari);
    const [status, setStatus] = useState(filters.status);
    const [programId, setProgramId] = useState(String(filters.program_id || ''));
    const [studyGroupId, setStudyGroupId] = useState(String(filters.study_group_id || ''));
    const [dapodik, setDapodik] = useState(filters.dapodik);
    const [createOpen, setCreateOpen] = useState(false);

    const firstProgram = programs[0];

    const createForm = useForm({
        full_name: '',
        nik: '',
        kk_number: '',
        nisn: '',
        gender: 'L',
        birth_place: 'Bandung',
        birth_date: '',
        religion: 'Islam',
        marital_status: 'belum_kawin',
        occupation: '',
        phone: '',
        email: '',
        address: '',
        city: 'Kota Bandung',
        province: 'Jawa Barat',
        education_program_id: String(firstProgram?.id ?? ''),
        current_program_level_id: String(firstProgram?.levels[0]?.id ?? ''),
        current_study_group_id: '',
        enrolled_academic_year_id: String(academicYears[0]?.id ?? ''),
        entry_date: new Date().toISOString().slice(0, 10),
        entry_type: 'baru',
        preferred_learning_mode: 'tutorial',
    });

    const selectedCreateProgram = programs.find(
        (p) => String(p.id) === createForm.data.education_program_id,
    );
    const filteredCreateGroups = studyGroups.filter(
        (g) => String(g.education_program_id) === createForm.data.education_program_id,
    );

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/warga-belajar',
            {
                cari: cari || undefined,
                status: status || undefined,
                program_id: programId || undefined,
                study_group_id: studyGroupId || undefined,
                dapodik: dapodik || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = (): void => {
        setCari('');
        setStatus('');
        setProgramId('');
        setStudyGroupId('');
        setDapodik('');
        router.get('/admin/warga-belajar', {}, { preserveState: true, replace: true });
    };

    const handleCreate = (e: React.FormEvent): void => {
        e.preventDefault();
        createForm.post('/admin/warga-belajar', {
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset();
            },
        });
    };

    const statusCards = [
        { key: 'aktif', label: 'Aktif Belajar', count: statusCounts.aktif, tone: 'success' as const },
        { key: 'cuti', label: 'Cuti Belajar', count: statusCounts.cuti, tone: 'warning' as const },
        { key: 'mutasi_keluar', label: 'Mutasi Keluar', count: statusCounts.mutasi_keluar, tone: 'info' as const },
        { key: 'putus_belajar', label: 'Putus Belajar', count: statusCounts.putus_belajar, tone: 'danger' as const },
        { key: 'lulus', label: 'Lulus / Alumni', count: statusCounts.lulus, tone: 'primary' as const },
    ];

    return (
        <AdminLayout>
            <SeoHead title="Buku Induk Warga Belajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Buku Induk Warga Belajar</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Basis data resmi Warga Belajar PKBM, kelengkapan data Dapodik, penempatan Rombel, dan riwayat status kepesertaan.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" size="sm" onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Tambah WB Manual
                        </Button>
                    )}
                </div>

                {!canViewSensitiveNik && (
                    <div className="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-700">
                        <ShieldAlert className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Mode Privasi Aktif: Nomor Induk Kependudukan (NIK) dan Nomor KK ditampilkan tersamarkan untuk peran Anda.
                    </div>
                )}

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {statusCards.map((card) => (
                        <button
                            key={card.key}
                            type="button"
                            onClick={() => {
                                setStatus(card.key);
                                router.get(
                                    '/admin/warga-belajar',
                                    { status: card.key },
                                    { preserveState: true, replace: true },
                                );
                            }}
                            className="rounded-xl border border-slate-200 bg-white p-4 text-left transition-colors hover:border-[#14533D]"
                        >
                            <Badge tone={card.tone}>{card.label}</Badge>
                            <p className="mt-2 font-mono text-2xl font-bold text-slate-900 tabular-nums">{card.count}</p>
                        </button>
                    ))}
                </div>

                <Card className="p-5 space-y-5">
                    <search aria-label="Filter Buku Induk Warga Belajar">
                        <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-3">
                                <Input
                                    value={cari}
                                    onChange={(e) => setCari(e.target.value)}
                                    placeholder={
                                        canViewSensitiveNik
                                            ? 'Cari nama, NIS, NISN, atau NIK...'
                                            : 'Cari nama, NIS, atau NISN...'
                                    }
                                    aria-label="Kata kunci pencarian Warga Belajar"
                                />
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    aria-label="Filter status kepesertaan"
                                >
                                    <option value="">Semua Status</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="cuti">Cuti</option>
                                    <option value="mutasi_keluar">Mutasi Keluar</option>
                                    <option value="putus_belajar">Putus Belajar</option>
                                    <option value="lulus">Lulus / Alumni</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={programId}
                                    onChange={(e) => setProgramId(e.target.value)}
                                    aria-label="Filter program"
                                >
                                    <option value="">Semua Program</option>
                                    {programs.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={studyGroupId}
                                    onChange={(e) => setStudyGroupId(e.target.value)}
                                    aria-label="Filter rombel"
                                >
                                    <option value="">Semua Rombel</option>
                                    {studyGroups.map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-1">
                                <SelectNative
                                    value={dapodik}
                                    onChange={(e) => setDapodik(e.target.value)}
                                    aria-label="Filter kelengkapan Dapodik"
                                >
                                    <option value="">Dapodik</option>
                                    <option value="lengkap">Lengkap</option>
                                    <option value="belum_lengkap">Belum</option>
                                    <option value="perlu_validasi">Validasi</option>
                                </SelectNative>
                            </div>
                            <div className="flex gap-2 md:col-span-2">
                                <Button type="submit" size="md" className="flex-1">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                    Cari
                                </Button>
                                <Button type="button" variant="outline" size="md" onClick={resetFilters}>
                                    Reset
                                </Button>
                            </div>
                        </form>
                    </search>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">NIS Lokal &amp; NISN</th>
                                    <th className="px-3 py-3">Warga Belajar &amp; NIK</th>
                                    <th className="px-3 py-3">Program, Fase &amp; Rombel</th>
                                    <th className="px-3 py-3">Dapodik &amp; Portal</th>
                                    <th className="px-3 py-3">Status</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {students.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-3 py-8 text-center text-sm text-slate-500">
                                            Tidak ada Warga Belajar ditemukan.
                                        </td>
                                    </tr>
                                ) : (
                                    students.data.map((st) => (
                                        <tr key={st.id} className="hover:bg-slate-50/80">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                    {st.nis_local}
                                                </p>
                                                <p className="font-mono text-[11px] text-slate-500 tabular-nums">
                                                    NISN: {st.nisn || '-'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">
                                                    {st.full_name}{' '}
                                                    <span className="text-xs font-normal text-slate-500">({st.gender})</span>
                                                </p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    NIK: {st.nik || '-'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-medium text-slate-900">{st.program_name}</p>
                                                <p className="text-xs text-slate-500">{st.level_name}</p>
                                                <p className="mt-0.5 text-xs font-semibold text-[#14533D]">
                                                    {st.study_group_name ? `Rombel: ${st.study_group_name}` : 'Belum masuk rombel'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                <div>
                                                    <Badge
                                                        tone={
                                                            st.dapodik_sync_status === 'lengkap'
                                                                ? 'success'
                                                                : st.dapodik_sync_status === 'perlu_validasi'
                                                                  ? 'warning'
                                                                  : 'neutral'
                                                        }
                                                    >
                                                        Dapodik: {st.dapodik_sync_status.replace('_', ' ')}
                                                    </Badge>
                                                </div>
                                                <p className="text-[11px] text-slate-500">
                                                    {labelModusBelajar(st.preferred_learning_mode)} &bull;{' '}
                                                    {st.has_portal_account ? 'Akun Portal Aktif' : 'Belum ada akun'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <Badge tone={toneStatusWb(st.status)}>{labelStatusWb(st.status)}</Badge>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                <Button asChild variant="outline" size="sm">
                                                    <Link href={`/admin/warga-belajar/${st.id}`}>
                                                        <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                        Buku Induk
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <PaginationNav data={students} />
                </Card>
            </div>

            {/* Create Manual Student Modal */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent
                    title="Tambah Warga Belajar Manual"
                    description="Pencatatan langsung ke Buku Induk dengan penerbitan NIS Lokal otomatis."
                    maxWidth="max-w-3xl"
                >
                    <form onSubmit={handleCreate} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="st-name" required>Nama Lengkap</FieldLabel>
                                <Input
                                    id="st-name"
                                    value={createForm.data.full_name}
                                    onChange={(e) => createForm.setData('full_name', e.target.value)}
                                    required
                                />
                                <FieldError message={createForm.errors.full_name} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-nik" required>NIK (16 Digit)</FieldLabel>
                                <Input
                                    id="st-nik"
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={16}
                                    value={createForm.data.nik}
                                    onChange={(e) => createForm.setData('nik', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                                <FieldError message={createForm.errors.nik} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-kk">Nomor KK (16 Digit)</FieldLabel>
                                <Input
                                    id="st-kk"
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={16}
                                    value={createForm.data.kk_number}
                                    onChange={(e) => createForm.setData('kk_number', e.target.value.replace(/\D/g, ''))}
                                />
                                <FieldError message={createForm.errors.kk_number} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-nisn">NISN (10 Digit)</FieldLabel>
                                <Input
                                    id="st-nisn"
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={10}
                                    value={createForm.data.nisn}
                                    onChange={(e) => createForm.setData('nisn', e.target.value.replace(/\D/g, ''))}
                                />
                                <FieldError message={createForm.errors.nisn} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-gender" required>Jenis Kelamin</FieldLabel>
                                <SelectNative
                                    id="st-gender"
                                    value={createForm.data.gender}
                                    onChange={(e) => createForm.setData('gender', e.target.value)}
                                >
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-bplace" required>Tempat Lahir</FieldLabel>
                                <Input
                                    id="st-bplace"
                                    value={createForm.data.birth_place}
                                    onChange={(e) => createForm.setData('birth_place', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-bdate" required>Tanggal Lahir</FieldLabel>
                                <Input
                                    id="st-bdate"
                                    type="date"
                                    value={createForm.data.birth_date}
                                    onChange={(e) => createForm.setData('birth_date', e.target.value)}
                                    required
                                />
                                <FieldError message={createForm.errors.birth_date} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-prog" required>Program Pendidikan</FieldLabel>
                                <SelectNative
                                    id="st-prog"
                                    value={createForm.data.education_program_id}
                                    onChange={(e) => {
                                        const nextProg = programs.find((p) => String(p.id) === e.target.value);
                                        createForm.setData((prev) => ({
                                            ...prev,
                                            education_program_id: e.target.value,
                                            current_program_level_id: String(nextProg?.levels[0]?.id ?? ''),
                                            current_study_group_id: '',
                                        }));
                                    }}
                                >
                                    {programs.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-level" required>Tingkatan / Fase</FieldLabel>
                                <SelectNative
                                    id="st-level"
                                    value={createForm.data.current_program_level_id}
                                    onChange={(e) => createForm.setData('current_program_level_id', e.target.value)}
                                >
                                    {(selectedCreateProgram?.levels ?? []).map((lvl) => (
                                        <option key={lvl.id} value={lvl.id}>
                                            {lvl.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-group">Rombongan Belajar</FieldLabel>
                                <SelectNative
                                    id="st-group"
                                    value={createForm.data.current_study_group_id}
                                    onChange={(e) => createForm.setData('current_study_group_id', e.target.value)}
                                >
                                    <option value="">-- Belum Ditempatkan --</option>
                                    {filteredCreateGroups.map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="st-ay" required>Tahun Ajaran Masuk</FieldLabel>
                                <SelectNative
                                    id="st-ay"
                                    value={createForm.data.enrolled_academic_year_id}
                                    onChange={(e) => createForm.setData('enrolled_academic_year_id', e.target.value)}
                                >
                                    {academicYears.map((ay) => (
                                        <option key={ay.id} value={ay.id}>
                                            {ay.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="st-addr" required>Alamat Domisili</FieldLabel>
                                <Textarea
                                    id="st-addr"
                                    value={createForm.data.address}
                                    onChange={(e) => createForm.setData('address', e.target.value)}
                                    required
                                />
                                <FieldError message={createForm.errors.address} />
                            </div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={createForm.processing}>
                                {createForm.processing ? 'Menyimpan...' : 'Simpan ke Buku Induk'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
