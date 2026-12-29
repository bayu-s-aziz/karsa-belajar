import { router, useForm } from '@inertiajs/react';
import { CalendarClock, Edit3, MapPin, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { labelHari, labelModusBelajar } from '@/lib/utils';

interface ScheduleRow {
    id: number;
    teaching_assignment_id: number;
    facility_id: number | null;
    facility_name: string | null;
    day_of_week: number;
    day_name: string;
    starts_time: string;
    ends_time: string;
    learning_mode: string;
    meeting_url_or_location: string;
    notes: string;
    is_active: boolean;
    study_group_name: string;
    program_name: string;
    subject_code: string;
    subject_name: string;
    skk_weight: number;
    tutor_name: string;
}

interface SchedulesProps {
    schedules: ScheduleRow[];
    teachingAssignments: Array<{ id: number; label: string; learning_mode: string }>;
    facilities: Array<{ id: number; code: string; name: string; capacity: number | null }>;
    semesters: Array<{ id: number; label: string; is_active: boolean }>;
    studyGroups: Array<{ id: number; name: string; code: string }>;
    tutors: Array<{ id: number; display_name: string }>;
    filters: {
        semester_id: string | number;
        study_group_id: string | number;
        tutor_id: string | number;
        modus: string;
        hari: string | number;
    };
    canManage: boolean;
}

export default function AdminAcademicSchedules({
    schedules,
    teachingAssignments,
    facilities,
    semesters,
    studyGroups,
    tutors,
    filters,
    canManage,
}: SchedulesProps) {
    const [semesterId, setSemesterId] = useState(String(filters.semester_id || ''));
    const [studyGroupId, setStudyGroupId] = useState(String(filters.study_group_id || ''));
    const [tutorId, setTutorId] = useState(String(filters.tutor_id || ''));
    const [modus, setModus] = useState(filters.modus);
    const [hari, setHari] = useState(String(filters.hari || ''));

    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<ScheduleRow | null>(null);

    const form = useForm({
        teaching_assignment_id: String(teachingAssignments[0]?.id ?? ''),
        facility_id: '',
        day_of_week: '6',
        starts_time: '09:00',
        ends_time: '11:00',
        learning_mode: 'tutorial',
        meeting_url_or_location: '',
        notes: '',
        is_active: true,
    });

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/akademik/jadwal',
            {
                semester_id: semesterId || undefined,
                study_group_id: studyGroupId || undefined,
                tutor_id: tutorId || undefined,
                modus: modus || undefined,
                hari: hari || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            teaching_assignment_id: String(teachingAssignments[0]?.id ?? ''),
            facility_id: '',
            day_of_week: '6',
            starts_time: '09:00',
            ends_time: '11:00',
            learning_mode: 'tutorial',
            meeting_url_or_location: '',
            notes: '',
            is_active: true,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: ScheduleRow): void => {
        setEditing(row);
        form.setData({
            teaching_assignment_id: String(row.teaching_assignment_id),
            facility_id: row.facility_id ? String(row.facility_id) : '',
            day_of_week: String(row.day_of_week),
            starts_time: row.starts_time,
            ends_time: row.ends_time,
            learning_mode: row.learning_mode,
            meeting_url_or_location: row.meeting_url_or_location,
            notes: row.notes,
            is_active: row.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/akademik/jadwal/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/admin/akademik/jadwal', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <AdminLayout>
            <SeoHead title="Jadwal Belajar 3 Modus PKBM" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Penjadwalan Belajar Fleksibel (3 Modus)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Atur jadwal kelas Tatap Muka, Tutorial (malam/akhir pekan), dan Mandiri/Daring dengan deteksi anti-bentrok Tutor, Rombel, dan Ruang Belajar.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" size="sm" onClick={openCreate}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Tambah Slot Jadwal
                        </Button>
                    )}
                </div>

                <Card className="p-5 space-y-5">
                    <search aria-label="Filter Jadwal Belajar">
                        <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-3">
                                <SelectNative value={semesterId} onChange={(e) => setSemesterId(e.target.value)} aria-label="Semester">
                                    {semesters.map((s) => (
                                        <option key={s.id} value={s.id}>{s.label}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-3">
                                <SelectNative value={studyGroupId} onChange={(e) => setStudyGroupId(e.target.value)} aria-label="Rombel">
                                    <option value="">Semua Rombel</option>
                                    {studyGroups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative value={tutorId} onChange={(e) => setTutorId(e.target.value)} aria-label="Tutor">
                                    <option value="">Semua Tutor</option>
                                    {tutors.map((t) => (
                                        <option key={t.id} value={t.id}>{t.display_name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="md:col-span-2">
                                <SelectNative value={modus} onChange={(e) => setModus(e.target.value)} aria-label="Modus Belajar">
                                    <option value="">Semua Modus</option>
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="mandiri">Mandiri / Daring</option>
                                </SelectNative>
                            </div>
                            <div className="flex gap-2 md:col-span-2">
                                <SelectNative value={hari} onChange={(e) => setHari(e.target.value)} aria-label="Hari">
                                    <option value="">Hari</option>
                                    {[1, 2, 3, 4, 5, 6, 7].map((d) => (
                                        <option key={d} value={d}>{labelHari(d)}</option>
                                    ))}
                                </SelectNative>
                                <Button type="submit" size="icon" aria-label="Terapkan filter">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                </Button>
                            </div>
                        </form>
                    </search>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Hari &amp; Waktu</th>
                                    <th className="px-3 py-3">Rombel &amp; Mata Pelajaran</th>
                                    <th className="px-3 py-3">Tutor Pengampu</th>
                                    <th className="px-3 py-3">Modus &amp; Ruang / Lokasi</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {schedules.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-3 py-8 text-center text-sm text-slate-500">
                                            Belum ada slot jadwal yang sesuai filter.
                                        </td>
                                    </tr>
                                ) : (
                                    schedules.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="px-3 py-3 align-top whitespace-nowrap">
                                                <p className="font-bold text-slate-900">{row.day_name}</p>
                                                <p className="font-mono text-xs text-[#14533D] tabular-nums">
                                                    {row.starts_time} – {row.ends_time} WIB
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">{row.subject_name}</p>
                                                <p className="text-xs text-slate-600">
                                                    {row.study_group_name} &bull; {row.skk_weight} SKK
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs font-medium text-slate-800">
                                                {row.tutor_name}
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                <Badge
                                                    tone={
                                                        row.learning_mode === 'tatap_muka'
                                                            ? 'primary'
                                                            : row.learning_mode === 'tutorial'
                                                              ? 'accent'
                                                              : 'info'
                                                    }
                                                >
                                                    {labelModusBelajar(row.learning_mode)}
                                                </Badge>
                                                <p className="flex items-center gap-1 text-xs text-slate-600">
                                                    <MapPin className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                                                    {row.facility_name || row.meeting_url_or_location || 'Belajar Mandiri / Fleksibel'}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                {canManage && (
                                                    <div className="inline-flex gap-1">
                                                        <Button type="button" variant="outline" size="sm" onClick={() => openEdit(row)}>
                                                            <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Ubah
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Hapus jadwal ${row.subject_name}`}
                                                            onClick={() =>
                                                                router.delete(`/admin/akademik/jadwal/${row.id}`, {
                                                                    preserveScroll: true,
                                                                })
                                                            }
                                                        >
                                                            <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                                        </Button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent
                    title={editing ? 'Ubah Slot Jadwal Belajar' : 'Tambah Slot Jadwal Belajar'}
                    description="Sistem otomatis mendeteksi bentrok jadwal Tutor, Rombel, maupun Ruang Belajar."
                    maxWidth="max-w-2xl"
                >
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="sc-assign" required>Penugasan Kelas (Rombel — Mapel — Tutor)</FieldLabel>
                            <SelectNative
                                id="sc-assign"
                                value={form.data.teaching_assignment_id}
                                onChange={(e) => form.setData('teaching_assignment_id', e.target.value)}
                                required
                            >
                                {teachingAssignments.map((a) => (
                                    <option key={a.id} value={a.id}>{a.label}</option>
                                ))}
                            </SelectNative>
                            <FieldError message={form.errors.teaching_assignment_id} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="sc-day" required>Hari</FieldLabel>
                                <SelectNative
                                    id="sc-day"
                                    value={form.data.day_of_week}
                                    onChange={(e) => form.setData('day_of_week', e.target.value)}
                                >
                                    {[1, 2, 3, 4, 5, 6, 7].map((d) => (
                                        <option key={d} value={d}>{labelHari(d)}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sc-start" required>Jam Mulai (WIB)</FieldLabel>
                                <Input
                                    id="sc-start"
                                    type="time"
                                    value={form.data.starts_time}
                                    onChange={(e) => form.setData('starts_time', e.target.value)}
                                    required
                                />
                                <FieldError message={form.errors.starts_time} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="sc-end" required>Jam Selesai (WIB)</FieldLabel>
                                <Input
                                    id="sc-end"
                                    type="time"
                                    value={form.data.ends_time}
                                    onChange={(e) => form.setData('ends_time', e.target.value)}
                                    required
                                />
                                <FieldError message={form.errors.ends_time} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="sc-mode" required>Modus Pembelajaran</FieldLabel>
                                <SelectNative
                                    id="sc-mode"
                                    value={form.data.learning_mode}
                                    onChange={(e) => form.setData('learning_mode', e.target.value)}
                                >
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="mandiri">Mandiri / Daring</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sc-room">Ruang Belajar / Lab (opsional untuk Daring)</FieldLabel>
                                <SelectNative
                                    id="sc-room"
                                    value={form.data.facility_id}
                                    onChange={(e) => form.setData('facility_id', e.target.value)}
                                >
                                    <option value="">-- Tanpa Ruang Fisik / Daring --</option>
                                    {facilities.map((f) => (
                                        <option key={f.id} value={f.id}>
                                            {f.name} ({f.code})
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={form.errors.facility_id} />
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="sc-loc">Tautan Daring / Lokasi Komunitas (opsional)</FieldLabel>
                            <Input
                                id="sc-loc"
                                value={form.data.meeting_url_or_location}
                                onChange={(e) => form.setData('meeting_url_or_location', e.target.value)}
                                placeholder="Mis. https://meet.google.com/... atau Aula Kelurahan"
                            />
                        </div>

                        <div>
                            <FieldLabel htmlFor="sc-notes">Catatan Jadwal</FieldLabel>
                            <Input
                                id="sc-notes"
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                                placeholder="Mis. Bawa modul cetak Unit 2"
                            />
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>
                                <CalendarClock className="h-4 w-4" aria-hidden="true" />
                                {form.processing ? 'Memeriksa & Menyimpan...' : 'Simpan Jadwal'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
