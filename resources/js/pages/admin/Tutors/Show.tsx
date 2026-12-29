import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookPlus,
    KeyRound,
    Layers,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatRupiah, labelKategoriMapel, labelModusBelajar } from '@/lib/utils';

interface TutorShowProps {
    tutor: {
        id: number;
        employee_number: string;
        nuptk: string;
        nik: string;
        display_name: string;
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
        honorarium_rate_per_hour: string | null;
        active_weekly_hours: number;
        estimated_monthly_honorarium: string | null;
        joined_at: string;
        is_active: boolean;
        show_on_public_web: boolean;
        public_bio: string;
        photo_url: string | null;
        portal_account: {
            username: string;
            email: string | null;
            is_active: boolean;
            last_login_at: string | null;
        } | null;
        homeroom_groups: Array<{
            id: number;
            code: string;
            name: string;
            academic_year_name: string;
            program_name: string;
            level_name: string;
            active_students_count: number;
            capacity: number;
            is_active: boolean;
        }>;
        teaching_assignments: Array<{
            id: number;
            academic_year_name: string;
            semester_id: number;
            semester_name: string;
            semester_is_active: boolean;
            study_group_id: number;
            study_group_name: string;
            program_name: string;
            subject_code: string;
            subject_name: string;
            subject_category: string;
            skk_weight: number;
            planned_weekly_hours: number;
            learning_mode: string;
            notes: string;
            is_active: boolean;
        }>;
    };
    semesters: Array<{ id: number; label: string; is_active: boolean }>;
    studyGroups: Array<{ id: number; name: string; education_program_id: number; program_name: string }>;
    subjects: Array<{
        id: number;
        education_program_id: number;
        code: string;
        name: string;
        group_category: string;
        default_skk_weight: number;
    }>;
    programs: Array<{ id: number; name: string; code: string }>;
    canManage: boolean;
    canAssign: boolean;
    canViewSensitive: boolean;
}

