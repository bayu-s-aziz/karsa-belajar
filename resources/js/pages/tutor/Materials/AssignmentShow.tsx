import { Link, router } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ExternalLink, Eye } from 'lucide-react';
import { useState } from 'react';
import {
    type PreviewablePrivateDoc,
    PrivateDocPreviewModal,
} from '@/components/common/PrivateDocPreviewModal';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { TutorLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelModusBelajar,
    labelStatusPengumpulan,
    toneStatusPengumpulan,
} from '@/lib/utils';

interface RosterSubmissionRow {
    student_id: number;
    nis_local: string;
    full_name: string;
    gender: string;
    submission: {
        id: number;
        answer_text: string;
        external_link: string;
        submitted_at: string;
        is_late: boolean;
        status: string;
        score: string;
        tutor_feedback: string;
        graded_at: string | null;
        attachment: PreviewablePrivateDoc | null;
    } | null;
}

export default function TutorAssignmentShow({
    assignment,
    roster,
}: {
    assignment: {
        id: number;
        title: string;
        instructions: string;
        learning_mode: string;
        due_at: string;
        max_score: number;
        allow_late_submission: boolean;
        is_published: boolean;
        study_group_name: string;
        subject_name: string;
        module_title: string | null;
        attachment: PreviewablePrivateDoc | null;
    };
    roster: RosterSubmissionRow[];
}) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);
    const [savingId, setSavingId] = useState<number | null>(null);

    const [drafts, setDrafts] = useState<Record<number, { status: string; score: string; tutor_feedback: string }>>(() => {
        const init: Record<number, { status: string; score: string; tutor_feedback: string }> = {};
        for (const row of roster) {
            if (row.submission) {
                init[row.submission.id] = {
                    status: row.submission.status === 'perlu_perbaikan' ? 'perlu_perbaikan' : 'dinilai',
                    score: row.submission.score,
                    tutor_feedback: row.submission.tutor_feedback,
                };
            }
        }
        return init;
    });

    const saveGrade = (submissionId: number): void => {
        const draft = drafts[submissionId];
        if (!draft) {
            return;
        }
        setSavingId(submissionId);
        router.post(
            `/tutor/tugas/${assignment.id}/penilaian/${submissionId}`,
            {
                status: draft.status,
                score: draft.score !== '' ? draft.score : null,
                tutor_feedback: draft.tutor_feedback,
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingId(null),
            },
        );
    };

    return (
        <TutorLayout>
            <SeoHead title={`Pemeriksaan Tugas — ${assignment.title}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/tutor/modul-tugas"
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        Kembali ke Bank Modul &amp; Penugasan
                    </Link>
                    <h1 className="mt-2 text-2xl font-bold text-slate-900">{assignment.title}</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        {assignment.subject_name} &bull; {assignment.study_group_name} &bull;{' '}
                        {labelModusBelajar(assignment.learning_mode)} &bull; Tenggat: {formatTanggal(assignment.due_at, true)} WIB
                    </p>
                </div>

                <Card className="p-5 space-y-3">
                    <h2 className="text-sm font-bold text-slate-900">Petunjuk Penugasan</h2>
                    <p className="whitespace-pre-line text-sm text-slate-700">{assignment.instructions}</p>
                    {assignment.attachment && (
                        <div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setPreviewDoc(assignment.attachment)}
                            >
                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                Lihat Lampiran Soal ({assignment.attachment.original_name})
                            </Button>
                        </div>
                    )}
                </Card>

                <Card className="p-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">
                        Rekap Pengumpulan &amp; Penilaian ({roster.filter((r) => r.submission !== null).length} / {roster.length} WB)
                    </h2>

                    <div className="space-y-4">
                        {roster.map((row) => {
                            const sub = row.submission;
                            const draft = sub ? drafts[sub.id] : undefined;

                            return (
                                <div key={row.student_id} className="rounded-xl border border-slate-200 p-4 space-y-3">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="font-semibold text-slate-900">{row.full_name}</p>
                                            <p className="font-mono text-xs text-slate-500">NIS {row.nis_local}</p>
                                        </div>
                                        {sub ? (
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <Badge tone={toneStatusPengumpulan(sub.status)}>
                                                    {labelStatusPengumpulan(sub.status)}
                                                </Badge>
                                                {sub.is_late && <Badge tone="warning">Terlambat</Badge>}
                                                <span className="text-xs text-slate-500">
                                                    Dikumpulkan {formatTanggal(sub.submitted_at, true)}
                                                </span>
                                            </div>
                                        ) : (
                                            <Badge tone="neutral">Belum Mengumpulkan</Badge>
                                        )}
                                    </div>

                                    {sub && draft && (
                                        <>
                                            <div className="rounded-lg bg-slate-50 p-3.5 text-sm text-slate-800 space-y-2">
                                                {sub.answer_text && (
                                                    <p className="whitespace-pre-line">{sub.answer_text}</p>
                                                )}
                                                <div className="flex flex-wrap gap-2">
                                                    {sub.attachment && (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setPreviewDoc(sub.attachment)}
                                                        >
                                                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Pratinjau Jawaban ({sub.attachment.original_name})
                                                        </Button>
                                                    )}
                                                    {sub.external_link && (
                                                        <Button asChild variant="outline" size="sm">
                                                            <a href={sub.external_link} target="_blank" rel="noopener noreferrer">
                                                                <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                                Buka Tautan Karya
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="grid gap-2 sm:grid-cols-12 sm:items-end border-t border-slate-100 pt-3">
                                                <div className="sm:col-span-3">
                                                    <SelectNative
                                                        aria-label={`Status penilaian ${row.full_name}`}
                                                        value={draft.status}
                                                        onChange={(e) =>
                                                            setDrafts((prev) => ({
                                                                ...prev,
                                                                [sub.id]: { ...draft, status: e.target.value },
                                                            }))
                                                        }
                                                    >
                                                        <option value="dinilai">Dinilai</option>
                                                        <option value="perlu_perbaikan">Perlu Perbaikan</option>
                                                    </SelectNative>
                                                </div>
                                                <div className="sm:col-span-2">
                                                    <Input
                                                        aria-label={`Nilai ${row.full_name}`}
                                                        type="text"
                                                        inputMode="decimal"
                                                        value={draft.score}
                                                        onChange={(e) =>
                                                            setDrafts((prev) => ({
                                                                ...prev,
                                                                [sub.id]: { ...draft, score: e.target.value },
                                                            }))
                                                        }
                                                        placeholder={`0–${assignment.max_score}`}
                                                    />
                                                </div>
                                                <div className="sm:col-span-5">
                                                    <Input
                                                        aria-label={`Umpan balik untuk ${row.full_name}`}
                                                        value={draft.tutor_feedback}
                                                        onChange={(e) =>
                                                            setDrafts((prev) => ({
                                                                ...prev,
                                                                [sub.id]: { ...draft, tutor_feedback: e.target.value },
                                                            }))
                                                        }
                                                        placeholder="Tuliskan umpan balik konstruktif bagi WB..."
                                                    />
                                                </div>
                                                <div className="sm:col-span-2">
                                                    <Button
                                                        type="button"
                                                        className="w-full"
                                                        size="md"
                                                        disabled={savingId === sub.id}
                                                        onClick={() => saveGrade(sub.id)}
                                                    >
                                                        <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                                        Simpan
                                                    </Button>
                                                </div>
                                            </div>
                                        </>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </Card>
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </TutorLayout>
    );
}
