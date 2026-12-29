import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ExternalLink, Eye, Send } from 'lucide-react';
import { useState } from 'react';
import {
    type PreviewablePrivateDoc,
    PrivateDocPreviewModal,
} from '@/components/common/PrivateDocPreviewModal';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelModusBelajar,
    labelStatusPengumpulan,
    toneStatusPengumpulan,
} from '@/lib/utils';

interface BelajarAssignmentShowProps {
    assignment: {
        id: number;
        title: string;
        instructions: string;
        learning_mode: string;
        due_at: string;
        is_past_due: boolean;
        allow_late_submission: boolean;
        max_score: number;
        study_group_name: string;
        subject_name: string;
        tutor_name: string;
        module_title: string | null;
        attachment: PreviewablePrivateDoc | null;
    };
    studentName: string;
    canSubmit: boolean;
    submission: {
        id: number;
        answer_text: string;
        external_link: string;
        submitted_at: string;
        is_late: boolean;
        status: string;
        score: string | null;
        tutor_feedback: string | null;
        graded_at: string | null;
        attachment: PreviewablePrivateDoc | null;
    } | null;
}

export default function BelajarAssignmentShow({
    assignment,
    studentName,
    canSubmit,
    submission,
}: BelajarAssignmentShowProps) {
    const [previewDoc, setPreviewDoc] = useState<PreviewablePrivateDoc | null>(null);

    const form = useForm<{
        answer_text: string;
        external_link: string;
        attachment_file: File | null;
    }>({
        answer_text: submission?.answer_text ?? '',
        external_link: submission?.external_link ?? '',
        attachment_file: null,
    });

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post(`/belajar/tugas/${assignment.id}/kumpul`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <BelajarLayout>
            <SeoHead title={`Tugas — ${assignment.title}`} />

            <div className="mx-auto max-w-4xl space-y-6">
                <div>
                    <Link
                        href="/belajar/modul-tugas"
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        Kembali ke Modul Ajar &amp; Tugas
                    </Link>
                    <h1 className="mt-2 text-2xl font-bold text-slate-900">{assignment.title}</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        {assignment.subject_name} &bull; {assignment.study_group_name} &bull; Tutor: {assignment.tutor_name}
                    </p>
                </div>

                {/* Task Instructions */}
                <Card className="p-6 space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div className="flex flex-wrap gap-2">
                            <Badge tone="primary">{labelModusBelajar(assignment.learning_mode)}</Badge>
                            <Badge tone="neutral">Skor Maks. {assignment.max_score}</Badge>
                        </div>
                        <p className="text-xs font-semibold text-slate-700">
                            Tenggat: {formatTanggal(assignment.due_at, true)} WIB
                        </p>
                    </div>
                    <p className="whitespace-pre-line text-sm leading-relaxed text-slate-800">
                        {assignment.instructions}
                    </p>
                    {assignment.attachment && (
                        <div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setPreviewDoc(assignment.attachment)}
                            >
                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                Baca / Unduh Lampiran Soal ({assignment.attachment.original_name})
                            </Button>
                        </div>
                    )}
                </Card>

                {/* Graded Feedback Banner */}
                {submission && (
                    <Card className="p-6 space-y-3 border-emerald-200 bg-emerald-50/40">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <CheckCircle2 className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                                <h2 className="text-base font-bold text-slate-900">
                                    Status Pengumpulan — {studentName}
                                </h2>
                            </div>
                            <Badge tone={toneStatusPengumpulan(submission.status)}>
                                {labelStatusPengumpulan(submission.status)}
                            </Badge>
                        </div>

                        <p className="text-xs text-slate-600">
                            Dikumpulkan pada {formatTanggal(submission.submitted_at, true)} WIB
                            {submission.is_late ? ' (Melewati Tenggat)' : ' (Tepat Waktu)'}
                        </p>

                        {submission.score !== null && (
                            <div className="rounded-lg border border-emerald-200 bg-white p-4">
                                <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Nilai &amp; Umpan Balik Tutor
                                </p>
                                <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                                    {submission.score} / {assignment.max_score}
                                </p>
                                {submission.tutor_feedback && (
                                    <p className="mt-2 text-sm text-slate-700">{submission.tutor_feedback}</p>
                                )}
                            </div>
                        )}

                        <div className="flex flex-wrap gap-2">
                            {submission.attachment && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setPreviewDoc(submission.attachment)}
                                >
                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                    Pratinjau Berkas Jawaban Saya
                                </Button>
                            )}
                            {submission.external_link && (
                                <Button asChild variant="outline" size="sm">
                                    <a href={submission.external_link} target="_blank" rel="noopener noreferrer">
                                        <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                        Tautan Karya Terkirim
                                    </a>
                                </Button>
                            )}
                        </div>
                    </Card>
                )}

                {/* Submission Form (WB only, if not yet graded) */}
                {canSubmit ? (
                    <Card className="p-6">
                        <h2 className="text-base font-bold text-slate-900">
                            {submission ? 'Perbarui Jawaban Tugas' : 'Kumpulkan Jawaban Tugas'}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            Anda dapat mengetik jawaban langsung, mencantumkan tautan dokumen/video, atau mengunggah foto/PDF hasil pengerjaan (maks. 5 MB, disimpan privat).
                        </p>

                        <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                            <div>
                                <FieldLabel htmlFor="sub-answer">Jawaban Tertulis / Ringkasan Pengerjaan</FieldLabel>
                                <Textarea
                                    id="sub-answer"
                                    rows={5}
                                    value={form.data.answer_text}
                                    onChange={(e) => form.setData('answer_text', e.target.value)}
                                    placeholder="Tuliskan jawaban atau penjelasan karya Anda di sini..."
                                />
                                <FieldError message={form.errors.answer_text} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="sub-link">Tautan Karya / Dokumen (opsional)</FieldLabel>
                                    <Input
                                        id="sub-link"
                                        type="url"
                                        value={form.data.external_link}
                                        onChange={(e) => form.setData('external_link', e.target.value)}
                                        placeholder="https://..."
                                    />
                                    <FieldError message={form.errors.external_link} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="sub-file">Unggah Berkas Jawaban (PDF/JPG/PNG, maks. 5 MB)</FieldLabel>
                                    <Input
                                        id="sub-file"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        onChange={(e) => form.setData('attachment_file', e.target.files?.[0] ?? null)}
                                    />
                                    <FieldError message={form.errors.attachment_file} />
                                </div>
                            </div>
                            <div className="flex justify-end pt-2">
                                <Button type="submit" disabled={form.processing}>
                                    <Send className="h-4 w-4" aria-hidden="true" />
                                    {form.processing ? 'Mengirim Jawaban...' : 'Kumpulkan Tugas'}
                                </Button>
                            </div>
                        </form>
                    </Card>
                ) : (
                    !submission && (
                        <Card className="p-5 text-sm text-slate-600">
                            Mode pemantauan Orang Tua / Wali (baca-saja) atau pengumpulan telah ditutup.
                        </Card>
                    )
                )}
            </div>

            <PrivateDocPreviewModal doc={previewDoc} onClose={() => setPreviewDoc(null)} />
        </BelajarLayout>
    );
}
