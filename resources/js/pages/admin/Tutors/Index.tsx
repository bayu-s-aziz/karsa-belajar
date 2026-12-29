import { Link, router, useForm } from '@inertiajs/react';
import { Award, Clock, Eye, Globe, Plus, Search, Users } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatRupiah, labelStatusKepegawaian } from '@/lib/utils';

interface TutorRow {
    id: number;
    employee_number: string;
    nuptk: string | null;
    nik: string | null;
    display_name: string;
    full_name: string;
    gender: string;
    phone: string | null;
    email: string | null;
    highest_education: string;
    major: string | null;
    is_certified: boolean;
    specialization: string;
    employment_status: string;
    honorarium_rate_per_hour: string | null;
    estimated_monthly_honorarium: string | null;
    is_active: boolean;
    show_on_public_web: boolean;
    photo_url: string | null;
    portal_username: string | null;
    homeroom_groups: string[];
    assignments_count: number;
    total_weekly_hours: number;
    subjects_summary: string[];
}

interface TutorsIndexProps {
    tutors: TutorRow[];
    summary: {
        total_active: number;
        public_visible: number;
        certified_count: number;
        total_weekly_hours: number;
        total_estimated_monthly_honorarium: string | null;
    };
    semesters: Array<{ id: number; label: string; is_active: boolean }>;
    selectedSemesterId: number | null;
    filters: {
        cari: string;
        kepegawaian: string;
        status: string;
        semester_id: string | number;
    };
    canManage: boolean;
    canViewSensitive: boolean;
}

