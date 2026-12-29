import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowUpRight,
    Award,
    CheckCircle2,
    ExternalLink,
    FileBadge2,
    FileDown,
    GraduationCap,
    Pencil,
    QrCode,
    Save,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal, labelKeputusanRapor } from '@/lib/utils';

interface StudyGroupOption {
    id: number;
    code: string;
    name: string;
    program_name: string;
    level_name: string;
    phase_code: string;
    active_students_count: number;
    capacity: number;
}

interface UpkRow {
    student_id: number;
    nis_local: string;
    nisn: string | null;
    full_name: string;
    exam_number: string;
    written_score: number | null;
    practical_score: number | null;
    final_upk_score: number | null;
    is_passed: boolean;
    upk_subjects_recorded: number;
    upk_average_overall: number | null;
}

interface PromotionCandidate {
    student_id: number;
    nis_local: string;
    full_name: string;
    current_level_name: string;
    average_score: number;
    earned_skk: number;
    latest_promotion_decision: string | null;
}

interface TargetLevelOption {
    id: number;
    name: string;
    phase_code: string;
    min_skk_required: number;
}

interface TargetGroupOption {
    id: number;
    name: string;
    code: string;
    program_level_id: number;
    level_name: string;
    active_students_count: number;
    capacity: number;
}

interface GraduationCandidate {
    student_id: number;
    nis_local: string;
    nisn: string | null;
    full_name: string;
    program_name: string;
    level_name: string;
    report_average_score: number;
    upk_average_score: number;
    upk_subjects_count: number;
    predicted_final_score: number;
    total_skk_earned: number;
    skk_target_required: number;
}

interface GraduationRecordItem {
    id: number;
    skl_number: string;
    exam_participant_number: string | null;
    student_id: number;
    nis_local: string;
    nisn: string | null;
    student_name: string;
    program_name: string;
    final_study_group_name: string;
    academic_year_name: string;
    report_average_score: number;
    upk_average_score: number;
    final_graduation_score: number;
    total_skk_earned: number;
    skk_target_required: number;
    decision: string;
    graduation_date: string;
    plenary_meeting_date: string | null;
    diploma_serial_number: string;
    diploma_issued_date: string;
    verification_code: string | null;
    verification_url: string | null;
    skl_pdf_url: string;
    update_diploma_url: string;
}

interface Props {
    activeTab: 'upk' | 'kenaikan' | 'kelulusan';
    canManageUpk: boolean;
    canManageGraduation: boolean;
    academicYears: Array<{ id: number; name: string; is_active: boolean }>;
    studyGroups: StudyGroupOption[];
    subjects: Array<{ id: number; code: string; name: string; group_category: string }>;
    filters: {
        academic_year_id: number | string;
        study_group_id: number | string;
        subject_id: number | string;
    };
    selectedGroupInfo: {
        id: number;
        name: string;
        program_name: string;
        level_name: string;
    } | null;
    upkRows: UpkRow[];
    promotionCandidates: PromotionCandidate[];
    targetProgramLevels: TargetLevelOption[];
    targetStudyGroups: TargetGroupOption[];
    graduationCandidates: GraduationCandidate[];
    graduationRecords: GraduationRecordItem[];
}

function previewUpkFinal(writtenStr: string, practicalStr: string): number | null {
    const w = writtenStr.trim() === '' ? null : Number(writtenStr);
    const p = practicalStr.trim() === '' ? null : Number(practicalStr);
    if ((w === null || Number.isNaN(w)) && (p === null || Number.isNaN(p))) {
        return null;
    }
    const wv = w !== null && !Number.isNaN(w) ? w : 0;
    if (p !== null && !Number.isNaN(p)) {
        return Math.round((wv * 0.6 + p * 0.4) * 100) / 100;
    }

    return Math.round(wv * 100) / 100;
}

