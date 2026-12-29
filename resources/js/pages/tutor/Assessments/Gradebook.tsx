import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, CopyCheck, Lock, Save, ShieldAlert, Sparkles } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout, TutorLayout } from '@/layouts/WorkspaceLayout';
import { labelKategoriMapel, labelModusBelajar, tonePredikat } from '@/lib/utils';

interface GradebookRowInput {
    student_id: number;
    nis_local: string;
    full_name: string;
    gender: string;
    preferred_learning_mode: string;
    suggested_formative_score: number | null;
    graded_tasks_count: number;
    formative_score: number | null;
    summative_score: number | null;
    practical_score: number | null;
    final_score: number | null;
    predicate: string | null;
    is_skk_achieved: boolean;
    skk_earned: number;
    competency_description: string;
    is_locked: boolean;
    has_published_report: boolean;
}

interface Props {
    portal: 'tutor' | 'admin';
    backUrl: string;
    saveUrl: string;
    assignment: {
        id: number;
        semester_label: string;
        study_group_name: string;
        study_group_code: string;
        program_name: string;
        level_name: string;
        subject_code: string;
        subject_name: string;
        subject_category: string;
        tutor_name: string;
        skk_weight: number;
        learning_mode: string;
        cp_summary: string | null;
    };
    defaultKktp: number;
    anyLocked: boolean;
    hasAnyPublishedReport: boolean;
    rows: GradebookRowInput[];
}

function parseScore(val: string): number | null {
    const trimmed = val.trim();
    if (trimmed === '') {
        return null;
    }
    const num = Number(trimmed);

    return Number.isNaN(num) ? null : num;
}

function previewScore(f: number | null, s: number | null, p: number | null): {
    finalScore: number | null;
    predicate: string | null;
} {
    if (f === null && s === null && p === null) {
        return { finalScore: null, predicate: null };
    }
    const fv = f ?? 0;
    const sv = s ?? 0;
    const finalScore =
        p !== null
            ? Math.round((fv * 0.3 + sv * 0.3 + p * 0.4) * 100) / 100
            : Math.round((fv * 0.4 + sv * 0.6) * 100) / 100;

    let predicate = 'D';
    if (finalScore >= 86) {
        predicate = 'A';
    } else if (finalScore >= 76) {
        predicate = 'B';
    } else if (finalScore >= 66) {
        predicate = 'C';
    }

    return { finalScore, predicate };
}

