import { Link, router, useForm } from '@inertiajs/react';
import {
    BookOpen,
    ClipboardCheck,
    ExternalLink,
    Eye,
    FileUp,
    Plus,
    Trash2,
    Video,
} from 'lucide-react';
import { useState } from 'react';
import {
    type PreviewablePrivateDoc,
    PrivateDocPreviewModal,
} from '@/components/common/PrivateDocPreviewModal';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, formatUkuranBerkas, labelModusBelajar } from '@/lib/utils';

interface ModuleItem {
    id: number;
    teaching_assignment_id: number;
    study_group_name: string;
    subject_name: string;
    title: string;
    unit_label: string;
    description: string;
    learning_mode: string;
    external_video_url: string;
    is_published: boolean;
    published_at: string | null;
    attachment: PreviewablePrivateDoc | null;
}

interface TaskItem {
    id: number;
    teaching_assignment_id: number;
    learning_module_id: number | null;
    module_title: string | null;
    study_group_name: string;
    active_students_count: number;
    subject_name: string;
    title: string;
    instructions: string;
    learning_mode: string;
    due_at: string;
    due_at_iso: string;
    max_score: number;
    allow_late_submission: boolean;
    is_published: boolean;
    submissions_count: number;
    graded_submissions_count: number;
    attachment: PreviewablePrivateDoc | null;
}