export default function AdminTutorsIndex({
    tutors,
    summary,
    semesters,
    filters,
    canManage,
    canViewSensitive,
}: TutorsIndexProps) {
    const [activeTab, setActiveTab] = useState<'direktori' | 'rekap'>('direktori');
    const [cari, setCari] = useState(filters.cari);
    const [kepegawaian, setKepegawaian] = useState(filters.kepegawaian);
    const [status, setStatus] = useState(filters.status);
    const [semesterId, setSemesterId] = useState(String(filters.semester_id || ''));
    const [createOpen, setCreateOpen] = useState(false);

    const createForm = useForm<{
        employee_number: string;
        nuptk: string;
        nik: string;
        full_name: string;
        front_title: string;
        back_title: string;
        gender: string;
        birth_place: string;
        birth_date: string;
        phone: string;
        email: string;
        address: string;
        highest_education: string;
        major: string;
        university: string;
        is_certified: boolean;
        certification_number: string;
        specialization: string;
        employment_status: string;
        honorarium_rate_per_hour: string;
        joined_at: string;
        is_active: boolean;
        show_on_public_web: boolean;
        public_bio: string;
        photo: File | null;
    }>({
        employee_number: '',
        nuptk: '',
        nik: '',
        full_name: '',
        front_title: '',
        back_title: '',
        gender: 'L',
        birth_place: 'Bandung',
        birth_date: '',
        phone: '',
        email: '',
        address: '',
        highest_education: 'S1',
        major: '',
        university: '',
        is_certified: false,
        certification_number: '',
        specialization: '',
        employment_status: 'honorer',
        honorarium_rate_per_hour: '80000',
        joined_at: new Date().toISOString().slice(0, 10),
        is_active: true,
        show_on_public_web: false,
        public_bio: '',
        photo: null,
    });

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/tutor',
            {
                cari: cari || undefined,
                kepegawaian: kepegawaian || undefined,
                status: status || undefined,
                semester_id: semesterId || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const handleCreate = (e: React.FormEvent): void => {
        e.preventDefault();
        createForm.post('/admin/tutor', {
            forceFormData: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset();
            },
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Manajemen Tutor & PTK" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Manajemen Tutor &amp; Tenaga Kependidikan (PTK)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Profil kualifikasi pendidik, penugasan mata pelajaran &amp; wali rombel, pengaturan tampil di web publik, serta rekap jam mengajar.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" size="sm" onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Tambah Tutor / Instruktur
                        </Button>
                    )}
                </div>

                {/* Summary KPI Row */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Tutor / PTK Aktif</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.total_active}
                        </p>
                        <p className="mt-1 text-xs text-slate-500">{summary.certified_count} bersertifikasi pendidik/BNSP</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Tampil di Direktori Publik</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.public_visible}
                        </p>
                        <p className="mt-1 text-xs text-slate-500">Sinkron otomatis ke /profil</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Total Jam Mengajar / Minggu</p>
                        <p className="mt-1.5 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.total_weekly_hours} jam
                        </p>
                        <p className="mt-1 text-xs text-slate-500">Semester terpilih</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Estimasi Honorarium / Bulan</p>
                        <p className="mt-1.5 font-mono text-xl font-bold text-[#B85D19] tabular-nums">
                            {canViewSensitive && summary.total_estimated_monthly_honorarium !== null
                                ? formatRupiah(summary.total_estimated_monthly_honorarium)
                                : 'Terbatas'}
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            {canViewSensitive ? 'Basis 4 pekan × tarif/jam' : 'Khusus Ketua / Bendahara'}
                        </p>
                    </Card>
                </div>

                {/* Tab switcher */}
                <div className="flex gap-2 border-b border-slate-200">
                    <button
                        type="button"
                        onClick={() => setActiveTab('direktori')}
                        className={`px-4 py-2.5 text-sm font-semibold border-b-2 ${
                            activeTab === 'direktori'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-900'
                        }`}
                    >
                        <Users className="mr-1.5 inline h-4 w-4" aria-hidden="true" />
                        Direktori Tutor &amp; PTK ({tutors.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('rekap')}
                        className={`px-4 py-2.5 text-sm font-semibold border-b-2 ${
                            activeTab === 'rekap'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-900'
                        }`}
                    >
                        <Clock className="mr-1.5 inline h-4 w-4" aria-hidden="true" />
                        Rekap Jam Mengajar &amp; Honorarium
                    </button>
                </div>

                <Card className="p-5 space-y-5">
                    <search aria-label="Filter Tutor dan Semester">
                        <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-3">
                                <Input
                                    value={cari}
                                    onChange={(e) => setCari(e.target.value)}
                                    placeholder="Cari nama, kode PTK, NUPTK, bidang..."
                                    aria-label="Kata kunci tutor"
                                />
                            </div>
                            <div className="md:col-span-3">
                                <SelectNative
                                    value={semesterId}
                                    onChange={(e) => setSemesterId(e.target.value)}
                                    aria-label="Pilih semester rekap"
                                >
                                    {semesters.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.label} {s.is_active ? '(Aktif)' : ''}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={kepegawaian}
                                    onChange={(e) => setKepegawaian(e.target.value)}
                                    aria-label="Status kepegawaian"
                                >
                                    <option value="">Semua Status PTK</option>
                                    <option value="tetap_yayasan">Tetap Yayasan</option>
                                    <option value="honorer">Honorer</option>
                                    <option value="mitra_instruktur">Mitra / Instruktur</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    aria-label="Status aktif"
                                >
                                    <option value="">Semua Keaktifan</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <Button type="submit" className="w-full">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                    Terapkan
                                </Button>
                            </div>
                        </form>
                    </search>

                    {activeTab === 'direktori' ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th className="px-3 py-3">Tutor &amp; Kualifikasi</th>
                                        <th className="px-3 py-3">NUPTK &amp; Kepegawaian</th>
                                        <th className="px-3 py-3">Wali Rombel &amp; Ampu</th>
                                        <th className="px-3 py-3">Publikasi / Portal</th>
                                        <th className="px-3 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {tutors.map((t) => (
                                        <tr key={t.id} className="hover:bg-slate-50/80">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">{t.display_name}</p>
                                                <p className="text-xs text-[#B85D19] font-medium">{t.specialization}</p>
                                                <p className="text-xs text-slate-500">
                                                    {t.highest_education}
                                                    {t.major ? ` — ${t.major}` : ''}
                                                    {t.is_certified && (
                                                        <span className="ml-1.5 inline-flex items-center gap-0.5 text-emerald-700 font-semibold">
                                                            <Award className="h-3 w-3" aria-hidden="true" />
                                                            Bersertifikat
                                                        </span>
                                                    )}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">{t.employee_number}</p>
                                                <p className="font-mono text-xs text-slate-500">
                                                    NUPTK: {t.nuptk || '-'}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-600">
                                                    {labelStatusKepegawaian(t.employment_status)}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-semibold text-slate-800">
                                                    {t.assignments_count} kelas • {t.total_weekly_hours} jam/mgg
                                                </p>
                                                {t.homeroom_groups.length > 0 && (
                                                    <p className="mt-0.5 text-xs font-medium text-[#14533D]">
                                                        Wali: {t.homeroom_groups.join(', ')}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                <div className="flex flex-wrap gap-1">
                                                    <Badge tone={t.is_active ? 'success' : 'neutral'}>
                                                        {t.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                    {t.show_on_public_web && (
                                                        <Badge tone="primary">
                                                            <Globe className="h-3 w-3" aria-hidden="true" />
                                                            Web Publik
                                                        </Badge>
                                                    )}
                                                </div>
                                                <p className="text-[11px] text-slate-500">
                                                    {t.portal_username ? `Portal: ${t.portal_username}` : 'Belum ada akun portal'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                <Button asChild variant="outline" size="sm">
                                                    <Link href={`/admin/tutor/${t.id}`}>
                                                        <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                        Detail &amp; Tugas
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th className="px-3 py-3">Tutor / Instruktur</th>
                                        <th className="px-3 py-3">Mata Pelajaran &amp; Rombel Diampu</th>
                                        <th className="px-3 py-3 text-right">Jam / Minggu</th>
                                        <th className="px-3 py-3 text-right">Est. Jam / Bulan</th>
                                        {canViewSensitive && (
                                            <>
                                                <th className="px-3 py-3 text-right">Tarif / Jam</th>
                                                <th className="px-3 py-3 text-right">Est. Honor / Bulan</th>
                                            </>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {tutors.map((t) => (
                                        <tr key={t.id}>
                                            <td className="px-3 py-3 align-top">
                                                <Link
                                                    href={`/admin/tutor/${t.id}`}
                                                    className="font-semibold text-[#14533D] hover:underline"
                                                >
                                                    {t.display_name}
                                                </Link>
                                                <p className="text-xs text-slate-500">
                                                    {labelStatusKepegawaian(t.employment_status)}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs text-slate-700">
                                                {t.subjects_summary.length === 0 ? (
                                                    <span className="text-slate-400">Belum ada penugasan pada semester ini</span>
                                                ) : (
                                                    <ul className="list-disc pl-4 space-y-0.5">
                                                        {t.subjects_summary.map((item) => (
                                                            <li key={item}>{item}</li>
                                                        ))}
                                                    </ul>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top text-right font-mono font-semibold tabular-nums">
                                                {t.total_weekly_hours}
                                            </td>
                                            <td className="px-3 py-3 align-top text-right font-mono tabular-nums">
                                                {(t.total_weekly_hours * 4).toFixed(1)}
                                            </td>
                                            {canViewSensitive && (
                                                <>
                                                    <td className="px-3 py-3 align-top text-right font-mono text-xs tabular-nums">
                                                        {formatRupiah(t.honorarium_rate_per_hour)}
                                                    </td>
                                                    <td className="px-3 py-3 align-top text-right font-mono font-bold text-[#14533D] tabular-nums">
                                                        {formatRupiah(t.estimated_monthly_honorarium)}
                                                    </td>
                                                </>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            </div>

            {/* Create Tutor Modal */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent
                    title="Tambah Data Tutor / Instruktur Baru"
                    description="Catat profil pendidik dan tenaga kependidikan PKBM."
                    maxWidth="max-w-3xl"
                >
                    <form onSubmit={handleCreate} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="t-name" required>Nama Lengkap (Tanpa Gelar)</FieldLabel>
                                <Input
                                    id="t-name"
                                    value={createForm.data.full_name}
                                    onChange={(e) => createForm.setData('full_name', e.target.value)}
                                    required
                                />
                                <FieldError message={createForm.errors.full_name} />
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <FieldLabel htmlFor="t-ft">Gelar Depan</FieldLabel>
                                    <Input
                                        id="t-ft"
                                        value={createForm.data.front_title}
                                        onChange={(e) => createForm.setData('front_title', e.target.value)}
                                        placeholder="Dr. / Ir."
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="t-bt">Gelar Belakang</FieldLabel>
                                    <Input
                                        id="t-bt"
                                        value={createForm.data.back_title}
                                        onChange={(e) => createForm.setData('back_title', e.target.value)}
                                        placeholder="S.Pd., M.Pd."
                                    />
                                </div>
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-nuptk">NUPTK (opsional)</FieldLabel>
                                <Input
                                    id="t-nuptk"
                                    type="text"
                                    inputMode="numeric"
                                    value={createForm.data.nuptk}
                                    onChange={(e) => createForm.setData('nuptk', e.target.value.replace(/\D/g, ''))}
                                />
                                <FieldError message={createForm.errors.nuptk} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-nik">NIK (16 Digit, opsional)</FieldLabel>
                                <Input
                                    id="t-nik"
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={16}
                                    value={createForm.data.nik}
                                    onChange={(e) => createForm.setData('nik', e.target.value.replace(/\D/g, ''))}
                                />
                                <FieldError message={createForm.errors.nik} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-gender" required>Jenis Kelamin</FieldLabel>
                                <SelectNative
                                    id="t-gender"
                                    value={createForm.data.gender}
                                    onChange={(e) => createForm.setData('gender', e.target.value)}
                                >
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-phone" required>Nomor HP / WhatsApp</FieldLabel>
                                <Input
                                    id="t-phone"
                                    type="tel"
                                    value={createForm.data.phone}
                                    onChange={(e) => createForm.setData('phone', e.target.value)}
                                    required
                                />
                                <FieldError message={createForm.errors.phone} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-edu" required>Pendidikan Terakhir</FieldLabel>
                                <SelectNative
                                    id="t-edu"
                                    value={createForm.data.highest_education}
                                    onChange={(e) => createForm.setData('highest_education', e.target.value)}
                                >
                                    <option value="SMA/SMK">SMA/SMK</option>
                                    <option value="D3">D3</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                    <option value="S3">S3</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-major">Jurusan / Prodi</FieldLabel>
                                <Input
                                    id="t-major"
                                    value={createForm.data.major}
                                    onChange={(e) => createForm.setData('major', e.target.value)}
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="t-spec" required>Bidang Ampu / Spesialisasi</FieldLabel>
                                <Input
                                    id="t-spec"
                                    value={createForm.data.specialization}
                                    onChange={(e) => createForm.setData('specialization', e.target.value)}
                                    placeholder="Mis. Matematika & Numerasi Paket B/C"
                                    required
                                />
                                <FieldError message={createForm.errors.specialization} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-emp" required>Status Kepegawaian</FieldLabel>
                                <SelectNative
                                    id="t-emp"
                                    value={createForm.data.employment_status}
                                    onChange={(e) => createForm.setData('employment_status', e.target.value)}
                                >
                                    <option value="tetap_yayasan">Tutor Tetap Yayasan</option>
                                    <option value="honorer">Tutor Honorer</option>
                                    <option value="mitra_instruktur">Mitra / Instruktur Praktisi</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="t-rate" required>Tarif Honorarium / Jam (Rp)</FieldLabel>
                                <Input
                                    id="t-rate"
                                    type="text"
                                    inputMode="numeric"
                                    value={createForm.data.honorarium_rate_per_hour}
                                    onChange={(e) =>
                                        createForm.setData('honorarium_rate_per_hour', e.target.value.replace(/\D/g, ''))
                                    }
                                    required
                                />
                                <FieldError message={createForm.errors.honorarium_rate_per_hour} />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="t-bio">Biodata Ringkas untuk Web Publik</FieldLabel>
                                <Textarea
                                    id="t-bio"
                                    value={createForm.data.public_bio}
                                    onChange={(e) => createForm.setData('public_bio', e.target.value)}
                                />
                            </div>
                            <div className="sm:col-span-2 flex flex-wrap gap-5">
                                <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input
                                        type="checkbox"
                                        checked={createForm.data.is_certified}
                                        onChange={(e) => createForm.setData('is_certified', e.target.checked)}
                                    />
                                    Bersertifikasi Pendidik / BNSP
                                </label>
                                <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input
                                        type="checkbox"
                                        checked={createForm.data.show_on_public_web}
                                        onChange={(e) => createForm.setData('show_on_public_web', e.target.checked)}
                                    />
                                    Tampilkan di halaman Profil Website Publik
                                </label>
                            </div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={createForm.processing}>
                                {createForm.processing ? 'Menyimpan...' : 'Simpan Tutor'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
