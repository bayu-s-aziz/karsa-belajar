import { Link, router } from '@inertiajs/react';
import { BookOpen, ClipboardCheck, ExternalLink, Eye, Video } from 'lucide-react';
import { useState } from 'react';
import {
    type PreviewablePrivateDoc,
    PrivateDocPreviewModal,
} from '@/components/common/PrivateDocPreviewModal';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    formatUkuranBerkas,
    labelModusBelajar,
    labelStatusPengumpulan,
    toneStatusPengumpulan,
} from '@/lib/utils';

interface BelajarMaterialsProps {
    activeSemesterLabel: string | null;
    linkedStudents: Array<{
        id: number;
        nis_local: string;
        full_name: string;
        study_group_name: string | null;
    }>;
    selectedStudentId: number | null;
    modules: Array<{
        id: number;
        title: string;
        unit_label: string | null;
        description: string | null;
        learning_mode: string;
        external_video_url: string | null;
        subject_code: string;
        subject_name: string;
        tutor_name: string;
        published_at: string | null;
        attachment: PreviewablePrivateDoc | null;
    }>;
    tasks: Array<{
        id: number;
        title: string;
        learning_mode: string;
        due_at: string;
        is_past_due: boolean;
        allow_late_submission: boolean;
        max_score: number;
        subject_name: string;
        tutor_name: string;
        module_title: string | null;
        submission: {
            id: number;
            status: string;
            score: string | null;
            is_late: boolean;
            submitted_at: string;
        } | null;
    }>;
}

export default function BelajarMaterialsIndex({
    activeSemesterLabel,
    linkedStudents,
    selectedStudentId,
    modules,
    tasks,
}: BelajarMaterialsProps) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);

    return (
        <BelajarLayout>
            <SeoHead title="Modul Ajar & Tugas Belajar" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Modul Ajar Digital &amp; Penugasan</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {activeSemesterLabel
                                ? `Unduh bahan ajar PDF, tonton video pembelajaran, dan kumpulkan tugas mandiri — ${activeSemesterLabel}.`
                                : 'Akses modul belajar digital dan penugasan dari Tutor Anda.'}
                        </p>
                    </div>
                    {linkedStudents.length > 1 && (
                        <div className="w-full sm:w-72">
                            <SelectNative
                                aria-label="Pilih Warga Belajar"
                                value={String(selectedStudentId ?? '')}
                                onChange={(e) =>
                                    router.get(
                                        '/belajar/modul-tugas',
                                        { wb: e.target.value },
                                        { preserveState: true, replace: true },
                                    )
                                }
                            >
                                {linkedStudents.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.full_name} ({st.nis_local})
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                    )}
                </div>

                {/* Penugasan Aktif */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <ClipboardCheck className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Penugasan &amp; Lembar Kerja ({tasks.length})
                    </h2>

                    {tasks.length === 0 ? (
                        <p className="text-sm text-slate-500">Belum ada penugasan terbit pada semester ini.</p>
                    ) : (
                        <div className="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            {tasks.map((task) => (
                                <div key={task.id} className="flex flex-wrap items-center justify-between gap-4 p-4">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge tone="neutral">{labelModusBelajar(task.learning_mode)}</Badge>
                                            {task.submission ? (
                                                <Badge tone={toneStatusPengumpulan(task.submission.status)}>
                                                    {labelStatusPengumpulan(task.submission.status)}
                                                    {task.submission.score ? ` • Nilai ${task.submission.score}` : ''}
                                                </Badge>
                                            ) : (
                                                <Badge tone={task.is_past_due ? 'danger' : 'warning'}>
                                                    {task.is_past_due ? 'Melewati Tenggat' : 'Belum Dikumpulkan'}
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-sm font-bold text-slate-900">{task.title}</p>
                                        <p className="text-xs text-slate-600">
                                            {task.subject_name} &bull; {task.tutor_name} &bull; Tenggat:{' '}
                                            <strong>{formatTanggal(task.due_at, true)} WIB</strong>
                                        </p>
                                    </div>
                                    <Button asChild variant={task.submission ? 'outline' : 'primary'} size="sm">
                                        <Link href={`/belajar/tugas/${task.id}`}>
                                            {task.submission ? 'Lihat Detail & Nilai' : 'Buka & Kerjakan'}
                                        </Link>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                {/* Bank Modul Digital */}
                <Card className="p-5 space-y-4">
                    <h2 className="flex items-center gap-2 text-base font-bold text-slate-900">
                        <BookOpen className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        Bank Modul Ajar Rombel ({modules.length})
                    </h2>

                    {modules.length === 0 ? (
                        <p className="text-sm text-slate-500">Belum ada modul ajar yang diterbitkan untuk rombel Anda.</p>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            {modules.map((mod) => (
                                <div key={mod.id} className="rounded-xl border border-slate-200 p-4 space-y-3 flex flex-col justify-between">
                                    <div className="space-y-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-xs font-bold text-[#14533D]">{mod.subject_name}</span>
                                            <Badge tone="neutral">{labelModusBelajar(mod.learning_mode)}</Badge>
                                        </div>
                                        <h3 className="text-sm font-bold text-slate-900">
                                            {mod.unit_label ? `${mod.unit_label}: ` : ''}
                                            {mod.title}
                                        </h3>
                                        <p className="text-xs text-slate-500">Tutor: {mod.tutor_name}</p>
                                        {mod.description && (
                                            <p className="pt-1 text-xs leading-relaxed text-slate-600">{mod.description}</p>
                                        )}
                                    </div>
                                    <div className="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                                        {mod.attachment && (
                                            <Button
                                                type="button"
                                                variant="primary"
                                                size="sm"
                                                onClick={() => setPreviewDoc(mod.attachment)}
                                            >
                                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                Baca / Unduh PDF ({formatUkuranBerkas(mod.attachment.size_bytes)})
                                            </Button>
                                        )}
                                        {mod.external_video_url && (
                                            <Button asChild variant="outline" size="sm">
                                                <a href={mod.external_video_url} target="_blank" rel="noopener noreferrer">
                                                    <Video className="h-3.5 w-3.5" aria-hidden="true" />
                                                    Tonton Video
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
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </BelajarLayout>
    );
}