function UpkScoreForm({
    academicYearId,
    subjectId,
    upkRows,
    canManageUpk,
}: {
    academicYearId: number | string;
    subjectId: number | string;
    upkRows: UpkRow[];
    canManageUpk: boolean;
}) {
    const form = useForm({
        academic_year_id: String(academicYearId),
        subject_id: String(subjectId),
        passing_threshold: '70',
        rows: upkRows.map((r) => ({
            student_id: r.student_id,
            exam_number: r.exam_number,
            written_score: r.written_score !== null ? String(r.written_score) : '',
            practical_score: r.practical_score !== null ? String(r.practical_score) : '',
        })),
    });

    const updateRow = (
        index: number,
        field: 'exam_number' | 'written_score' | 'practical_score',
        value: string,
    ): void => {
        const next = form.data.rows.map((item, idx) =>
            idx === index ? { ...item, [field]: value } : item,
        );
        form.setData('rows', next);
    };

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post('/admin/kelulusan-upk/nilai-upk', { preserveScroll: true });
    };

    if (upkRows.length === 0) {
        return (
            <EmptyState
                title="Tidak Ada Warga Belajar Aktif di Rombel Ini"
                description="Pilih rombongan belajar yang memiliki Warga Belajar aktif untuk menginput nilai Ujian Pendidikan Kesetaraan (UPK)."
            />
        );
    }

    return (
        <form onSubmit={handleSubmit}>
            <Card className="overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">
                            Daftar Nilai Peserta Ujian Pendidikan Kesetaraan (UPK)
                        </h2>
                        <p className="text-xs text-slate-500">
                            Nilai Akhir UPK = 60% Tulis + 40% Praktik (atau 100% Tulis bila tanpa ujian praktik). Batas
                            lulus standar 70,00.
                        </p>
                    </div>
                    {canManageUpk && (
                        <Button type="submit" size="sm" disabled={form.processing}>
                            <Save className="h-4 w-4" aria-hidden="true" />
                            {form.processing ? 'Menyimpan...' : 'Simpan Nilai UPK'}
                        </Button>
                    )}
                </div>

                <div
                    tabIndex={0}
                    role="region"
                    aria-label="Tabel input nilai UPK"
                    className="table-scroll-region"
                >
                    <table className="w-full min-w-[840px] text-left text-sm">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Warga Belajar</th>
                                <th className="px-3 py-3 w-48">No. Peserta UPK</th>
                                <th className="px-3 py-3 w-28 text-center">Nilai Tulis</th>
                                <th className="px-3 py-3 w-28 text-center">Praktik (Ops.)</th>
                                <th className="px-3 py-3 w-28 text-center">Akhir UPK</th>
                                <th className="px-3 py-3 text-center">Status Mapel</th>
                                <th className="px-4 py-3 text-right">Rekap UPK WB</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {upkRows.map((meta, idx) => {
                                const row = form.data.rows[idx];
                                const finalScore = previewUpkFinal(
                                    row?.written_score ?? '',
                                    row?.practical_score ?? '',
                                );
                                const passed = finalScore !== null && finalScore >= 70;

                                return (
                                    <tr key={meta.student_id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{meta.full_name}</p>
                                            <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                NIS {meta.nis_local}
                                                {meta.nisn ? ` • NISN ${meta.nisn}` : ''}
                                            </p>
                                        </td>
                                        <td className="px-3 py-3">
                                            <Input
                                                aria-label={`Nomor peserta UPK ${meta.full_name}`}
                                                disabled={!canManageUpk}
                                                className="h-9 font-mono text-xs"
                                                placeholder="UPK-2026-001"
                                                value={row?.exam_number ?? ''}
                                                onChange={(e) => updateRow(idx, 'exam_number', e.target.value)}
                                            />
                                        </td>
                                        <td className="px-3 py-3">
                                            <Input
                                                aria-label={`Nilai tulis UPK ${meta.full_name}`}
                                                type="number"
                                                min={0}
                                                max={100}
                                                step="0.5"
                                                disabled={!canManageUpk}
                                                className="h-9 text-center font-mono tabular-nums"
                                                value={row?.written_score ?? ''}
                                                onChange={(e) => updateRow(idx, 'written_score', e.target.value)}
                                            />
                                        </td>
                                        <td className="px-3 py-3">
                                            <Input
                                                aria-label={`Nilai praktik UPK ${meta.full_name}`}
                                                type="number"
                                                min={0}
                                                max={100}
                                                step="0.5"
                                                disabled={!canManageUpk}
                                                className="h-9 text-center font-mono tabular-nums"
                                                placeholder="Ops."
                                                value={row?.practical_score ?? ''}
                                                onChange={(e) => updateRow(idx, 'practical_score', e.target.value)}
                                            />
                                        </td>
                                        <td className="px-3 py-3 text-center font-mono font-bold text-slate-900 tabular-nums">
                                            {finalScore !== null ? finalScore.toFixed(2) : '-'}
                                        </td>
                                        <td className="px-3 py-3 text-center">
                                            {finalScore !== null ? (
                                                <Badge tone={passed ? 'success' : 'danger'}>
                                                    {passed ? 'Lulus Mapel' : 'Remedial'}
                                                </Badge>
                                            ) : (
                                                <span className="text-xs text-slate-400">Belum dinilai</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right font-mono text-xs text-slate-600 tabular-nums">
                                            {meta.upk_subjects_recorded} mapel
                                            {meta.upk_average_overall !== null
                                                ? ` (Rata: ${meta.upk_average_overall.toFixed(2)})`
                                                : ''}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </Card>
        </form>
    );
}

function PromotionPanel({
    fromStudyGroupId,
    selectedGroupInfo,
    promotionCandidates,
    targetProgramLevels,
    targetStudyGroups,
    canManageGraduation,
}: {
    fromStudyGroupId: number | string;
    selectedGroupInfo: Props['selectedGroupInfo'];
    promotionCandidates: PromotionCandidate[];
    targetProgramLevels: TargetLevelOption[];
    targetStudyGroups: TargetGroupOption[];
    canManageGraduation: boolean;
}) {
    const initialLevelId = targetProgramLevels[0]?.id ? String(targetProgramLevels[0].id) : '';
    const initialGroup = targetStudyGroups.find(
        (g) => String(g.program_level_id) === initialLevelId,
    );

    const [selectedIds, setSelectedIds] = useState<number[]>(() =>
        promotionCandidates.map((c) => c.student_id),
    );
    const [confirmOpen, setConfirmOpen] = useState(false);

    const form = useForm({
        from_study_group_id: String(fromStudyGroupId),
        target_program_level_id: initialLevelId,
        to_study_group_id: initialGroup ? String(initialGroup.id) : '',
        student_ids: promotionCandidates.map((c) => c.student_id),
        effective_date: new Date().toISOString().slice(0, 10),
        reason: 'Rapat Pleno Kenaikan Tingkatan / Fase Semester Genap',
    });

    const filteredTargetGroups = targetStudyGroups.filter(
        (g) => String(g.program_level_id) === String(form.data.target_program_level_id),
    );

    const toggleStudent = (id: number): void => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const openConfirm = (): void => {
        form.setData('student_ids', selectedIds);
        setConfirmOpen(true);
    };

    const executePromotion = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post('/admin/kelulusan-upk/kenaikan-fase', {
            preserveScroll: true,
            onSuccess: () => setConfirmOpen(false),
        });
    };

    if (promotionCandidates.length === 0) {
        return (
            <EmptyState
                title="Tidak Ada Warga Belajar Aktif di Rombel Asal"
                description="Pilih rombongan belajar asal yang masih memiliki Warga Belajar aktif."
            />
        );
    }

    return (
        <>
            <div className="grid gap-6 lg:grid-cols-12">
                <Card className="overflow-hidden lg:col-span-7">
                    <div className="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <div>
                            <h2 className="text-sm font-bold text-slate-900">
                                Pilih Warga Belajar ({selectedIds.length}/{promotionCandidates.length} terpilih)
                            </h2>
                            <p className="text-xs text-slate-500">
                                Asal: {selectedGroupInfo?.name} ({selectedGroupInfo?.level_name})
                            </p>
                        </div>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    setSelectedIds(promotionCandidates.map((c) => c.student_id))
                                }
                            >
                                Pilih Semua
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setSelectedIds([])}
                            >
                                Kosongkan
                            </Button>
                        </div>
                    </div>
                    <div
                        tabIndex={0}
                        role="region"
                        aria-label="Kandidat kenaikan fase"
                        className="table-scroll-region"
                    >
                        <table className="w-full min-w-[540px] text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-4 py-2.5 w-10">Pilih</th>
                                    <th className="px-3 py-2.5">Warga Belajar</th>
                                    <th className="px-3 py-2.5 text-center">Rata-Rata</th>
                                    <th className="px-3 py-2.5 text-center">SKK</th>
                                    <th className="px-3 py-2.5">Rekomendasi Rapor</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {promotionCandidates.map((c) => (
                                    <tr key={c.student_id}>
                                        <td className="px-4 py-3">
                                            <input
                                                type="checkbox"
                                                aria-label={`Pilih ${c.full_name} untuk kenaikan fase`}
                                                className="h-4 w-4 rounded border-slate-300"
                                                checked={selectedIds.includes(c.student_id)}
                                                onChange={() => toggleStudent(c.student_id)}
                                            />
                                        </td>
                                        <td className="px-3 py-3">
                                            <p className="font-semibold text-slate-900">{c.full_name}</p>
                                            <p className="font-mono text-xs text-slate-500">NIS {c.nis_local}</p>
                                        </td>
                                        <td className="px-3 py-3 text-center font-mono text-xs font-bold tabular-nums">
                                            {c.average_score.toFixed(2)}
                                        </td>
                                        <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                            {c.earned_skk} SKK
                                        </td>
                                        <td className="px-3 py-3 text-xs text-slate-600">
                                            {labelKeputusanRapor(c.latest_promotion_decision)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card className="p-5 lg:col-span-5 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">Tujuan Kenaikan Fase</h2>
                    <div>
                        <FieldLabel htmlFor="target_level" required>
                            Tingkatan / Fase Tujuan ({selectedGroupInfo?.program_name})
                        </FieldLabel>
                        <SelectNative
                            id="target_level"
                            value={form.data.target_program_level_id}
                            onChange={(e) => {
                                const nextLevelId = e.target.value;
                                const matching = targetStudyGroups.find(
                                    (g) => String(g.program_level_id) === nextLevelId,
                                );
                                form.setData({
                                    ...form.data,
                                    target_program_level_id: nextLevelId,
                                    to_study_group_id: matching ? String(matching.id) : '',
                                });
                            }}
                        >
                            {targetProgramLevels.map((lvl) => (
                                <option key={lvl.id} value={lvl.id}>
                                    {lvl.name} ({lvl.phase_code} • min {lvl.min_skk_required} SKK)
                                </option>
                            ))}
                        </SelectNative>
                        <FieldError message={form.errors.target_program_level_id} />
                    </div>

                    <div>
                        <FieldLabel htmlFor="target_group" required>
                            Rombel Tujuan
                        </FieldLabel>
                        <SelectNative
                            id="target_group"
                            value={form.data.to_study_group_id}
                            onChange={(e) => form.setData('to_study_group_id', e.target.value)}
                        >
                            <option value="">-- Pilih Rombel Tujuan --</option>
                            {filteredTargetGroups.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {g.name} ({g.active_students_count}/{g.capacity} WB)
                                </option>
                            ))}
                        </SelectNative>
                        <FieldError message={form.errors.to_study_group_id} />
                        {filteredTargetGroups.length === 0 && (
                            <p className="mt-1 text-xs text-amber-700">
                                Belum ada rombel aktif lain pada fase tujuan ini. Buat rombel terlebih dahulu di menu
                                Rombongan Belajar.
                            </p>
                        )}
                    </div>

                    <div>
                        <FieldLabel htmlFor="promo_date" required>
                            Tanggal Efektif Kenaikan
                        </FieldLabel>
                        <Input
                            id="promo_date"
                            type="date"
                            value={form.data.effective_date}
                            onChange={(e) => form.setData('effective_date', e.target.value)}
                        />
                    </div>

                    <div>
                        <FieldLabel htmlFor="promo_reason" required>
                            Dasar / Berita Acara Rapat
                        </FieldLabel>
                        <Textarea
                            id="promo_reason"
                            rows={2}
                            value={form.data.reason}
                            onChange={(e) => form.setData('reason', e.target.value)}
                        />
                        <FieldError message={form.errors.reason} />
                    </div>

                    {canManageGraduation && (
                        <Button
                            type="button"
                            className="w-full"
                            disabled={selectedIds.length === 0 || !form.data.to_study_group_id}
                            onClick={openConfirm}
                        >
                            <ArrowUpRight className="h-4 w-4" aria-hidden="true" />
                            Proses Kenaikan Fase ({selectedIds.length} WB)
                        </Button>
                    )}
                </Card>
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent
                    title="Konfirmasi Kenaikan Tingkatan / Fase Massal"
                    description={`Sebanyak ${selectedIds.length} Warga Belajar akan dipindahkan ke Tingkatan/Fase dan Rombel tujuan serta dicatat pada riwayat status Buku Induk.`}
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={executePromotion} className="space-y-4">
                        <p className="text-sm text-slate-700">
                            Pastikan rapat pleno kenaikan fase telah disetujui dan kapasitas rombel tujuan mencukupi.
                        </p>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setConfirmOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                {form.processing ? 'Memproses...' : 'Ya, Naikkan Fase Sekarang'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function GraduationCandidatesPanel({
    academicYearId,
    selectedGroupInfo,
    graduationCandidates,
    canManageGraduation,
}: {
    academicYearId: number | string;
    selectedGroupInfo: Props['selectedGroupInfo'];
    graduationCandidates: GraduationCandidate[];
    canManageGraduation: boolean;
}) {
    const [selectedIds, setSelectedIds] = useState<number[]>(() =>
        graduationCandidates.map((c) => c.student_id),
    );
    const [serials, setSerials] = useState<Record<number, string>>({});
    const [confirmOpen, setConfirmOpen] = useState(false);

    const form = useForm({
        academic_year_id: String(academicYearId),
        student_ids: graduationCandidates.map((c) => c.student_id),
        graduation_date: new Date().toISOString().slice(0, 10),
        plenary_meeting_date: new Date().toISOString().slice(0, 10),
        notes: 'Memenuhi ketuntasan SKK, kehadiran, dan Ujian Pendidikan Kesetaraan (UPK).',
        diploma_serials: {} as Record<number, string>,
    });

    const toggleStudent = (id: number): void => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const openConfirm = (): void => {
        const cleanedSerials: Record<number, string> = {};
        for (const id of selectedIds) {
            const val = (serials[id] ?? '').trim();
            if (val !== '') {
                cleanedSerials[id] = val;
            }
        }
        form.setData({
            ...form.data,
            student_ids: selectedIds,
            diploma_serials: cleanedSerials,
        });
        setConfirmOpen(true);
    };

    const executeGraduation = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post('/admin/kelulusan-upk/tetapkan-lulus', {
            preserveScroll: true,
            onSuccess: () => setConfirmOpen(false),
        });
    };

    return (
        <>
            <Card className="overflow-hidden">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-base font-bold text-slate-900">
                        Penetapan Kelulusan Massal — {selectedGroupInfo?.name ?? 'Rombel Terpilih'}
                    </h2>
                    <p className="text-xs text-slate-500">
                        Nilai Akhir Kelulusan = 60% Rata-Rata Rapor + 40% Rata-Rata UPK. Penetapan otomatis memperbarui
                        status Buku Induk menjadi Lulus dan menerbitkan nomor SKL + QR Publik.
                    </p>
                </div>

                {graduationCandidates.length === 0 ? (
                    <div className="p-6">
                        <EmptyState
                            title="Tidak Ada Kandidat Aktif di Rombel Ini"
                            description="Seluruh Warga Belajar pada rombel ini mungkin telah diluluskan atau belum ada peserta aktif."
                        />
                    </div>
                ) : (
                    <div className="space-y-4 p-5">
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Kandidat kelulusan massal"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[840px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-3 py-2.5 w-10">Pilih</th>
                                        <th className="px-3 py-2.5">Warga Belajar</th>
                                        <th className="px-3 py-2.5 text-center">Rapor</th>
                                        <th className="px-3 py-2.5 text-center">UPK</th>
                                        <th className="px-3 py-2.5 text-center">Prediksi Akhir</th>
                                        <th className="px-3 py-2.5 text-center">SKK</th>
                                        <th className="px-3 py-2.5 w-52">No. Seri Ijazah (Ops.)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {graduationCandidates.map((c) => (
                                        <tr key={c.student_id}>
                                            <td className="px-3 py-3">
                                                <input
                                                    type="checkbox"
                                                    aria-label={`Luluskan ${c.full_name}`}
                                                    className="h-4 w-4 rounded border-slate-300"
                                                    checked={selectedIds.includes(c.student_id)}
                                                    onChange={() => toggleStudent(c.student_id)}
                                                />
                                            </td>
                                            <td className="px-3 py-3">
                                                <p className="font-semibold text-slate-900">{c.full_name}</p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    NIS {c.nis_local} &bull; {c.level_name}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {c.report_average_score.toFixed(2)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {c.upk_subjects_count > 0
                                                    ? `${c.upk_average_score.toFixed(2)} (${c.upk_subjects_count} mp)`
                                                    : 'Belum ada'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-sm font-bold text-[#14533D] tabular-nums">
                                                {c.predicted_final_score.toFixed(2)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-xs tabular-nums">
                                                {c.total_skk_earned}/{c.skk_target_required}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Input
                                                    aria-label={`Nomor seri ijazah ${c.full_name}`}
                                                    className="h-9 font-mono text-xs"
                                                    placeholder="Bisa diisi menyusul"
                                                    value={serials[c.student_id] ?? ''}
                                                    onChange={(e) =>
                                                        setSerials((prev) => ({
                                                            ...prev,
                                                            [c.student_id]: e.target.value,
                                                        }))
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-3 items-end">
                            <div>
                                <FieldLabel htmlFor="grad_date" required>
                                    Tanggal Kelulusan Resmi
                                </FieldLabel>
                                <Input
                                    id="grad_date"
                                    type="date"
                                    value={form.data.graduation_date}
                                    onChange={(e) => form.setData('graduation_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="plenary_date">Tanggal Rapat Pleno</FieldLabel>
                                <Input
                                    id="plenary_date"
                                    type="date"
                                    value={form.data.plenary_meeting_date}
                                    onChange={(e) => form.setData('plenary_meeting_date', e.target.value)}
                                />
                            </div>
                            <div>
                                {canManageGraduation && (
                                    <Button
                                        type="button"
                                        className="w-full"
                                        disabled={selectedIds.length === 0}
                                        onClick={openConfirm}
                                    >
                                        <GraduationCap className="h-4 w-4" aria-hidden="true" />
                                        Tetapkan LULUS &amp; Terbitkan SKL ({selectedIds.length} WB)
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </Card>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent
                    title="Konfirmasi Penetapan Kelulusan & Penerbitan SKL"
                    description={`Sebanyak ${selectedIds.length} Warga Belajar akan dinyatakan LULUS, dikeluarkan dari rombel aktif, dan diterbitkan SKL beserta QR verifikasi publik.`}
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={executeGraduation} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="grad_notes">Catatan Berita Acara Kelulusan</FieldLabel>
                            <Textarea
                                id="grad_notes"
                                rows={2}
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                autoFocus
                                onClick={() => setConfirmOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                <GraduationCap className="h-4 w-4" aria-hidden="true" />
                                {form.processing ? 'Menetapkan...' : 'Ya, Tetapkan LULUS'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

export default function UpkAndGraduation({
    activeTab,
    canManageUpk,
    canManageGraduation,
    academicYears,
    studyGroups,
    subjects,
    filters,
    selectedGroupInfo,
    upkRows,
    promotionCandidates,
    targetProgramLevels,
    targetStudyGroups,
    graduationCandidates,
    graduationRecords,
}: Props) {
    const [editingDiploma, setEditingDiploma] = useState<GraduationRecordItem | null>(null);
    const diplomaForm = useForm({
        diploma_serial_number: '',
        diploma_issued_date: '',
    });

    const navigateWithFilters = (
        patch: Partial<{ tab: string; academic_year_id: string; study_group_id: string; subject_id: string }>,
    ): void => {
        router.get(
            '/admin/kelulusan-upk',
            {
                tab: patch.tab ?? activeTab,
                academic_year_id: patch.academic_year_id ?? filters.academic_year_id,
                study_group_id: patch.study_group_id ?? filters.study_group_id,
                subject_id: patch.subject_id ?? filters.subject_id,
            },
            { preserveScroll: true },
        );
    };

    const openDiplomaEditor = (rec: GraduationRecordItem): void => {
        diplomaForm.setData({
            diploma_serial_number: rec.diploma_serial_number,
            diploma_issued_date: rec.diploma_issued_date || rec.graduation_date,
        });
        setEditingDiploma(rec);
    };

    const saveDiplomaSerial = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!editingDiploma) {
            return;
        }
        diplomaForm.put(editingDiploma.update_diploma_url, {
            preserveScroll: true,
            onSuccess: () => setEditingDiploma(null),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="UPK, Kenaikan Fase & Kelulusan — Workspace Manajemen" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            UPK, Kenaikan Tingkatan/Fase &amp; Kelulusan
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Kelola nilai Ujian Pendidikan Kesetaraan (UPK), proses kenaikan fase massal per rombel,
                            penetapan kelulusan &amp; penerbitan SKL/Transkrip PDF ber-QR Code, serta pencatatan Nomor
                            Seri Ijazah.
                        </p>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href="/admin/penilaian-rapor">
                            <Award className="h-4 w-4" aria-hidden="true" />
                            &larr; Penilaian &amp; e-Rapor
                        </Link>
                    </Button>
                </div>

                {/* Accessible Tabs */}
                <div
                    role="tablist"
                    aria-label="Modul UPK dan Kelulusan"
                    className="flex flex-nowrap gap-2 overflow-x-auto border-b border-slate-200"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-upk"
                        aria-selected={activeTab === 'upk'}
                        onClick={() => navigateWithFilters({ tab: 'upk' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'upk' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        1. Nilai Ujian Pendidikan Kesetaraan (UPK)
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-kenaikan"
                        aria-selected={activeTab === 'kenaikan'}
                        onClick={() => navigateWithFilters({ tab: 'kenaikan' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'kenaikan' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        2. Kenaikan Tingkatan / Fase Massal
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-kelulusan"
                        aria-selected={activeTab === 'kelulusan'}
                        onClick={() => navigateWithFilters({ tab: 'kelulusan' })}
                        className={`shrink-0 px-4 py-2.5 text-sm font-semibold ${
                            activeTab === 'kelulusan' ? 'text-[#14533D]' : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        3. Kelulusan, SKL &amp; Nomor Seri Ijazah ({graduationRecords.length})
                    </button>
                </div>

                {/* Shared Context Filter Bar */}
                <Card className="p-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <div>
                            <FieldLabel htmlFor="ctx-year">Tahun Ajaran</FieldLabel>
                            <SelectNative
                                id="ctx-year"
                                value={String(filters.academic_year_id)}
                                onChange={(e) => navigateWithFilters({ academic_year_id: e.target.value })}
                            >
                                {academicYears.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {y.name} {y.is_active ? '(Aktif)' : ''}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="ctx-group">Rombongan Belajar</FieldLabel>
                            <SelectNative
                                id="ctx-group"
                                value={String(filters.study_group_id)}
                                onChange={(e) => navigateWithFilters({ study_group_id: e.target.value })}
                            >
                                {studyGroups.map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {g.name} ({g.program_name} • {g.level_name} • {g.active_students_count} WB)
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        {activeTab === 'upk' && (
                            <div>
                                <FieldLabel htmlFor="ctx-subject">Mata Pelajaran UPK</FieldLabel>
                                <SelectNative
                                    id="ctx-subject"
                                    value={String(filters.subject_id)}
                                    onChange={(e) => navigateWithFilters({ subject_id: e.target.value })}
                                >
                                    {subjects.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.code} — {s.name}
                                        </option>
                                    ))}
                                </SelectNative>
                            </div>
                        )}
                    </div>
                </Card>

                {/* TAB 1: UPK */}
                {activeTab === 'upk' && (
                    <div role="tabpanel" aria-labelledby="tab-upk">
                        <UpkScoreForm
                            key={`upk-${filters.academic_year_id}-${filters.study_group_id}-${filters.subject_id}`}
                            academicYearId={filters.academic_year_id}
                            subjectId={filters.subject_id}
                            upkRows={upkRows}
                            canManageUpk={canManageUpk}
                        />
                    </div>
                )}

                {/* TAB 2: MASS PROMOTION */}
                {activeTab === 'kenaikan' && (
                    <div role="tabpanel" aria-labelledby="tab-kenaikan" className="space-y-5">
                        <PromotionPanel
                            key={`promo-${filters.academic_year_id}-${filters.study_group_id}`}
                            fromStudyGroupId={filters.study_group_id}
                            selectedGroupInfo={selectedGroupInfo}
                            promotionCandidates={promotionCandidates}
                            targetProgramLevels={targetProgramLevels}
                            targetStudyGroups={targetStudyGroups}
                            canManageGraduation={canManageGraduation}
                        />
                    </div>
                )}

                {/* TAB 3: MASS GRADUATION & SKL + DIPLOMA SERIAL */}
                {activeTab === 'kelulusan' && (
                    <div role="tabpanel" aria-labelledby="tab-kelulusan" className="space-y-6">
                        <GraduationCandidatesPanel
                            key={`grad-${filters.academic_year_id}-${filters.study_group_id}`}
                            academicYearId={filters.academic_year_id}
                            selectedGroupInfo={selectedGroupInfo}
                            graduationCandidates={graduationCandidates}
                            canManageGraduation={canManageGraduation}
                        />

                        {/* Section B: Official Graduation & SKL Records */}
                        <Card className="overflow-hidden">
                            <div className="border-b border-slate-200 px-5 py-4">
                                <h2 className="text-base font-bold text-slate-900">
                                    Arsip Kelulusan, SKL &amp; Nomor Seri Ijazah ({graduationRecords.length})
                                </h2>
                            </div>

                            {graduationRecords.length === 0 ? (
                                <div className="p-6">
                                    <EmptyState
                                        title="Belum Ada Catatan Kelulusan pada Tahun Ajaran Ini"
                                        description="Lulusan yang telah ditetapkan melalui rapat pleno akan tampil di sini lengkap dengan SKL PDF, kode verifikasi QR, dan pencatatan Nomor Seri Ijazah."
                                    />
                                </div>
                            ) : (
                                <div
                                    tabIndex={0}
                                    role="region"
                                    aria-label="Arsip lulusan, SKL dan Nomor Seri Ijazah"
                                    className="table-scroll-region"
                                >
                                    <table className="w-full min-w-[920px] text-left text-sm">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                                            <tr>
                                                <th className="px-4 py-3">Nomor SKL &amp; Tanggal</th>
                                                <th className="px-4 py-3">Lulusan</th>
                                                <th className="px-3 py-3 text-center">Nilai Akhir</th>
                                                <th className="px-3 py-3">Nomor Seri Ijazah</th>
                                                <th className="px-3 py-3">Verifikasi QR</th>
                                                <th className="px-4 py-3 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {graduationRecords.map((rec) => (
                                                <tr key={rec.id} className="hover:bg-slate-50/70">
                                                    <td className="px-4 py-3">
                                                        <p className="font-mono text-xs font-bold text-[#14533D]">
                                                            {rec.skl_number}
                                                        </p>
                                                        <p className="text-[11px] text-slate-500">
                                                            Lulus {formatTanggal(rec.graduation_date)}
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <p className="font-semibold text-slate-900">
                                                            {rec.student_name}
                                                        </p>
                                                        <p className="text-xs text-slate-500">
                                                            NIS {rec.nis_local} &bull; {rec.program_name}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-3 text-center font-mono tabular-nums">
                                                        <p className="font-bold text-slate-900">
                                                            {rec.final_graduation_score.toFixed(2)}
                                                        </p>
                                                        <p className="text-[11px] text-slate-500">
                                                            Rapor {rec.report_average_score.toFixed(1)} • UPK{' '}
                                                            {rec.upk_average_score.toFixed(1)}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {rec.diploma_serial_number ? (
                                                            <div>
                                                                <Badge tone="primary">
                                                                    <FileBadge2
                                                                        className="h-3 w-3"
                                                                        aria-hidden="true"
                                                                    />
                                                                    {rec.diploma_serial_number}
                                                                </Badge>
                                                                {rec.diploma_issued_date && (
                                                                    <p className="mt-0.5 text-[11px] text-slate-500">
                                                                        Terbit {formatTanggal(rec.diploma_issued_date)}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <Badge tone="warning">Belum dicatat</Badge>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {rec.verification_code && rec.verification_url ? (
                                                            <a
                                                                href={rec.verification_url}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="inline-flex items-center gap-1 font-mono text-xs text-[#14533D] hover:underline"
                                                            >
                                                                <QrCode className="h-3.5 w-3.5" aria-hidden="true" />
                                                                {rec.verification_code}
                                                                <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                                            </a>
                                                        ) : (
                                                            <span className="text-xs text-slate-400">-</span>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3 text-right">
                                                        <div className="flex justify-end gap-1.5">
                                                            {canManageGraduation && (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => openDiplomaEditor(rec)}
                                                                >
                                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    Ijazah
                                                                </Button>
                                                            )}
                                                            <Button asChild size="sm">
                                                                <a
                                                                    href={rec.skl_pdf_url}
                                                                    target="_blank"
                                                                    rel="noreferrer"
                                                                >
                                                                    <FileDown
                                                                        className="h-3.5 w-3.5"
                                                                        aria-hidden="true"
                                                                    />
                                                                    SKL PDF
                                                                </a>
                                                            </Button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>
                    </div>
                )}
            </div>

            {/* Edit Diploma Serial Dialog */}
            <Dialog open={editingDiploma !== null} onOpenChange={(open) => !open && setEditingDiploma(null)}>
                <DialogContent
                    title={`Catat Nomor Seri Ijazah — ${editingDiploma?.student_name ?? ''}`}
                    description={`SKL ${editingDiploma?.skl_number ?? ''}. Nomor Seri Ijazah akan disinkronkan ke Buku Induk WB dan informasi QR Verifikasi Publik.`}
                    maxWidth="max-w-lg"
                >
                    <form onSubmit={saveDiplomaSerial} className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="diploma_serial_number">Nomor Seri Ijazah Resmi</FieldLabel>
                            <Input
                                id="diploma_serial_number"
                                className="font-mono"
                                placeholder="Contoh: DN-02/PC/2026/0012"
                                value={diplomaForm.data.diploma_serial_number}
                                onChange={(e) =>
                                    diplomaForm.setData('diploma_serial_number', e.target.value)
                                }
                            />
                            <FieldError message={diplomaForm.errors.diploma_serial_number} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="diploma_issued_date">Tanggal Terbit Ijazah</FieldLabel>
                            <Input
                                id="diploma_issued_date"
                                type="date"
                                value={diplomaForm.data.diploma_issued_date}
                                onChange={(e) => diplomaForm.setData('diploma_issued_date', e.target.value)}
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditingDiploma(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={diplomaForm.processing}>
                                <Save className="h-4 w-4" aria-hidden="true" />
                                {diplomaForm.processing ? 'Menyimpan...' : 'Simpan Nomor Ijazah'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
