import { router, useForm } from '@inertiajs/react';
import { Edit3, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { labelModusBelajar } from '@/lib/utils';

interface StudyGroupRow {
    id: number;
    academic_year_id: number;
    academic_year_name: string;
    education_program_id: number;
    program_name: string;
    program_level_id: number;
    level_name: string;
    homeroom_tutor_id: number | null;
    homeroom_tutor_name: string | null;
    code: string;
    name: string;
    default_learning_mode: string;
    capacity: number;
    active_students_count: number;
    teaching_assignments_count: number;
    is_active: boolean;
}

interface StudyGroupsIndexProps {
    studyGroups: StudyGroupRow[];
    academicYears: Array<{ id: number; name: string }>;
    programs: Array<{
        id: number;
        name: string;
        code: string;
        levels: Array<{ id: number; education_program_id: number; name: string }>;
    }>;
    tutors: Array<{ id: number; display_name: string; specialization: string }>;
    filters: {
        cari: string;
        program_id: string | number;
        academic_year_id: string | number;
    };
    canManage: boolean;
}

export default function AdminStudyGroupsIndex({
    studyGroups,
    academicYears,
    programs,
    tutors,
    filters,
    canManage,
}: StudyGroupsIndexProps) {
    const [cari, setCari] = useState(filters.cari);
    const [programId, setProgramId] = useState(String(filters.program_id || ''));
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<StudyGroupRow | null>(null);

    const firstProgram = programs[0];

    const form = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        education_program_id: String(firstProgram?.id ?? ''),
        program_level_id: String(firstProgram?.levels[0]?.id ?? ''),
        homeroom_tutor_id: '',
        code: '',
        name: '',
        default_learning_mode: 'tutorial',
        capacity: '30',
        is_active: true,
    });

    const selectedProgram = programs.find((p) => String(p.id) === form.data.education_program_id);

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/rombel',
            {
                cari: cari || undefined,
                program_id: programId || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const openCreate = (): void => {
        setEditing(null);
        form.setData({
            academic_year_id: String(academicYears[0]?.id ?? ''),
            education_program_id: String(firstProgram?.id ?? ''),
            program_level_id: String(firstProgram?.levels[0]?.id ?? ''),
            homeroom_tutor_id: '',
            code: '',
            name: '',
            default_learning_mode: 'tutorial',
            capacity: '30',
            is_active: true,
        });
        form.clearErrors();
        setDialogOpen(true);
    };

    const openEdit = (group: StudyGroupRow): void => {
        setEditing(group);
        form.setData({
            academic_year_id: String(group.academic_year_id),
            education_program_id: String(group.education_program_id),
            program_level_id: String(group.program_level_id),
            homeroom_tutor_id: group.homeroom_tutor_id ? String(group.homeroom_tutor_id) : '',
            code: group.code,
            name: group.name,
            default_learning_mode: group.default_learning_mode,
            capacity: String(group.capacity),
            is_active: group.is_active,
        });
        form.clearErrors();
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/rombel/${editing.id}`, { onSuccess: () => setDialogOpen(false) });
        } else {
            form.post('/admin/rombel', { onSuccess: () => setDialogOpen(false) });
        }
    };

    return (
        <AdminLayout>
            <SeoHead title="Rombongan Belajar (Rombel)" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Rombongan Belajar (Rombel)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pengelolaan rombel Paket A, B, C, Keaksaraan, dan Kursus beserta Wali Rombel, kuota kapasitas, dan modus belajar utama.
                        </p>
                    </div>
                    {canManage && (
                        <Button type="button" size="sm" onClick={openCreate}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Buat Rombel Baru
                        </Button>
                    )}
                </div>

                <Card className="p-5 space-y-5">
                    <search aria-label="Filter Rombongan Belajar">
                        <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                            <div className="md:col-span-5">
                                <Input
                                    value={cari}
                                    onChange={(e) => setCari(e.target.value)}
                                    placeholder="Cari kode atau nama rombel..."
                                    aria-label="Kata kunci rombel"
                                />
                            </div>
                            <div className="md:col-span-4">
                                <SelectNative
                                    value={programId}
                                    onChange={(e) => setProgramId(e.target.value)}
                                    aria-label="Filter program pendidikan"
                                >
                                    <option value="">Semua Program Pendidikan</option>
                                    {programs.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="flex gap-2 md:col-span-3">
                                <Button type="submit" className="flex-1">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                    Filter
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setCari('');
                                        setProgramId('');
                                        router.get('/admin/rombel', {}, { preserveState: true, replace: true });
                                    }}
                                >
                                    Reset
                                </Button>
                            </div>
                        </form>
                    </search>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Kode &amp; Nama Rombel</th>
                                    <th className="px-3 py-3">Program &amp; Fase</th>
                                    <th className="px-3 py-3">Wali Rombel</th>
                                    <th className="px-3 py-3">Kapasitas WB</th>
                                    <th className="px-3 py-3">Modus &amp; Status</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {studyGroups.map((group) => {
                                    const pct = Math.min(
                                        100,
                                        Math.round((group.active_students_count / Math.max(1, group.capacity)) * 100),
                                    );

                                    return (
                                        <tr key={group.id} className="hover:bg-slate-50/80">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">{group.code}</p>
                                                <p className="font-semibold text-slate-900">{group.name}</p>
                                                <p className="text-[11px] text-slate-500">{group.academic_year_name}</p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-medium text-slate-900">{group.program_name}</p>
                                                <p className="text-xs text-slate-500">{group.level_name}</p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs text-slate-700">
                                                {group.homeroom_tutor_name || (
                                                    <span className="text-slate-400">Belum ditetapkan</span>
                                                )}
                                                <p className="mt-0.5 text-[11px] text-slate-500">
                                                    {group.teaching_assignments_count} mapel terpasang
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top min-w-36">
                                                <div className="flex justify-between font-mono text-xs font-semibold tabular-nums">
                                                    <span>{group.active_students_count} WB</span>
                                                    <span className="text-slate-500">/ {group.capacity}</span>
                                                </div>
                                                <div className="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                                    <div
                                                        className={`h-full rounded-full ${
                                                            pct >= 90 ? 'bg-[#B85D19]' : 'bg-[#14533D]'
                                                        }`}
                                                        style={{ width: `${pct}%` }}
                                                    />
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                <div>
                                                    <Badge tone={group.is_active ? 'success' : 'neutral'}>
                                                        {group.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                </div>
                                                <p className="text-xs text-slate-600">
                                                    {labelModusBelajar(group.default_learning_mode)}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                {canManage && (
                                                    <div className="inline-flex gap-1">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => openEdit(group)}
                                                        >
                                                            <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Ubah
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Hapus rombel ${group.name}`}
                                                            onClick={() =>
                                                                router.delete(`/admin/rombel/${group.id}`, {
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
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent
                    title={editing ? `Ubah Rombel ${editing.name}` : 'Buat Rombongan Belajar Baru'}
                    description="Tetapkan program, fase, Wali Rombel, dan kuota kapasitas kelas."
                >
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="sg-ay" required>Tahun Ajaran</FieldLabel>
                                <SelectNative
                                    id="sg-ay"
                                    value={form.data.academic_year_id}
                                    onChange={(e) => form.setData('academic_year_id', e.target.value)}
                                >
                                    {academicYears.map((ay) => (
                                        <option key={ay.id} value={ay.id}>
                                            {ay.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sg-code" required>Kode Rombel</FieldLabel>
                                <Input
                                    id="sg-code"
                                    value={form.data.code}
                                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                                    placeholder="RMB-PC-E2"
                                    required
                                />
                                <FieldError message={form.errors.code} />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="sg-name" required>Nama Rombel</FieldLabel>
                                <Input
                                    id="sg-name"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="Paket C — Fase E Reguler Akhir Pekan"
                                    required
                                />
                                <FieldError message={form.errors.name} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="sg-prog" required>Program Pendidikan</FieldLabel>
                                <SelectNative
                                    id="sg-prog"
                                    value={form.data.education_program_id}
                                    onChange={(e) => {
                                        const next = programs.find((p) => String(p.id) === e.target.value);
                                        form.setData((prev) => ({
                                            ...prev,
                                            education_program_id: e.target.value,
                                            program_level_id: String(next?.levels[0]?.id ?? ''),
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
                                <FieldLabel htmlFor="sg-lvl" required>Tingkatan / Fase</FieldLabel>
                                <SelectNative
                                    id="sg-lvl"
                                    value={form.data.program_level_id}
                                    onChange={(e) => form.setData('program_level_id', e.target.value)}
                                >
                                    {(selectedProgram?.levels ?? []).map((lvl) => (
                                        <option key={lvl.id} value={lvl.id}>
                                            {lvl.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="sg-tutor">Wali Rombel</FieldLabel>
                                <SelectNative
                                    id="sg-tutor"
                                    value={form.data.homeroom_tutor_id}
                                    onChange={(e) => form.setData('homeroom_tutor_id', e.target.value)}
                                >
                                    <option value="">-- Belum Ditetapkan --</option>
                                    {tutors.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.display_name} ({t.specialization})
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sg-mode" required>Modus Belajar Utama</FieldLabel>
                                <SelectNative
                                    id="sg-mode"
                                    value={form.data.default_learning_mode}
                                    onChange={(e) => form.setData('default_learning_mode', e.target.value)}
                                >
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="mandiri">Mandiri / Daring</option>
                                    <option value="campuran">Campuran</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="sg-cap" required>Kuota Kapasitas WB</FieldLabel>
                                <Input
                                    id="sg-cap"
                                    type="text"
                                    inputMode="numeric"
                                    value={form.data.capacity}
                                    onChange={(e) => form.setData('capacity', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                                <FieldError message={form.errors.capacity} />
                            </div>
                        </div>

                        <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                            />
                            Rombel aktif menerima Warga Belajar
                        </label>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan Rombel'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