export default function TutorMaterialsIndex({
    activeSemesterLabel,
    teachingAssignments,
    modules,
    tasks,
    filters,
}: {
    activeSemesterLabel: string | null;
    teachingAssignments: Array<{ id: number; label: string }>;
    modules: ModuleItem[];
    tasks: TaskItem[];
    filters: { teaching_assignment_id: string | number };
}) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [moduleModalOpen, setModuleModalOpen] = useState(false);
    const [taskModalOpen, setTaskModalOpen] = useState(false);

    const moduleForm = useForm<{
        teaching_assignment_id: string;
        title: string;
        unit_label: string;
        description: string;
        learning_mode: string;
        external_video_url: string;
        is_published: boolean;
        module_file: File | null;
    }>({
        teaching_assignment_id: String(filters.teaching_assignment_id || teachingAssignments[0]?.id || ''),
        title: '',
        unit_label: '',
        description: '',
        learning_mode: 'mandiri',
        external_video_url: '',
        is_published: true,
        module_file: null,
    });

    const taskForm = useForm<{
        teaching_assignment_id: string;
        learning_module_id: string;
        title: string;
        instructions: string;
        learning_mode: string;
        due_at: string;
        max_score: string;
        allow_late_submission: boolean;
        is_published: boolean;
        attachment_file: File | null;
    }>({
        teaching_assignment_id: String(filters.teaching_assignment_id || teachingAssignments[0]?.id || ''),
        learning_module_id: '',
        title: '',
        instructions: '',
        learning_mode: 'mandiri',
        due_at: '',
        max_score: '100',
        allow_late_submission: true,
        is_published: true,
        attachment_file: null,
    });

    const submitModule = (e: React.FormEvent): void => {
        e.preventDefault();
        moduleForm.post('/tutor/modul', {
            forceFormData: true,
            onSuccess: () => {
                setModuleModalOpen(false);
                moduleForm.reset('title', 'unit_label', 'description', 'external_video_url', 'module_file');
            },
        });
    };

    const submitTask = (e: React.FormEvent): void => {
        e.preventDefault();
        taskForm.post('/tutor/tugas', {
            forceFormData: true,
            onSuccess: () => {
                setTaskModalOpen(false);
                taskForm.reset('title', 'instructions', 'due_at', 'attachment_file');
            },
        });
    };

    return (
        <TutorLayout>
            <SeoHead title="Bank Modul & Penugasan" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Bank Modul Ajar Digital &amp; Penugasan</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Distribusi modul PDF privat, tautan video pembelajaran, dan lembar kerja WB — ${activeSemesterLabel}.`
                                : 'Distribusi modul belajar digital dan tugas ringan bagi Warga Belajar.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" size="sm" onClick={() => setModuleModalOpen(true)}>
                            <FileUp className="h-4 w-4" aria-hidden="true" />
                            Unggah Modul Ajar
                        </Button>
                        <Button type="button" size="sm" onClick={() => setTaskModalOpen(true)}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            Buat Penugasan Baru
                        </Button>
                    </div>
                </div>

                {/* Filter Kelas Ampu */}
                <Card className="p-4">
                    <search aria-label="Filter Kelas Ampu">
                        <SelectNative
                            aria-label="Filter berdasarkan kelas ampu"
                            className="sm:max-w-md"
                            value={String(filters.teaching_assignment_id || '')}
                            onChange={(e) =>
                                router.get(
                                    '/tutor/modul-tugas',
                                    { teaching_assignment_id: e.target.value || undefined },
                                    { preserveState: true, replace: true },
                                )
                            }
                        >
                            <option value="">Semua Kelas Ampu ({teachingAssignments.length})</option>
                            {teachingAssignments.map((a) => (
                                <option key={a.id} value={a.id}>{a.label}</option>
                            ))}
                        </SelectNative>
                    </search>
                </Card>

                {/* Bank Modul Ajar */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <BookOpen className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Bank Modul Ajar Digital ({modules.length})
                    </h2>

                    {modules.length === 0 ? (
                        <p className="text-sm text-slate-500">Belum ada modul ajar diunggah.</p>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            {modules.map((mod) => (
                                <div key={mod.id} className="rounded-xl border border-slate-200 p-4 space-y-3 flex flex-col justify-between">
                                    <div className="space-y-1.5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex flex-wrap gap-1.5">
                                                <Badge tone={mod.is_published ? 'success' : 'warning'}>
                                                    {mod.is_published ? 'Terbit ke WB' : 'Draft'}
                                                </Badge>
                                                <Badge tone="neutral">{labelModusBelajar(mod.learning_mode)}</Badge>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus modul ${mod.title}`}
                                                onClick={() =>
                                                    router.delete(`/tutor/modul/${mod.id}`, { preserveScroll: true })
                                                }
                                            >
                                                <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                            </Button>
                                        </div>
                                        <p className="text-xs font-semibold text-[#14533D]">
                                            {mod.subject_name} &bull; {mod.study_group_name}
                                        </p>
                                        <h3 className="text-sm font-bold text-slate-900">
                                            {mod.unit_label ? `${mod.unit_label}: ` : ''}
                                            {mod.title}
                                        </h3>
                                        {mod.description && (
                                            <p className="text-xs leading-relaxed text-slate-600">{mod.description}</p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                                        {mod.attachment && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => setPreviewDoc(mod.attachment)}
                                            >
                                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                Pratinjau PDF ({formatUkuranBerkas(mod.attachment.size_bytes)})
                                            </Button>
                                        )}
                                        {mod.external_video_url && (
                                            <Button asChild variant="outline" size="sm">
                                                <a href={mod.external_video_url} target="_blank" rel="noopener noreferrer">
                                                    <Video className="h-3.5 w-3.5" aria-hidden="true" />
                                                    Tautan Video
                                                    <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                {/* Daftar Penugasan */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <ClipboardCheck className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Penugasan &amp; Lembar Kerja Warga Belajar ({tasks.length})
                    </h2>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                <tr>
                                    <th className="px-3 py-3">Judul Tugas &amp; Kelas</th>
                                    <th className="px-3 py-3">Tenggat Waktu</th>
                                    <th className="px-3 py-3">Progres Pengumpulan</th>
                                    <th className="px-3 py-3">Status</th>
                                    <th className="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {tasks.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-3 py-6 text-center text-sm text-slate-500">
                                            Belum ada penugasan dibuat.
                                        </td>
                                    </tr>
                                ) : (
                                    tasks.map((task) => (
                                        <tr key={task.id} className="hover:bg-slate-50/70">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">{task.title}</p>
                                                <p className="text-xs text-slate-600">
                                                    {task.subject_name} &bull; {task.study_group_name}
                                                </p>
                                                {task.module_title && (
                                                    <p className="text-[11px] text-slate-500">Modul: {task.module_title}</p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top text-xs text-slate-700 whitespace-nowrap">
                                                {formatTanggal(task.due_at_iso, true)} WIB
                                            </td>
                                            <td className="px-3 py-3 align-top font-mono text-xs tabular-nums">
                                                <p className="font-bold text-[#14533D]">
                                                    {task.submissions_count} / {task.active_students_count} WB mengumpulkan
                                                </p>
                                                <p className="text-[11px] text-slate-500">
                                                    {task.graded_submissions_count} sudah dinilai
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <Badge tone={task.is_published ? 'success' : 'warning'}>
                                                    {task.is_published ? 'Terbit' : 'Draft'}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                <div className="inline-flex gap-1">
                                                    <Button asChild variant="primary" size="sm">
                                                        <Link href={`/tutor/tugas/${task.id}`}>
                                                            Periksa &amp; Nilai
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Hapus tugas ${task.title}`}
                                                        onClick={() =>
                                                            router.delete(`/tutor/tugas/${task.id}`, {
                                                                preserveScroll: true,
                                                            })
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            {/* Modal Upload Modul */}
            <Dialog open={moduleModalOpen} onOpenChange={setModuleModalOpen}>
                <DialogContent
                    title="Unggah Modul Ajar Digital"
                    description="PDF modul disimpan di Private Storage dan hanya dapat diunduh oleh Warga Belajar di Rombel terkait."
                >
                    <form onSubmit={submitModule} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="mod-assign" required>Kelas Ampuan</FieldLabel>
                            <SelectNative
                                id="mod-assign"
                                value={moduleForm.data.teaching_assignment_id}
                                onChange={(e) => moduleForm.setData('teaching_assignment_id', e.target.value)}
                            >
                                {teachingAssignments.map((a) => (
                                    <option key={a.id} value={a.id}>{a.label}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="mod-unit">Label Unit</FieldLabel>
                                <Input
                                    id="mod-unit"
                                    value={moduleForm.data.unit_label}
                                    onChange={(e) => moduleForm.setData('unit_label', e.target.value)}
                                    placeholder="Modul 2 — Unit 1"
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="mod-title" required>Judul Modul Ajar</FieldLabel>
                                <Input
                                    id="mod-title"
                                    value={moduleForm.data.title}
                                    onChange={(e) => moduleForm.setData('title', e.target.value)}
                                    required
                                />
                                <FieldError message={moduleForm.errors.title} />
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="mod-mode" required>Modus Penggunaan</FieldLabel>
                                <SelectNative
                                    id="mod-mode"
                                    value={moduleForm.data.learning_mode}
                                    onChange={(e) => moduleForm.setData('learning_mode', e.target.value)}
                                >
                                    <option value="mandiri">Mandiri / Daring</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="tatap_muka">Tatap Muka</option>
                                    <option value="semua">Semua Modus</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="mod-file">Berkas PDF / Gambar (maks. 10 MB)</FieldLabel>
                                <Input
                                    id="mod-file"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    onChange={(e) => moduleForm.setData('module_file', e.target.files?.[0] ?? null)}
                                />
                                <FieldError message={moduleForm.errors.module_file} />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="mod-video">Tautan Video Pembelajaran (opsional)</FieldLabel>
                            <Input
                                id="mod-video"
                                type="url"
                                value={moduleForm.data.external_video_url}
                                onChange={(e) => moduleForm.setData('external_video_url', e.target.value)}
                                placeholder="https://www.youtube.com/watch?v=..."
                            />
                            <FieldError message={moduleForm.errors.external_video_url} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="mod-desc">Ringkasan Materi</FieldLabel>
                            <Textarea
                                id="mod-desc"
                                value={moduleForm.data.description}
                                onChange={(e) => moduleForm.setData('description', e.target.value)}
                            />
                        </div>
                        <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={moduleForm.data.is_published}
                                onChange={(e) => moduleForm.setData('is_published', e.target.checked)}
                            />
                            Langsung terbitkan ke Portal Warga Belajar
                        </label>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setModuleModalOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={moduleForm.processing}>Simpan Modul</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Buat Penugasan */}
            <Dialog open={taskModalOpen} onOpenChange={setTaskModalOpen}>
                <DialogContent
                    title="Buat Penugasan Ringan / Lembar Kerja"
                    description="Warga Belajar dapat mengumpulkan jawaban tertulis, tautan karya, atau unggahan berkas dari /belajar."
                >
                    <form onSubmit={submitTask} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="tk-assign" required>Kelas Ampuan</FieldLabel>
                            <SelectNative
                                id="tk-assign"
                                value={taskForm.data.teaching_assignment_id}
                                onChange={(e) => taskForm.setData('teaching_assignment_id', e.target.value)}
                            >
                                {teachingAssignments.map((a) => (
                                    <option key={a.id} value={a.id}>{a.label}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="tk-title" required>Judul Penugasan</FieldLabel>
                            <Input
                                id="tk-title"
                                value={taskForm.data.title}
                                onChange={(e) => taskForm.setData('title', e.target.value)}
                                required
                            />
                            <FieldError message={taskForm.errors.title} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="tk-ins" required>Petunjuk Pengerjaan</FieldLabel>
                            <Textarea
                                id="tk-ins"
                                value={taskForm.data.instructions}
                                onChange={(e) => taskForm.setData('instructions', e.target.value)}
                                required
                            />
                            <FieldError message={taskForm.errors.instructions} />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="tk-due" required>Tenggat Waktu</FieldLabel>
                                <Input
                                    id="tk-due"
                                    type="datetime-local"
                                    value={taskForm.data.due_at}
                                    onChange={(e) => taskForm.setData('due_at', e.target.value)}
                                    required
                                />
                                <FieldError message={taskForm.errors.due_at} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="tk-mode" required>Modus</FieldLabel>
                                <SelectNative
                                    id="tk-mode"
                                    value={taskForm.data.learning_mode}
                                    onChange={(e) => taskForm.setData('learning_mode', e.target.value)}
                                >
                                    <option value="mandiri">Mandiri / Daring</option>
                                    <option value="tutorial">Tutorial</option>
                                    <option value="tatap_muka">Tatap Muka</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="tk-max" required>Skor Maks.</FieldLabel>
                                <Input
                                    id="tk-max"
                                    type="text"
                                    inputMode="numeric"
                                    value={taskForm.data.max_score}
                                    onChange={(e) => taskForm.setData('max_score', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="tk-file">Lampiran Lembar Soal PDF (opsional)</FieldLabel>
                            <Input
                                id="tk-file"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                onChange={(e) => taskForm.setData('attachment_file', e.target.files?.[0] ?? null)}
                            />
                        </div>
                        <div className="flex flex-wrap gap-5">
                            <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={taskForm.data.allow_late_submission}
                                    onChange={(e) => taskForm.setData('allow_late_submission', e.target.checked)}
                                />
                                Izinkan pengumpulan melewati tenggat
                            </label>
                            <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={taskForm.data.is_published}
                                    onChange={(e) => taskForm.setData('is_published', e.target.checked)}
                                />
                                Terbitkan ke WB
                            </label>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setTaskModalOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={taskForm.processing}>Simpan Penugasan</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </TutorLayout>
    );
}
