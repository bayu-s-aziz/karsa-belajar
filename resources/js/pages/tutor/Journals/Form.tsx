import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCheck, Save } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { labelModusBelajar } from '@/lib/utils';

interface RosterEntry {
    student_id: number;
    nis_local: string;
    full_name: string;
    gender: string;
    preferred_learning_mode: string;
    status: string;
    note: string;
}

interface AssignmentOption {
    id: number;
    label: string;
    learning_mode: string;
    schedules: Array<{
        id: number;
        label: string;
        starts_time: string;
        ends_time: string;
        learning_mode: string;
    }>;
}

interface JournalFormProps {
    mode: 'create' | 'edit';
    journal: {
        id: number;
        teaching_assignment_id: number;
        class_schedule_id: number | null;
        meeting_number: number;
        session_date: string;
        starts_time: string;
        ends_time: string;
        learning_mode: string;
        duration_hours: string;
        topic: string;
        activity_summary: string;
        obstacles_notes: string;
    } | null;
    assignments: AssignmentOption[];
    selectedAssignmentId: number | null;
    selectedScheduleId: number | null;
    defaultValues: {
        meeting_number: number;
        session_date: string;
        starts_time: string;
        ends_time: string;
        learning_mode: string;
        duration_hours: string;
    };
    roster: RosterEntry[];
}

const ATTENDANCE_OPTIONS = [
    ['hadir', 'Hadir', 'border-emerald-300 bg-emerald-50 text-emerald-900'],
    ['izin', 'Izin', 'border-blue-300 bg-blue-50 text-blue-900'],
    ['sakit', 'Sakit', 'border-amber-300 bg-amber-50 text-amber-900'],
    ['alfa', 'Alfa', 'border-red-300 bg-red-50 text-red-900'],
] as const;