export default function GradebookPage({
    portal,
    backUrl,
    saveUrl,
    assignment,
    defaultKktp,
    anyLocked,
    hasAnyPublishedReport,
    rows,
}: Props) {
    const Layout = portal === 'admin' ? AdminLayout : TutorLayout;

    const form = useForm({
        kktp: String(defaultKktp),
        regenerate_descriptions: false,
        lock_scores: anyLocked,
        rows: rows.map((row) => ({
            student_id: row.student_id,
            formative_score: row.formative_score !== null ? String(row.formative_score) : '',
            summative_score: row.summative_score !== null ? String(row.summative_score) : '',
            practical_score: row.practical_score !== null ? String(row.practical_score) : '',
            competency_description: row.competency_description,
        })),
    });

    const kktpValue = parseScore(form.data.kktp) ?? 70;
    const suggestedCount = rows.filter((r) => r.suggested_formative_score !== null).length;

    const updateCell = (
        index: number,
        field: 'formative_score' | 'summative_score' | 'practical_score' | 'competency_description',
        value: string,
    ): void => {
        const next = form.data.rows.map((item, idx) =>
            idx === index ? { ...item, [field]: value } : item,
        );
        form.setData('rows', next);
    };

    const copySuggestedFormatives = (): void => {
        const next = form.data.rows.map((item, idx) => {
            const source = rows[idx];
            if (source && source.suggested_formative_score !== null) {
                return {
                    ...item,
                    formative_score: String(source.suggested_formative_score),
                };
            }

            return item;
        });
        form.setData('rows', next);
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post(saveUrl, { preserveScroll: true });
    };

    return (
        <Layout>
            <SeoHead title={`Buku Nilai ${assignment.subject_name} — ${assignment.study_group_name}`} />

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href={backUrl}
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533D] hover:underline"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                            Kembali ke Daftar Penilaian
                        </Link>
                        <h1 className="mt-2 text-2xl font-bold text-slate-900">
                            Buku Nilai: {assignment.subject_name}
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {assignment.study_group_name} ({assignment.program_name} &bull; {assignment.level_name}) &mdash;{' '}
                            {assignment.semester_label}
                        </p>
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        <Save className="h-4 w-4" aria-hidden="true" />
                        {form.processing ? 'Menyimpan...' : 'Simpan Nilai & Hitung SKK'}
                    </Button>
                </div>

                {/* Metadata & CP Summary */}
                <Card className="p-5 space-y-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge tone="primary">{assignment.subject_code}</Badge>
                        <Badge tone="neutral">{labelKategoriMapel(assignment.subject_category)}</Badge>
                        <Badge tone="accent">Bobot {assignment.skk_weight} SKK</Badge>
                        <Badge tone="neutral">{labelModusBelajar(assignment.learning_mode)}</Badge>
                        <span className="text-xs text-slate-600">
                            Tutor Pengampu: <strong className="text-slate-900">{assignment.tutor_name}</strong>
                        </span>
                    </div>

                    {assignment.cp_summary && (
                        <div className="rounded-lg border border-[#14533D]/15 bg-[#E9F3EE]/50 px-4 py-3 text-xs text-slate-700">
                            <p className="font-semibold text-[#14533D]">
                                Ringkasan Capaian Pembelajaran (Acuan Deskripsi Otomatis):
                            </p>
                            <p className="mt-1 leading-relaxed">{assignment.cp_summary}</p>
                        </div>
                    )}

                    {hasAnyPublishedReport && (
                        <div className="flex items-start gap-2.5 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                            <ShieldAlert className="h-4 w-4 shrink-0 mt-0.5 text-amber-700" aria-hidden="true" />
                            <p>
                                Sebagian Warga Belajar di kelas ini telah memiliki e-Rapor berstatus{' '}
                                <strong>Terbit Resmi</strong>. Perubahan nilai tidak otomatis mengubah dokumen PDF yang
                                sudah terbit kecuali e-Rapor dikompilasi dan diterbitkan ulang oleh pengelola.
                            </p>
                        </div>
                    )}

                    {/* Toolbar Controls */}
                    <div className="grid gap-4 border-t border-slate-100 pt-4 md:grid-cols-12 items-end">
                        <div className="md:col-span-3">
                            <FieldLabel htmlFor="kktp" required>
                                KKTP Ketuntasan SKK (0–100)
                            </FieldLabel>
                            <Input
                                id="kktp"
                                type="number"
                                min={0}
                                max={100}
                                step="0.5"
                                value={form.data.kktp}
                                onChange={(e) => form.setData('kktp', e.target.value)}
                            />
                            <FieldError message={form.errors.kktp} />
                        </div>

                        <div className="md:col-span-5 flex flex-wrap gap-4 pb-1.5">
                            <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300"
                                    checked={form.data.regenerate_descriptions}
                                    onChange={(e) =>
                                        form.setData('regenerate_descriptions', e.target.checked)
                                    }
                                />
                                <Sparkles className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                Perbarui semua deskripsi otomatis dari CP
                            </label>
                            <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300"
                                    checked={form.data.lock_scores}
                                    onChange={(e) => form.setData('lock_scores', e.target.checked)}
                                />
                                <Lock className="h-3.5 w-3.5 text-slate-500" aria-hidden="true" />
                                Tandai nilai final terkunci
                            </label>
                        </div>

                        <div className="md:col-span-4 flex justify-start md:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={suggestedCount === 0}
                                onClick={copySuggestedFormatives}
                            >
                                <CopyCheck className="h-4 w-4" aria-hidden="true" />
                                Salin Nilai Tugas ke Formatif ({suggestedCount} WB)
                            </Button>
                        </div>
                    </div>
                </Card>

                {/* Gradebook Table */}
                <Card className="overflow-hidden">
                    <div
                        tabIndex={0}
                        role="region"
                        aria-label={`Tabel input nilai ${assignment.subject_name}`}
                        className="table-scroll-region"
                    >
                        <table className="w-full min-w-[980px] text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-3 py-3 w-56">Warga Belajar</th>
                                    <th className="px-2 py-3 w-28 text-center">Formatif</th>
                                    <th className="px-2 py-3 w-28 text-center">Sumatif</th>
                                    <th className="px-2 py-3 w-28 text-center">Praktik (Ops.)</th>
                                    <th className="px-3 py-3 w-28 text-center">Nilai Akhir</th>
                                    <th className="px-3 py-3 w-32 text-center">SKK ({assignment.skk_weight})</th>
                                    <th className="px-3 py-3">Deskripsi Capaian Kompetensi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.map((meta, idx) => {
                                    const row = form.data.rows[idx];
                                    const f = parseScore(row?.formative_score ?? '');
                                    const s = parseScore(row?.summative_score ?? '');
                                    const p = parseScore(row?.practical_score ?? '');
                                    const calc = previewScore(f, s, p);
                                    const achieved = calc.finalScore !== null && calc.finalScore >= kktpValue;

                                    return (
                                        <tr key={meta.student_id} className="align-top hover:bg-slate-50/60">
                                            <td className="px-3 py-3">
                                                <p className="font-semibold text-slate-900">{meta.full_name}</p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    NIS {meta.nis_local} &bull; {meta.gender}
                                                </p>
                                                <div className="mt-1 flex flex-wrap gap-1">
                                                    {meta.suggested_formative_score !== null && (
                                                        <Badge tone="info">
                                                            Tugas ({meta.graded_tasks_count}):{' '}
                                                            {meta.suggested_formative_score}
                                                        </Badge>
                                                    )}
                                                    {meta.has_published_report && (
                                                        <Badge tone="warning">Rapor Terbit</Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-2 py-3">
                                                <Input
                                                    aria-label={`Nilai formatif ${meta.full_name}`}
                                                    type="number"
                                                    min={0}
                                                    max={100}
                                                    step="0.5"
                                                    className="h-9 text-center font-mono tabular-nums"
                                                    placeholder="0-100"
                                                    value={row?.formative_score ?? ''}
                                                    onChange={(e) =>
                                                        updateCell(idx, 'formative_score', e.target.value)
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-3">
                                                <Input
                                                    aria-label={`Nilai sumatif ${meta.full_name}`}
                                                    type="number"
                                                    min={0}
                                                    max={100}
                                                    step="0.5"
                                                    className="h-9 text-center font-mono tabular-nums"
                                                    placeholder="0-100"
                                                    value={row?.summative_score ?? ''}
                                                    onChange={(e) =>
                                                        updateCell(idx, 'summative_score', e.target.value)
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-3">
                                                <Input
                                                    aria-label={`Nilai praktik ${meta.full_name}`}
                                                    type="number"
                                                    min={0}
                                                    max={100}
                                                    step="0.5"
                                                    className="h-9 text-center font-mono tabular-nums"
                                                    placeholder="Opsional"
                                                    value={row?.practical_score ?? ''}
                                                    onChange={(e) =>
                                                        updateCell(idx, 'practical_score', e.target.value)
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                {calc.finalScore !== null ? (
                                                    <div className="space-y-1">
                                                        <p className="font-mono text-base font-bold text-slate-900 tabular-nums">
                                                            {calc.finalScore.toFixed(2)}
                                                        </p>
                                                        <Badge tone={tonePredikat(calc.predicate)}>
                                                            Predikat {calc.predicate}
                                                        </Badge>
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Belum diisi</span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                {calc.finalScore !== null ? (
                                                    achieved ? (
                                                        <Badge tone="success">
                                                            <CheckCircle2 className="h-3 w-3" aria-hidden="true" />
                                                            +{assignment.skk_weight} SKK
                                                        </Badge>
                                                    ) : (
                                                        <Badge tone="danger">0 SKK</Badge>
                                                    )
                                                ) : (
                                                    <span className="text-xs text-slate-400">&mdash;</span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Textarea
                                                    aria-label={`Deskripsi capaian kompetensi ${meta.full_name}`}
                                                    rows={2}
                                                    className="min-h-16 text-xs"
                                                    placeholder="Kosongkan agar sistem menyusun deskripsi otomatis dari Capaian Pembelajaran..."
                                                    value={row?.competency_description ?? ''}
                                                    onChange={(e) =>
                                                        updateCell(idx, 'competency_description', e.target.value)
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3">
                        <p className="text-xs text-slate-600">
                            Bobot otomatis: jika Nilai Praktik diisi (30/30/40), jika dikosongkan (40% Formatif + 60%
                            Sumatif).
                        </p>
                        <Button type="submit" disabled={form.processing}>
                            <Save className="h-4 w-4" aria-hidden="true" />
                            {form.processing ? 'Menyimpan...' : 'Simpan Buku Nilai'}
                        </Button>
                    </div>
                </Card>
            </form>
        </Layout>
    );
}
