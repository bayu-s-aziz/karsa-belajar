import { router, useForm } from '@inertiajs/react';
import { BookPlus, Edit3, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { labelKategoriMapel } from '@/lib/utils';

interface SubjectItem {
    id: number;
    education_program_id: number;
    code: string;
    name: string;
    group_category: string;
    default_skk_weight: number;
    sort_order: number;
    is_active: boolean;
    teaching_assignments_count: number;
    skk_allocations_count: number;
}

interface AllocationItem {
    id: number;
    program_level_id: number;
    subject_id: number;
    subject_code: string;
    subject_name: string;
    subject_category: string;
    skk_target: number;
    recommended_face_to_face_hours: number;
    recommended_tutorial_hours: number;
    recommended_independent_hours: number;
    learning_outcomes_summary: string;
    is_mandatory: boolean;
}

interface CurriculumProps {
    programs: Array<{
        id: number;
        code: string;
        name: string;
        equivalency_label: string;
        total_skk_target: number;
        levels: Array<{
            id: number;
            code: string;
            name: string;
            phase_code: string;
            min_skk_required: number;
        }>;
    }>;
    selectedProgramId: number | null;
    selectedLevel: {
        id: number;
        code: string;
        name: string;
        phase_code: string;
        min_skk_required: number;
    } | null;
    subjects: SubjectItem[];
    allocations: AllocationItem[];
    skkSummary: {
        mapped_total: number;
        required_total: number;
        breakdown: {
            umum: number;
            pemberdayaan: number;
            keterampilan: number;
            keaksaraan: number;
        };
    };
    canManage: boolean;
}

export default function AdminAcademicCurriculum({
    programs,
    selectedProgramId,
    selectedLevel,
    subjects,
    allocations,
    skkSummary,
    canManage,
}: CurriculumProps) {
    const [subjectModalOpen, setSubjectModalOpen] = useState(false);
    const [editingSubject, setEditingSubject] = useState<SubjectItem | null>(null);
    const [allocModalOpen, setAllocModalOpen] = useState(false);

    const activeProgram = programs.find((p) => p.id === selectedProgramId) ?? programs[0];

    const subjectForm = useForm({
        education_program_id: String(activeProgram?.id ?? ''),
        code: '',
        name: '',
        group_category: 'umum',
        default_skk_weight: '3',
        is_active: true,
    });

    const allocForm = useForm({
        program_level_id: String(selectedLevel?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
        skk_target: String(subjects[0]?.default_skk_weight ?? 3),
        recommended_face_to_face_hours: '1.0',
        recommended_tutorial_hours: '1.5',
        recommended_independent_hours: '1.5',
        learning_outcomes_summary: '',
        is_mandatory: true,
    });

    const handleProgramChange = (nextProgramId: string): void => {
        router.get('/admin/akademik/kurikulum', { program_id: nextProgramId }, { preserveState: true, replace: true });
    };

    const handleLevelChange = (nextLevelId: string): void => {
        router.get(
            '/admin/akademik/kurikulum',
            { program_id: activeProgram?.id, program_level_id: nextLevelId },
            { preserveState: true, replace: true },
        );
    };

    const openCreateSubject = (): void => {
        setEditingSubject(null);
        subjectForm.setData({
            education_program_id: String(activeProgram?.id ?? ''),
            code: '',
            name: '',
            group_category: 'umum',
            default_skk_weight: '3',
            is_active: true,
        });
        subjectForm.clearErrors();
        setSubjectModalOpen(true);
    };

    const openEditSubject = (sub: SubjectItem): void => {
        setEditingSubject(sub);
        subjectForm.setData({
            education_program_id: String(sub.education_program_id),
            code: sub.code,
            name: sub.name,
            group_category: sub.group_category,
            default_skk_weight: String(sub.default_skk_weight),
            is_active: sub.is_active,
        });
        subjectForm.clearErrors();
        setSubjectModalOpen(true);
    };

    const submitSubject = (e: React.FormEvent): void => {
        e.preventDefault();
        if (editingSubject) {
            subjectForm.put(`/admin/akademik/mata-pelajaran/${editingSubject.id}`, {
                onSuccess: () => setSubjectModalOpen(false),
            });
        } else {
            subjectForm.post('/admin/akademik/mata-pelajaran', {
                onSuccess: () => setSubjectModalOpen(false),
            });
        }
    };

    const openUpsertAllocation = (existing?: AllocationItem): void => {
        if (existing) {
            allocForm.setData({
                program_level_id: String(existing.program_level_id),
                subject_id: String(existing.subject_id),
                skk_target: String(existing.skk_target),
                recommended_face_to_face_hours: String(existing.recommended_face_to_face_hours),
                recommended_tutorial_hours: String(existing.recommended_tutorial_hours),
                recommended_independent_hours: String(existing.recommended_independent_hours),
                learning_outcomes_summary: existing.learning_outcomes_summary,
                is_mandatory: existing.is_mandatory,
            });
        } else {
            allocForm.setData({
                program_level_id: String(selectedLevel?.id ?? ''),
                subject_id: String(subjects[0]?.id ?? ''),
                skk_target: String(subjects[0]?.default_skk_weight ?? 3),
                recommended_face_to_face_hours: '1.0',
                recommended_tutorial_hours: '1.5',
                recommended_independent_hours: '1.5',
                learning_outcomes_summary: '',
                is_mandatory: true,
            });
        }
        allocForm.clearErrors();
        setAllocModalOpen(true);
    };

    const submitAllocation = (e: React.FormEvent): void => {
        e.preventDefault();
        allocForm.post('/admin/akademik/alokasi-skk', {
            onSuccess: () => setAllocModalOpen(false),
        });
    };

    const skkPercent =
        skkSummary.required_total > 0
            ? Math.min(100, Math.round((skkSummary.mapped_total / skkSummary.required_total) * 100))
            : 0;

    return (
        <AdminLayout>
            <SeoHead title="Kurikulum Merdeka & Pemetaan SKK" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Kurikulum Merdeka &amp; Pemetaan SKK</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Pemetaan Mata Pelajaran Umum, Pemberdayaan, Keterampilan, dan Keaksaraan beserta bobot Satuan Kredit Kompetensi (SKK) dan sebaran jam 3 modus belajar.
                        </p>
                    </div>
                    {canManage && (
                        <div className="flex flex-wrap gap-2">
                            <Button type="button" variant="outline" size="sm" onClick={openCreateSubject}>
                                <BookPlus className="h-4 w-4" aria-hidden="true" />
                                Tambah Mata Pelajaran
                            </Button>
                            {selectedLevel && subjects.length > 0 && (
                                <Button type="button" size="sm" onClick={() => openUpsertAllocation()}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Petakan SKK ke Fase
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                {/* Program & Level Selector */}
                <Card className="p-5">
                    <search aria-label="Pilih Program dan Fase Kurikulum">
                        <div className="grid gap-4 md:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="cur-program">Program Pendidikan</FieldLabel>
                                <SelectNative
                                    id="cur-program"
                                    value={String(activeProgram?.id ?? '')}
                                    onChange={(e) => handleProgramChange(e.target.value)}
                                >
                                    {programs.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name} ({p.equivalency_label})
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="cur-level">Tingkatan / Fase</FieldLabel>
                                <SelectNative
                                    id="cur-level"
                                    value={String(selectedLevel?.id ?? '')}
                                    onChange={(e) => handleLevelChange(e.target.value)}
                                >
                                    {(activeProgram?.levels ?? []).map((lvl) => (
                                        <option key={lvl.id} value={lvl.id}>
                                            {lvl.name} (Target {lvl.min_skk_required} SKK)
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                        </div>
                    </search>
                </Card>

                {/* SKK Progress Summary */}
                {selectedLevel && (
                    <Card className="p-5 space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Ketercukupan Pemetaan SKK — {selectedLevel.name}
                                </p>
                                <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {skkSummary.mapped_total} / {skkSummary.required_total} SKK
                                    <span className="ml-2 text-sm font-semibold text-slate-500">({skkPercent}%)</span>
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2 text-xs">
                                <Badge tone="primary">Umum: {skkSummary.breakdown.umum} SKK</Badge>
                                <Badge tone="accent">Pemberdayaan: {skkSummary.breakdown.pemberdayaan} SKK</Badge>
                                <Badge tone="info">Keterampilan: {skkSummary.breakdown.keterampilan} SKK</Badge>
                                {skkSummary.breakdown.keaksaraan > 0 && (
                                    <Badge tone="success">Keaksaraan: {skkSummary.breakdown.keaksaraan} SKK</Badge>
                                )}
                            </div>
                        </div>
                        <div className="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div className="h-full rounded-full bg-[#14533D]" style={{ width: `${skkPercent}%` }} />
                        </div>
                    </Card>
                )}

                {/* SKK Allocations Table */}
                <Card className="p-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">
                        Matriks Alokasi SKK &amp; Capaian Pembelajaran ({allocations.length} Mapel)
                    </h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Mata Pelajaran</th>
                                    <th className="px-3 py-3">Kelompok</th>
                                    <th className="px-3 py-3">Bobot SKK</th>
                                    <th className="px-3 py-3">Anjuran Jam / Minggu (TM / Tut / Mdr)</th>
                                    <th className="px-3 py-3">Ringkasan Capaian Pembelajaran (CP)</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {allocations.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-3 py-8 text-center text-sm text-slate-500">
                                            Belum ada pemetaan SKK pada fase ini. Klik &ldquo;Petakan SKK ke Fase&rdquo; untuk menambahkan.
                                        </td>
                                    </tr>
                                ) : (
                                    allocations.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">{row.subject_code}</p>
                                                <p className="font-semibold text-slate-900">{row.subject_name}</p>
                                                <Badge tone={row.is_mandatory ? 'primary' : 'neutral'} className="mt-1">
                                                    {row.is_mandatory ? 'Wajib Fase' : 'Pilihan'}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs text-slate-700">
                                                {labelKategoriMapel(row.subject_category)}
                                            </td>
                                            <td className="px-3 py-3 align-top font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                                {row.skk_target} SKK
                                            </td>
                                            <td className="px-3 py-3 align-top font-mono text-xs text-slate-700 tabular-nums">
                                                {row.recommended_face_to_face_hours} / {row.recommended_tutorial_hours} /{' '}
                                                {row.recommended_independent_hours} jam
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs leading-relaxed text-slate-600 max-w-md">
                                                {row.learning_outcomes_summary || '-'}
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                {canManage && (
                                                    <div className="inline-flex gap-1">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => openUpsertAllocation(row)}
                                                        >
                                                            <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Ubah
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Hapus pemetaan ${row.subject_name}`}
                                                            onClick={() =>
                                                                router.delete(`/admin/akademik/alokasi-skk/${row.id}`, {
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

                {/* Program Subject Catalog */}
                <Card className="p-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">
                        Katalog Mata Pelajaran — {activeProgram?.name} ({subjects.length})
                    </h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-2.5">Kode</th>
                                    <th className="px-3 py-2.5">Nama Mata Pelajaran</th>
                                    <th className="px-3 py-2.5">Kelompok</th>
                                    <th className="px-3 py-2.5">SKK Default</th>
                                    <th className="px-3 py-2.5">Penggunaan</th>
                                    <th className="px-3 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {subjects.map((sub) => (
                                    <tr key={sub.id}>
                                        <td className="px-3 py-2.5 font-mono text-xs font-bold text-[#14533D]">{sub.code}</td>
                                        <td className="px-3 py-2.5 font-medium text-slate-900">
                                            {sub.name}
                                            {!sub.is_active && (
                                                <Badge tone="neutral" className="ml-2">Nonaktif</Badge>
                                            )}
                                        </td>
                                        <td className="px-3 py-2.5 text-xs text-slate-600">
                                            {labelKategoriMapel(sub.group_category)}
                                        </td>
                                        <td className="px-3 py-2.5 font-mono text-xs font-semibold tabular-nums">
                                            {sub.default_skk_weight} SKK
                                        </td>
                                        <td className="px-3 py-2.5 text-xs text-slate-500">
                                            {sub.teaching_assignments_count} kelas &bull; {sub.skk_allocations_count} fase
                                        </td>
                                        <td className="px-3 py-2.5 text-right">
                                            {canManage && (
                                                <div className="inline-flex gap-1">
                                                    <Button type="button" variant="outline" size="sm" onClick={() => openEditSubject(sub)}>
                                                        Ubah
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Hapus mapel ${sub.name}`}
                                                        onClick={() =>
                                                            router.delete(`/admin/akademik/mata-pelajaran/${sub.id}`, {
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
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            {/* Subject Modal */}
            <Dialog open={subjectModalOpen} onOpenChange={setSubjectModalOpen}>
                <DialogContent
                    title={editingSubject ? `Ubah Mapel ${editingSubject.name}` : 'Tambah Mata Pelajaran'}
                    description="Kelola daftar mata pelajaran Umum, Pemberdayaan, Keterampilan, atau Keaksaraan."
                >
                    <form onSubmit={submitSubject} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="m-code" required>Kode Mapel</FieldLabel>
                                <Input
                                    id="m-code"
                                    value={subjectForm.data.code}
                                    onChange={(e) => subjectForm.setData('code', e.target.value.toUpperCase())}
                                    placeholder="PC-SOS"
                                    required
                                />
                                <FieldError message={subjectForm.errors.code} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="m-skk" required>Bobot SKK Default</FieldLabel>
                                <Input
                                    id="m-skk"
                                    type="text"
                                    inputMode="numeric"
                                    value={subjectForm.data.default_skk_weight}
                                    onChange={(e) => subjectForm.setData('default_skk_weight', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="m-name" required>Nama Mata Pelajaran</FieldLabel>
                            <Input
                                id="m-name"
                                value={subjectForm.data.name}
                                onChange={(e) => subjectForm.setData('name', e.target.value)}
                                required
                            />
                            <FieldError message={subjectForm.errors.name} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="m-cat" required>Kelompok Kurikulum</FieldLabel>
                            <SelectNative
                                id="m-cat"
                                value={subjectForm.data.group_category}
                                onChange={(e) => subjectForm.setData('group_category', e.target.value)}
                            >
                                <option value="umum">Mata Pelajaran Umum</option>
                                <option value="pemberdayaan">Pemberdayaan</option>
                                <option value="keterampilan">Keterampilan</option>
                                <option value="keaksaraan">Keaksaraan</option>
                            </SelectNative>
                        </div>
                        <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={subjectForm.data.is_active}
                                onChange={(e) => subjectForm.setData('is_active', e.target.checked)}
                            />
                            Mata pelajaran aktif
                        </label>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setSubjectModalOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={subjectForm.processing}>Simpan Mapel</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* SKK Allocation Modal */}
            <Dialog open={allocModalOpen} onOpenChange={setAllocModalOpen}>
                <DialogContent
                    title={`Pemetaan SKK — ${selectedLevel?.name ?? ''}`}
                    description="Tetapkan bobot SKK, sebaran jam Tatap Muka/Tutorial/Mandiri, serta ringkasan Capaian Pembelajaran (CP)."
                >
                    <form onSubmit={submitAllocation} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="al-sub" required>Mata Pelajaran</FieldLabel>
                                <SelectNative
                                    id="al-sub"
                                    value={allocForm.data.subject_id}
                                    onChange={(e) => {
                                        const found = subjects.find((s) => String(s.id) === e.target.value);
                                        allocForm.setData((prev) => ({
                                            ...prev,
                                            subject_id: e.target.value,
                                            skk_target: String(found?.default_skk_weight ?? prev.skk_target),
                                        }));
                                    }}
                                >
                                    {subjects.map((sub) => (
                                        <option key={sub.id} value={sub.id}>
                                            [{sub.code}] {sub.name}
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={allocForm.errors.subject_id} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="al-skk" required>Bobot SKK pada Fase Ini</FieldLabel>
                                <Input
                                    id="al-skk"
                                    type="text"
                                    inputMode="numeric"
                                    value={allocForm.data.skk_target}
                                    onChange={(e) => allocForm.setData('skk_target', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="al-tm" required>Jam Tatap Muka</FieldLabel>
                                <Input
                                    id="al-tm"
                                    type="text"
                                    inputMode="decimal"
                                    value={allocForm.data.recommended_face_to_face_hours}
                                    onChange={(e) => allocForm.setData('recommended_face_to_face_hours', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="al-tut" required>Jam Tutorial</FieldLabel>
                                <Input
                                    id="al-tut"
                                    type="text"
                                    inputMode="decimal"
                                    value={allocForm.data.recommended_tutorial_hours}
                                    onChange={(e) => allocForm.setData('recommended_tutorial_hours', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="al-mdr" required>Jam Mandiri</FieldLabel>
                                <Input
                                    id="al-mdr"
                                    type="text"
                                    inputMode="decimal"
                                    value={allocForm.data.recommended_independent_hours}
                                    onChange={(e) => allocForm.setData('recommended_independent_hours', e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="al-cp">Ringkasan Capaian Pembelajaran (CP)</FieldLabel>
                            <Textarea
                                id="al-cp"
                                value={allocForm.data.learning_outcomes_summary}
                                onChange={(e) => allocForm.setData('learning_outcomes_summary', e.target.value)}
                                placeholder="Tuliskan kompetensi inti yang diharapkan dikuasai Warga Belajar pada fase ini..."
                            />
                        </div>
                        <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={allocForm.data.is_mandatory}
                                onChange={(e) => allocForm.setData('is_mandatory', e.target.checked)}
                            />
                            Mata pelajaran wajib ketuntasan fase
                        </label>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setAllocModalOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={allocForm.processing}>Simpan Pemetaan SKK</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