export default function TutorJournalForm({
    mode,
    journal,
    assignments,
    selectedAssignmentId,
    selectedScheduleId,
    defaultValues,
    roster,
}: JournalFormProps) {
    const form = useForm({
        teaching_assignment_id: String(journal?.teaching_assignment_id ?? selectedAssignmentId ?? ''),
        class_schedule_id: String(journal?.class_schedule_id ?? selectedScheduleId ?? ''),
        meeting_number: String(journal?.meeting_number ?? defaultValues.meeting_number),
        session_date: journal?.session_date ?? defaultValues.session_date,
        starts_time: journal?.starts_time ?? defaultValues.starts_time,
        ends_time: journal?.ends_time ?? defaultValues.ends_time,
        learning_mode: journal?.learning_mode ?? defaultValues.learning_mode,
        duration_hours: journal?.duration_hours ?? defaultValues.duration_hours,
        topic: journal?.topic ?? '',
        activity_summary: journal?.activity_summary ?? '',
        obstacles_notes: journal?.obstacles_notes ?? '',
        attendances: roster.map((r) => ({
            student_id: r.student_id,
            status: r.status,
            note: r.note,
        })),
    });

    const selectedAssignment = assignments.find((a) => String(a.id) === form.data.teaching_assignment_id);

    const markAllPresent = (): void => {
        form.setData(
            'attendances',
            form.data.attendances.map((a) => ({ ...a, status: 'hadir' })),
        );
    };

    const setStudentAttendance = (studentId: number, patch: { status?: string; note?: string }): void => {
        form.setData(
            'attendances',
            form.data.attendances.map((row) => (row.student_id === studentId ? { ...row, ...patch } : row)),
        );
    };

    const handleAssignmentSwitch = (nextAssignmentId: string): void => {
        router.get('/tutor/jurnal/tambah', { teaching_assignment_id: nextAssignmentId }, { replace: true });
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        if (mode === 'edit' && journal) {
            form.put(`/tutor/jurnal/${journal.id}`);
        } else {
            form.post('/tutor/jurnal');
        }
    };

    const presentCount = form.data.attendances.filter((a) => a.status === 'hadir').length;
    const excusedCount = form.data.attendances.filter((a) => a.status === 'izin').length;
    const sickCount = form.data.attendances.filter((a) => a.status === 'sakit').length;
    const absentCount = form.data.attendances.filter((a) => a.status === 'alfa').length;

    return (
        <TutorLayout>
            <SeoHead title={mode === 'edit' ? 'Ubah Jurnal & Presensi' : 'Input Jurnal & Presensi Cepat'} />

            <div className="mx-auto max-w-5xl space-y-6">
                <div>
                    <Link
                        href="/tutor/jurnal"
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        Kembali ke Daftar Jurnal Mengajar
                    </Link>
                    <h1 className="mt-2 text-2xl font-bold text-slate-900">
                        {mode === 'edit'
                            ? `Ubah Jurnal Pertemuan #${journal?.meeting_number}`
                            : 'Input Cepat Jurnal Pertemuan & Presensi WB'}
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Catat modus belajar, topik materi, dan kehadiran seluruh Warga Belajar Rombel dalam satu layar.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    <Card className="p-6 space-y-4">
                        <h2 className="text-base font-bold text-slate-900">1. Detail Pertemuan &amp; Materi Ajar</h2>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="jn-assign" required>Kelas &amp; Mata Pelajaran Ampuan</FieldLabel>
                                <SelectNative
                                    id="jn-assign"
                                    value={form.data.teaching_assignment_id}
                                    disabled={mode === 'edit'}
                                    onChange={(e) => handleAssignmentSwitch(e.target.value)}
                                >
                                    {assignments.map((a) => (
                                        <option key={a.id} value={a.id}>{a.label}</option>
                                    ))}
                                </SelectNative>
                                <FieldError message={form.errors.teaching_assignment_id} />
                            </div>

                            {selectedAssignment && selectedAssignment.schedules.length > 0 && (
                                <div className="sm:col-span-2">
                                    <FieldLabel htmlFor="jn-sched">Referensi Slot Jadwal (opsional)</FieldLabel>
                                    <SelectNative
                                        id="jn-sched"
                                        value={form.data.class_schedule_id}
                                        onChange={(e) => {
                                            const sch = selectedAssignment.schedules.find(
                                                (s) => String(s.id) === e.target.value,
                                            );
                                            form.setData((prev) => ({
                                                ...prev,
                                                class_schedule_id: e.target.value,
                                                starts_time: sch?.starts_time ?? prev.starts_time,
                                                ends_time: sch?.ends_time ?? prev.ends_time,
                                                learning_mode: sch?.learning_mode ?? prev.learning_mode,
                                            }));
                                        }}
                                    >
                                        <option value="">-- Pertemuan Tambahan / Di Luar Jadwal Tetap --</option>
                                        {selectedAssignment.schedules.map((s) => (
                                            <option key={s.id} value={s.id}>
                                                {s.label} ({labelModusBelajar(s.learning_mode)})
                                            </option>
                                        ))}
                                    </SelectNative>
                                </div>
                            )}

                            <div>
                                <FieldLabel htmlFor="jn-meet" required>Pertemuan Ke-</FieldLabel>
                                <Input
                                    id="jn-meet"
                                    type="text"
                                    inputMode="numeric"
                                    value={form.data.meeting_number}
                                    onChange={(e) => form.setData('meeting_number', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                                <FieldError message={form.errors.meeting_number} />
                            </div>

                            <div>
                                <FieldLabel htmlFor="jn-date" required>Tanggal Pertemuan</FieldLabel>
                                <Input
                                    id="jn-date"
                                    type="date"
                                    value={form.data.session_date}
                                    onChange={(e) => form.setData('session_date', e.target.value)}
                                    required
                                />
                                <FieldError message={form.errors.session_date} />
                            </div>

                            <div>
                                <FieldLabel htmlFor="jn-mode" required>Modus Pembelajaran Terlaksana</FieldLabel>
                                <SelectNative
                                    id="jn-mode"
                                    value={form.data.learning_mode}
                                    onChange={(e) => form.setData('learning_mode', e.target.value)}
                                >
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="mandiri">Mandiri / Daring</option>
                                </SelectNative>
                            </div>

                            <div className="grid grid-cols-3 gap-2">
                                <div>
                                    <FieldLabel htmlFor="jn-start">Mulai</FieldLabel>
                                    <Input
                                        id="jn-start"
                                        type="time"
                                        value={form.data.starts_time}
                                        onChange={(e) => form.setData('starts_time', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="jn-end">Selesai</FieldLabel>
                                    <Input
                                        id="jn-end"
                                        type="time"
                                        value={form.data.ends_time}
                                        onChange={(e) => form.setData('ends_time', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="jn-dur" required>Durasi (Jam)</FieldLabel>
                                    <Input
                                        id="jn-dur"
                                        type="text"
                                        inputMode="decimal"
                                        value={form.data.duration_hours}
                                        onChange={(e) => form.setData('duration_hours', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="jn-topic" required>Topik / Materi Pokok</FieldLabel>
                                <Input
                                    id="jn-topic"
                                    value={form.data.topic}
                                    onChange={(e) => form.setData('topic', e.target.value)}
                                    placeholder="Mis. Persamaan Linear & Perhitungan Harga Pokok Produksi UMKM"
                                    required
                                />
                                <FieldError message={form.errors.topic} />
                            </div>

                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="jn-summary" required>Ringkasan Aktivitas &amp; Capaian Belajar</FieldLabel>
                                <Textarea
                                    id="jn-summary"
                                    value={form.data.activity_summary}
                                    onChange={(e) => form.setData('activity_summary', e.target.value)}
                                    placeholder="Tuliskan alur kegiatan belajar, praktik latihan, dan respons Warga Belajar..."
                                    required
                                />
                                <FieldError message={form.errors.activity_summary} />
                            </div>

                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="jn-obs">Kendala / Tindak Lanjut Pendampingan (opsional)</FieldLabel>
                                <Input
                                    id="jn-obs"
                                    value={form.data.obstacles_notes}
                                    onChange={(e) => form.setData('obstacles_notes', e.target.value)}
                                    placeholder="Mis. 2 WB pekerja shift malam menyusul lewat modul mandiri."
                                />
                            </div>
                        </div>
                    </Card>

                    {/* Fast Bulk Attendance */}
                    <Card className="p-6 space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="text-base font-bold text-slate-900">
                                    2. Presensi Cepat Warga Belajar ({roster.length} WB Aktif)
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600 tabular-nums">
                                    Rekap sementara: <strong className="text-emerald-700">{presentCount} Hadir</strong> &bull;{' '}
                                    <strong className="text-blue-700">{excusedCount} Izin</strong> &bull;{' '}
                                    <strong className="text-amber-700">{sickCount} Sakit</strong> &bull;{' '}
                                    <strong className="text-red-700">{absentCount} Alfa</strong>
                                </p>
                            </div>
                            <Button type="button" variant="outline" size="sm" onClick={markAllPresent}>
                                <CheckCheck className="h-4 w-4" aria-hidden="true" />
                                Tandai Semua Hadir
                            </Button>
                        </div>

                        <FieldError message={form.errors.attendances} />

                        {roster.length === 0 ? (
                            <p className="py-6 text-center text-sm text-slate-500">
                                Tidak ada Warga Belajar aktif pada rombel kelas ini.
                            </p>
                        ) : (
                            <div className="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                {roster.map((student, index) => {
                                    const current = form.data.attendances.find((a) => a.student_id === student.student_id);
                                    const currentStatus = current?.status ?? 'hadir';

                                    return (
                                        <div
                                            key={student.student_id}
                                            className="grid gap-3 p-3.5 md:grid-cols-12 md:items-center"
                                        >
                                            <div className="md:col-span-4">
                                                <p className="text-sm font-semibold text-slate-900">
                                                    {index + 1}. {student.full_name}
                                                </p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    {student.nis_local} &bull; {student.gender} &bull;{' '}
                                                    <Badge tone="neutral">{labelModusBelajar(student.preferred_learning_mode)}</Badge>
                                                </p>
                                            </div>

                                            <fieldset className="md:col-span-5">
                                                <legend className="sr-only">Status kehadiran {student.full_name}</legend>
                                                <div className="grid grid-cols-4 gap-1.5">
                                                    {ATTENDANCE_OPTIONS.map(([val, label, activeClasses]) => {
                                                        const checked = currentStatus === val;

                                                        return (
                                                            <label
                                                                key={val}
                                                                className={`flex cursor-pointer items-center justify-center gap-1 rounded-lg border px-2 py-1.5 text-xs font-semibold transition-colors ${
                                                                    checked
                                                                        ? activeClasses
                                                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                                                }`}
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    name={`att-${student.student_id}`}
                                                                    value={val}
                                                                    checked={checked}
                                                                    onChange={() =>
                                                                        setStudentAttendance(student.student_id, {
                                                                            status: val,
                                                                        })
                                                                    }
                                                                    className="h-3.5 w-3.5"
                                                                />
                                                                <span>{label}</span>
                                                            </label>
                                                        );
                                                    })}
                                                </div>
                                            </fieldset>

                                            <div className="md:col-span-3">
                                                <Input
                                                    aria-label={`Catatan kehadiran ${student.full_name}`}
                                                    value={current?.note ?? ''}
                                                    onChange={(e) =>
                                                        setStudentAttendance(student.student_id, {
                                                            note: e.target.value,
                                                        })
                                                    }
                                                    placeholder="Catatan singkat (opsional)"
                                                    className="h-9 text-xs"
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </Card>

                    <div className="flex justify-end gap-3">
                        <Button asChild variant="outline">
                            <Link href="/tutor/jurnal">Batal</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing || roster.length === 0}>
                            <Save className="h-4 w-4" aria-hidden="true" />
                            {form.processing ? 'Menyimpan...' : 'Simpan Jurnal & Presensi'}
                        </Button>
                    </div>
                </form>
            </div>
        </TutorLayout>
    );
}