export default function AdminTutorsShow({
    tutor,
    semesters,
    studyGroups,
    subjects,
    programs,
    canManage,
    canAssign,
    canViewSensitive,
}: TutorShowProps) {
    const [syncingPortal, setSyncingPortal] = useState(false);
    const [subjectModalOpen, setSubjectModalOpen] = useState(false);

    const editForm = useForm<{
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
        employee_number: tutor.employee_number,
        nuptk: tutor.nuptk,
        nik: canViewSensitive ? tutor.nik : '',
        full_name: tutor.full_name,
        front_title: tutor.front_title,
        back_title: tutor.back_title,
        gender: tutor.gender,
        birth_place: tutor.birth_place,
        birth_date: tutor.birth_date,
        phone: tutor.phone,
        email: tutor.email,
        address: tutor.address,
        highest_education: tutor.highest_education,
        major: tutor.major,
        university: tutor.university,
        is_certified: tutor.is_certified,
        certification_number: tutor.certification_number,
        specialization: tutor.specialization,
        employment_status: tutor.employment_status,
        honorarium_rate_per_hour: tutor.honorarium_rate_per_hour ?? '',
        joined_at: tutor.joined_at,
        is_active: tutor.is_active,
        show_on_public_web: tutor.show_on_public_web,
        public_bio: tutor.public_bio,
        photo: null,
    });

    const activeSemester = semesters.find((s) => s.is_active) ?? semesters[0];
    const firstGroup = studyGroups[0];
    const initialSubjects = subjects.filter((s) => s.education_program_id === firstGroup?.education_program_id);

    const assignForm = useForm({
        semester_id: String(activeSemester?.id ?? ''),
        study_group_id: String(firstGroup?.id ?? ''),
        subject_id: String(initialSubjects[0]?.id ?? subjects[0]?.id ?? ''),
        skk_weight: String(initialSubjects[0]?.default_skk_weight ?? 2),
        planned_weekly_hours: '2',
        learning_mode: 'tutorial',
        notes: '',
    });

    const subjectForm = useForm({
        education_program_id: String(programs[0]?.id ?? ''),
        code: '',
        name: '',
        group_category: 'umum',
        default_skk_weight: '2',
    });

    const selectedGroup = studyGroups.find((g) => String(g.id) === assignForm.data.study_group_id);
    const filteredSubjects = selectedGroup
        ? subjects.filter((s) => s.education_program_id === selectedGroup.education_program_id)
        : subjects;

    const handleSaveProfile = (e: React.FormEvent): void => {
        e.preventDefault();
        editForm.post(`/admin/tutor/${tutor.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const handleAddAssignment = (e: React.FormEvent): void => {
        e.preventDefault();
        assignForm.post(`/admin/tutor/${tutor.id}/penugasan`, {
            preserveScroll: true,
            onSuccess: () => assignForm.setData('notes', ''),
        });
    };

    const handleCreateSubject = (e: React.FormEvent): void => {
        e.preventDefault();
        subjectForm.post('/admin/mata-pelajaran', {
            preserveScroll: true,
            onSuccess: () => {
                setSubjectModalOpen(false);
                subjectForm.reset('code', 'name');
            },
        });
    };

    const handleSyncPortal = (): void => {
        setSyncingPortal(true);
        router.post(
            `/admin/tutor/${tutor.id}/akun-portal`,
            {},
            { preserveScroll: true, onFinish: () => setSyncingPortal(false) },
        );
    };

    return (
        <AdminLayout>
            <SeoHead title={`Detail Tutor — ${tutor.display_name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/tutor"
                            className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                        >
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            Kembali ke Direktori Tutor &amp; PTK
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-2.5">
                            <h1 className="text-2xl font-bold text-slate-900">{tutor.display_name}</h1>
                            <Badge tone={tutor.is_active ? 'success' : 'neutral'}>
                                {tutor.is_active ? 'Aktif' : 'Nonaktif'}
                            </Badge>
                            {tutor.show_on_public_web && <Badge tone="primary">Tampil di Web Publik</Badge>}
                        </div>
                        <p className="mt-1 font-mono text-xs text-slate-600 tabular-nums">
                            {tutor.employee_number} &bull; {tutor.active_weekly_hours} jam/minggu semester aktif
                            {canViewSensitive && tutor.estimated_monthly_honorarium
                                ? ` • Est. ${formatRupiah(tutor.estimated_monthly_honorarium)}/bulan`
                                : ''}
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
                            {tutor.portal_account
                                ? `Reset Sandi Portal (${tutor.portal_account.username})`
                                : 'Aktifkan Akun Portal Tutor'}
                        </Button>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-12">
                    {/* Left: Profile Editor */}
                    <div className="lg:col-span-6 space-y-6">
                        <Card className="p-6">
                            <h2 className="text-base font-bold text-slate-900">Profil Pendidik &amp; Publikasi Web</h2>
                            {canManage ? (
                                <form onSubmit={handleSaveProfile} className="mt-4 space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <FieldLabel htmlFor="tu-code" required>Nomor Induk PTK</FieldLabel>
                                            <Input
                                                id="tu-code"
                                                value={editForm.data.employee_number}
                                                onChange={(e) => editForm.setData('employee_number', e.target.value)}
                                                required
                                            />
                                            <FieldError message={editForm.errors.employee_number} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-nuptk">NUPTK</FieldLabel>
                                            <Input
                                                id="tu-nuptk"
                                                type="text"
                                                inputMode="numeric"
                                                value={editForm.data.nuptk}
                                                onChange={(e) => editForm.setData('nuptk', e.target.value.replace(/\D/g, ''))}
                                            />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="tu-name" required>Nama Lengkap</FieldLabel>
                                            <Input
                                                id="tu-name"
                                                value={editForm.data.full_name}
                                                onChange={(e) => editForm.setData('full_name', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-ft">Gelar Depan</FieldLabel>
                                            <Input
                                                id="tu-ft"
                                                value={editForm.data.front_title}
                                                onChange={(e) => editForm.setData('front_title', e.target.value)}
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-bt">Gelar Belakang</FieldLabel>
                                            <Input
                                                id="tu-bt"
                                                value={editForm.data.back_title}
                                                onChange={(e) => editForm.setData('back_title', e.target.value)}
                                            />
                                        </div>
                                        {canViewSensitive && (
                                            <>
                                                <div>
                                                    <FieldLabel htmlFor="tu-nik">NIK (16 Digit)</FieldLabel>
                                                    <Input
                                                        id="tu-nik"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={16}
                                                        value={editForm.data.nik}
                                                        onChange={(e) =>
                                                            editForm.setData('nik', e.target.value.replace(/\D/g, ''))
                                                        }
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="tu-rate">Tarif Honorarium / Jam (Rp)</FieldLabel>
                                                    <Input
                                                        id="tu-rate"
                                                        type="text"
                                                        inputMode="numeric"
                                                        value={editForm.data.honorarium_rate_per_hour}
                                                        onChange={(e) =>
                                                            editForm.setData('honorarium_rate_per_hour', e.target.value)
                                                        }
                                                    />
                                                </div>
                                            </>
                                        )}
                                        <div>
                                            <FieldLabel htmlFor="tu-phone" required>Telepon / WA</FieldLabel>
                                            <Input
                                                id="tu-phone"
                                                type="tel"
                                                value={editForm.data.phone}
                                                onChange={(e) => editForm.setData('phone', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-emp" required>Status Kepegawaian</FieldLabel>
                                            <SelectNative
                                                id="tu-emp"
                                                value={editForm.data.employment_status}
                                                onChange={(e) => editForm.setData('employment_status', e.target.value)}
                                            >
                                                <option value="tetap_yayasan">Tutor Tetap Yayasan</option>
                                                <option value="honorer">Tutor Honorer</option>
                                                <option value="mitra_instruktur">Mitra / Instruktur Praktisi</option>
                                            </SelectNative>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="tu-spec" required>Spesialisasi / Bidang Ampu</FieldLabel>
                                            <Input
                                                id="tu-spec"
                                                value={editForm.data.specialization}
                                                onChange={(e) => editForm.setData('specialization', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-edu" required>Pendidikan Terakhir</FieldLabel>
                                            <Input
                                                id="tu-edu"
                                                value={editForm.data.highest_education}
                                                onChange={(e) => editForm.setData('highest_education', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="tu-major">Jurusan</FieldLabel>
                                            <Input
                                                id="tu-major"
                                                value={editForm.data.major}
                                                onChange={(e) => editForm.setData('major', e.target.value)}
                                            />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="tu-photo">Foto Profil Publik (opsional)</FieldLabel>
                                            <Input
                                                id="tu-photo"
                                                type="file"
                                                accept=".jpg,.jpeg,.png,.webp"
                                                onChange={(e) => editForm.setData('photo', e.target.files?.[0] ?? null)}
                                            />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="tu-bio">Bio Publik (Tampil di /profil jika dicentang)</FieldLabel>
                                            <Textarea
                                                id="tu-bio"
                                                value={editForm.data.public_bio}
                                                onChange={(e) => editForm.setData('public_bio', e.target.value)}
                                            />
                                        </div>
                                        <div className="sm:col-span-2 flex flex-wrap gap-5">
                                            <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                                <input
                                                    type="checkbox"
                                                    checked={editForm.data.is_active}
                                                    onChange={(e) => editForm.setData('is_active', e.target.checked)}
                                                />
                                                Tutor Aktif
                                            </label>
                                            <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                                <input
                                                    type="checkbox"
                                                    checked={editForm.data.is_certified}
                                                    onChange={(e) => editForm.setData('is_certified', e.target.checked)}
                                                />
                                                Bersertifikasi
                                            </label>
                                            <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                                <input
                                                    type="checkbox"
                                                    checked={editForm.data.show_on_public_web}
                                                    onChange={(e) => editForm.setData('show_on_public_web', e.target.checked)}
                                                />
                                                Tampil di Website Publik
                                            </label>
                                        </div>
                                    </div>
                                    <div className="flex justify-end">
                                        <Button type="submit" disabled={editForm.processing}>
                                            <Save className="h-4 w-4" aria-hidden="true" />
                                            {editForm.processing ? 'Menyimpan...' : 'Simpan Profil Tutor'}
                                        </Button>
                                    </div>
                                </form>
                            ) : (
                                <dl className="mt-4 space-y-2 text-sm">
                                    <div>
                                        <dt className="text-xs text-slate-500">Spesialisasi</dt>
                                        <dd className="font-semibold text-slate-900">{tutor.specialization}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-slate-500">Pendidikan</dt>
                                        <dd>{tutor.highest_education} — {tutor.major}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-slate-500">NIK (Tersamarkan)</dt>
                                        <dd className="font-mono">{tutor.nik || '-'}</dd>
                                    </div>
                                </dl>
                            )}
                        </Card>
                    </div>

                    {/* Right: Homeroom & Teaching Assignments */}
                    <div className="lg:col-span-6 space-y-6">
                        <Card className="p-6">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                                    <Layers className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Perwalian Rombel ({tutor.homeroom_groups.length})
                                </h2>
                                <Link href="/admin/rombel" className="text-xs font-semibold text-[#14533D] hover:underline">
                                    Atur di Menu Rombel &rarr;
                                </Link>
                            </div>
                            <div className="mt-4 space-y-2.5">
                                {tutor.homeroom_groups.length === 0 ? (
                                    <p className="text-sm text-slate-500">Belum ditugaskan sebagai Wali Rombel.</p>
                                ) : (
                                    tutor.homeroom_groups.map((g) => (
                                        <div key={g.id} className="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                                            <div>
                                                <p className="font-semibold text-slate-900">{g.name}</p>
                                                <p className="text-xs text-slate-500">
                                                    {g.program_name} &bull; {g.level_name}
                                                </p>
                                            </div>
                                            <span className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                {g.active_students_count}/{g.capacity} WB
                                            </span>
                                        </div>
                                    ))
                                )}
                            </div>
                        </Card>

                        <Card className="p-6 space-y-5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-base font-bold text-slate-900">
                                    Penugasan Mengajar ({tutor.teaching_assignments.length})
                                </h2>
                                {canAssign && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setSubjectModalOpen(true)}
                                    >
                                        <BookPlus className="h-3.5 w-3.5" aria-hidden="true" />
                                        Tambah Mapel Baru
                                    </Button>
                                )}
                            </div>

                            <div className="divide-y divide-slate-100">
                                {tutor.teaching_assignments.length === 0 ? (
                                    <p className="py-2 text-sm text-slate-500">Belum ada penugasan mengajar tercatat.</p>
                                ) : (
                                    tutor.teaching_assignments.map((a) => (
                                        <div key={a.id} className="flex items-start justify-between gap-3 py-3 text-sm">
                                            <div>
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-semibold text-slate-900">{a.subject_name}</span>
                                                    <Badge tone="neutral">{a.subject_code}</Badge>
                                                    <Badge tone={a.semester_is_active ? 'primary' : 'neutral'}>
                                                        {a.semester_name}
                                                    </Badge>
                                                </div>
                                                <p className="mt-0.5 text-xs text-slate-600">
                                                    Rombel: <strong>{a.study_group_name}</strong> &bull; {a.skk_weight} SKK &bull;{' '}
                                                    {a.planned_weekly_hours} jam/minggu &bull; {labelModusBelajar(a.learning_mode)}
                                                </p>
                                                <p className="text-[11px] text-slate-500">
                                                    {labelKategoriMapel(a.subject_category)}
                                                    {a.notes ? ` • ${a.notes}` : ''}
                                                </p>
                                            </div>
                                            {canAssign && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Hapus penugasan ${a.subject_name}`}
                                                    onClick={() =>
                                                        router.delete(`/admin/tutor/${tutor.id}/penugasan/${a.id}`, {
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

                            {canAssign && (
                                <form onSubmit={handleAddAssignment} className="border-t border-slate-200 pt-4 space-y-3">
                                    <p className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Tambah Penugasan Mengajar
                                    </p>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <FieldLabel htmlFor="as-sem" required>Semester</FieldLabel>
                                            <SelectNative
                                                id="as-sem"
                                                value={assignForm.data.semester_id}
                                                onChange={(e) => assignForm.setData('semester_id', e.target.value)}
                                            >
                                                {semesters.map((s) => (
                                                    <option key={s.id} value={s.id}>
                                                        {s.label}
                                                    </option>
                                                ))}
                                            </SelectNative>
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="as-group" required>Rombel</FieldLabel>
                                            <SelectNative
                                                id="as-group"
                                                value={assignForm.data.study_group_id}
                                                onChange={(e) => {
                                                    const nextGroup = studyGroups.find(
                                                        (g) => String(g.id) === e.target.value,
                                                    );
                                                    const nextSubjects = nextGroup
                                                        ? subjects.filter(
                                                              (s) => s.education_program_id === nextGroup.education_program_id,
                                                          )
                                                        : subjects;
                                                    assignForm.setData((prev) => ({
                                                        ...prev,
                                                        study_group_id: e.target.value,
                                                        subject_id: String(nextSubjects[0]?.id ?? ''),
                                                        skk_weight: String(nextSubjects[0]?.default_skk_weight ?? 2),
                                                    }));
                                                }}
                                            >
                                                {studyGroups.map((g) => (
                                                    <option key={g.id} value={g.id}>
                                                        {g.name} ({g.program_name})
                                                    </option>
                                                ))}
                                            </SelectNative>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="as-sub" required>Mata Pelajaran</FieldLabel>
                                            <SelectNative
                                                id="as-sub"
                                                value={assignForm.data.subject_id}
                                                onChange={(e) => {
                                                    const sub = subjects.find((s) => String(s.id) === e.target.value);
                                                    assignForm.setData((prev) => ({
                                                        ...prev,
                                                        subject_id: e.target.value,
                                                        skk_weight: String(sub?.default_skk_weight ?? prev.skk_weight),
                                                    }));
                                                }}
                                            >
                                                {filteredSubjects.map((sub) => (
                                                    <option key={sub.id} value={sub.id}>
                                                        [{sub.code}] {sub.name} ({labelKategoriMapel(sub.group_category)})
                                                    </option>
                                                ))}
                                            </SelectNative>
                                            <FieldError message={assignForm.errors.subject_id} />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="as-skk" required>Bobot SKK</FieldLabel>
                                            <Input
                                                id="as-skk"
                                                type="text"
                                                inputMode="numeric"
                                                value={assignForm.data.skk_weight}
                                                onChange={(e) =>
                                                    assignForm.setData('skk_weight', e.target.value.replace(/\D/g, ''))
                                                }
                                                required
                                            />
                                        </div>
                                        <div>
                                            <FieldLabel htmlFor="as-hours" required>Rencana Jam / Minggu</FieldLabel>
                                            <Input
                                                id="as-hours"
                                                type="text"
                                                inputMode="decimal"
                                                value={assignForm.data.planned_weekly_hours}
                                                onChange={(e) => assignForm.setData('planned_weekly_hours', e.target.value)}
                                                required
                                            />
                                            <FieldError message={assignForm.errors.planned_weekly_hours} />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <FieldLabel htmlFor="as-mode" required>Modus Pembelajaran</FieldLabel>
                                            <SelectNative
                                                id="as-mode"
                                                value={assignForm.data.learning_mode}
                                                onChange={(e) => assignForm.setData('learning_mode', e.target.value)}
                                            >
                                                <option value="tatap_muka">Tatap Muka</option>
                                                <option value="tutorial">Tutorial</option>
                                                <option value="mandiri">Mandiri / Daring</option>
                                                <option value="campuran">Campuran</option>
                                            </SelectNative>
                                        </div>
                                    </div>
                                    <Button type="submit" size="sm" disabled={assignForm.processing}>
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        {assignForm.processing ? 'Menyimpan...' : 'Tambahkan Penugasan'}
                                    </Button>
                                </form>
                            )}
                        </Card>
                    </div>
                </div>
            </div>

            {/* Quick Add Subject Modal */}
            <Dialog open={subjectModalOpen} onOpenChange={setSubjectModalOpen}>
                <DialogContent
                    title="Tambah Mata Pelajaran Baru"
                    description="Tambahkan mata pelajaran umum, pemberdayaan, atau keterampilan ke katalog kurikulum PKBM."
                >
                    <form onSubmit={handleCreateSubject} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="sub-prog" required>Program Pendidikan</FieldLabel>
                            <SelectNative
                                id="sub-prog"
                                value={subjectForm.data.education_program_id}
                                onChange={(e) => subjectForm.setData('education_program_id', e.target.value)}
                            >
                                {programs.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.name}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="sub-code" required>Kode Mapel</FieldLabel>
                                <Input
                                    id="sub-code"
                                    value={subjectForm.data.code}
                                    onChange={(e) => subjectForm.setData('code', e.target.value.toUpperCase())}
                                    placeholder="PC-EKO"
                                    required
                                />
                                <FieldError message={subjectForm.errors.code} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="sub-skk" required>Bobot SKK Default</FieldLabel>
                                <Input
                                    id="sub-skk"
                                    type="text"
                                    inputMode="numeric"
                                    value={subjectForm.data.default_skk_weight}
                                    onChange={(e) =>
                                        subjectForm.setData('default_skk_weight', e.target.value.replace(/\D/g, ''))
                                    }
                                    required
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="sub-name" required>Nama Mata Pelajaran</FieldLabel>
                            <Input
                                id="sub-name"
                                value={subjectForm.data.name}
                                onChange={(e) => subjectForm.setData('name', e.target.value)}
                                placeholder="Ekonomi & Kewirausahaan"
                                required
                            />
                        </div>
                        <div>
                            <FieldLabel htmlFor="sub-cat" required>Kelompok Kurikulum</FieldLabel>
                            <SelectNative
                                id="sub-cat"
                                value={subjectForm.data.group_category}
                                onChange={(e) => subjectForm.setData('group_category', e.target.value)}
                            >
                                <option value="umum">Mata Pelajaran Umum</option>
                                <option value="pemberdayaan">Pemberdayaan</option>
                                <option value="keterampilan">Keterampilan</option>
                                <option value="keaksaraan">Keaksaraan</option>
                            </SelectNative>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setSubjectModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={subjectForm.processing}>
                                Simpan Mapel
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
