import { Link, router, useForm } from '@inertiajs/react';
import { CalendarRange, ClipboardCheck, Eye, Plus, Search, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    formatRupiah,
    formatTanggal,
    labelJalurPendaftar,
    labelKondisiEkonomi,
    labelStatusPpdb,
    toneStatusPpdb,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface ApplicationRow {
    id: number;
    registration_number: string;
    full_name: string;
    nik: string | null;
    phone: string;
    entry_channel: string;
    applicant_type: string;
    economic_condition: string;
    wave_name: string;
    program_name: string;
    assigned_study_group_name: string | null;
    converted_nis_local: string | null;
    status: string;
    created_at: string | null;
}

interface WaveItem {
    id: number;
    academic_year_id: number;
    academic_year_name: string;
    code: string;
    name: string;
    registration_start: string;
    registration_end: string;
    quota: number;
    registration_fee: string;
    description: string;
    is_active: boolean;
    applications_count: number;
}

interface PpdbIndexProps {
    applications: Paginated<ApplicationRow>;
    waves: WaveItem[];
    summary: {
        menunggu_verifikasi: number;
        perlu_revisi: number;
        diterima: number;
        dikonversi_wb: number;
        ditolak: number;
    };
    programs: Array<{ id: number; name: string; code: string }>;
    academicYears: Array<{ id: number; name: string }>;
    filters: {
        cari: string;
        status: string;
        program_id: string | number;
        wave_id: string | number;
    };
    canCreateOffline: boolean;
    canManageWaves: boolean;
}

export default function AdminPpdbIndex({
    applications,
    waves,
    summary,
    programs,
    academicYears,
    filters,
    canCreateOffline,
    canManageWaves,
}: PpdbIndexProps) {
    const [activeTab, setActiveTab] = useState<'pendaftar' | 'gelombang'>('pendaftar');
    const [cari, setCari] = useState(filters.cari);
    const [status, setStatus] = useState(filters.status);
    const [programId, setProgramId] = useState(String(filters.program_id || ''));
    const [waveId, setWaveId] = useState(String(filters.wave_id || ''));

    const [waveDialogOpen, setWaveDialogOpen] = useState(false);
    const [editingWave, setEditingWave] = useState<WaveItem | null>(null);

    const waveForm = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        code: '',
        name: '',
        registration_start: '',
        registration_end: '',
        quota: '80',
        registration_fee: '0',
        description: '',
        is_active: true,
    });

    const applyFilters = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/ppdb',
            {
                cari: cari || undefined,
                status: status || undefined,
                program_id: programId || undefined,
                wave_id: waveId || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = (): void => {
        setCari('');
        setStatus('');
        setProgramId('');
        setWaveId('');
        router.get('/admin/ppdb', {}, { preserveState: true, replace: true });
    };

    const openCreateWave = (): void => {
        setEditingWave(null);
        waveForm.setData({
            academic_year_id: String(academicYears[0]?.id ?? ''),
            code: '',
            name: '',
            registration_start: '',
            registration_end: '',
            quota: '80',
            registration_fee: '0',
            description: '',
            is_active: true,
        });
        waveForm.clearErrors();
        setWaveDialogOpen(true);
    };

    const openEditWave = (wave: WaveItem): void => {
        setEditingWave(wave);
        waveForm.setData({
            academic_year_id: String(wave.academic_year_id),
            code: wave.code,
            name: wave.name,
            registration_start: wave.registration_start,
            registration_end: wave.registration_end,
            quota: String(wave.quota),
            registration_fee: wave.registration_fee,
            description: wave.description,
            is_active: wave.is_active,
        });
        waveForm.clearErrors();
        setWaveDialogOpen(true);
    };

    const submitWave = (e: React.FormEvent): void => {
        e.preventDefault();
        if (editingWave) {
            waveForm.put(`/admin/ppdb/gelombang/${editingWave.id}`, {
                onSuccess: () => setWaveDialogOpen(false),
            });
        } else {
            waveForm.post('/admin/ppdb/gelombang', {
                onSuccess: () => setWaveDialogOpen(false),
            });
        }
    };

    const statusCards = [
        { key: 'menunggu_verifikasi', label: 'Menunggu Verifikasi', count: summary.menunggu_verifikasi, tone: 'info' as const },
        { key: 'perlu_revisi', label: 'Perlu Revisi Berkas', count: summary.perlu_revisi, tone: 'warning' as const },
        { key: 'diterima', label: 'Diterima (Siap Konversi)', count: summary.diterima, tone: 'success' as const },
        { key: 'dikonversi_wb', label: 'Masuk Buku Induk WB', count: summary.dikonversi_wb, tone: 'primary' as const },
        { key: 'ditolak', label: 'Ditolak', count: summary.ditolak, tone: 'danger' as const },
    ];

    return (
        <AdminLayout>
            <SeoHead title="Manajemen Pendaftaran PPDB" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Pendaftaran Peserta Didik Baru (PPDB)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Verifikasi berkas pendaftar online maupun offline, penempatan fase &amp; rombel, serta konversi ke Buku Induk WB.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canManageWaves && (
                            <Button type="button" variant="outline" size="sm" onClick={openCreateWave}>
                                <CalendarRange className="h-4 w-4" aria-hidden="true" />
                                Tambah Gelombang
                            </Button>
                        )}
                        {canCreateOffline && (
                            <Button asChild variant="primary" size="sm">
                                <Link href="/admin/ppdb/tambah">
                                    <UserPlus className="h-4 w-4" aria-hidden="true" />
                                    Input Pendaftar Offline
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {/* Status Summary Bar */}
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {statusCards.map((card) => (
                        <button
                            key={card.key}
                            type="button"
                            onClick={() => {
                                setActiveTab('pendaftar');
                                setStatus(card.key);
                                router.get(
                                    '/admin/ppdb',
                                    { status: card.key },
                                    { preserveState: true, replace: true },
                                );
                            }}
                            className="rounded-xl border border-slate-200 bg-white p-4 text-left transition-colors hover:border-[#14533D]"
                        >
                            <Badge tone={card.tone}>{card.label}</Badge>
                            <p className="mt-2 font-mono text-2xl font-bold text-slate-900 tabular-nums">{card.count}</p>
                        </button>
                    ))}
                </div>

                {/* Tab Switcher */}
                <div className="flex gap-2 border-b border-slate-200">
                    <button
                        type="button"
                        onClick={() => setActiveTab('pendaftar')}
                        className={`px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors ${
                            activeTab === 'pendaftar'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-900'
                        }`}
                    >
                        <ClipboardCheck className="mr-1.5 inline h-4 w-4" aria-hidden="true" />
                        Daftar Pendaftar ({applications.total})
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('gelombang')}
                        className={`px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors ${
                            activeTab === 'gelombang'
                                ? 'border-[#14533D] text-[#14533D]'
                                : 'border-transparent text-slate-500 hover:text-slate-900'
                        }`}
                    >
                        <CalendarRange className="mr-1.5 inline h-4 w-4" aria-hidden="true" />
                        Gelombang PPDB ({waves.length})
                    </button>
                </div>

                {activeTab === 'pendaftar' ? (
                    <Card className="p-5 space-y-5">
                        <search aria-label="Filter Pendaftar PPDB">
                            <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-12">
                                <div className="md:col-span-4">
                                    <Input
                                        value={cari}
                                        onChange={(e) => setCari(e.target.value)}
                                        placeholder="Cari No. Registrasi, nama, NIK, atau telepon..."
                                        aria-label="Kata kunci pencarian pendaftar"
                                    />
                                </div>
                                <div className="md:col-span-2">
                                    <SelectNative
                                        value={status}
                                        onChange={(e) => setStatus(e.target.value)}
                                        aria-label="Filter status verifikasi"
                                    >
                                        <option value="">Semua Status</option>
                                        <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                                        <option value="perlu_revisi">Perlu Revisi</option>
                                        <option value="diterima">Diterima</option>
                                        <option value="dikonversi_wb">Masuk Buku Induk</option>
                                        <option value="ditolak">Ditolak</option>
                                    </SelectNative>
                                </div>
                                <div className="md:col-span-2">
                                    <SelectNative
                                        value={programId}
                                        onChange={(e) => setProgramId(e.target.value)}
                                        aria-label="Filter program pendidikan"
                                    >
                                        <option value="">Semua Program</option>
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name}
                                            </option>
                                        ))}
                                    </SelectNative>
                                </div>
                                <div className="md:col-span-2">
                                    <SelectNative
                                        value={waveId}
                                        onChange={(e) => setWaveId(e.target.value)}
                                        aria-label="Filter gelombang PPDB"
                                    >
                                        <option value="">Semua Gelombang</option>
                                        {waves.map((w) => (
                                            <option key={w.id} value={w.id}>
                                                {w.name}
                                            </option>
                                        ))}
                                    </SelectNative>
                                </div>
                                <div className="flex gap-2 md:col-span-2">
                                    <Button type="submit" variant="primary" size="md" className="flex-1">
                                        <Search className="h-4 w-4" aria-hidden="true" />
                                        Filter
                                    </Button>
                                    <Button type="button" variant="outline" size="md" onClick={resetFilters}>
                                        Reset
                                    </Button>
                                </div>
                            </form>
                        </search>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th className="px-3 py-3">No. Registrasi &amp; Tanggal</th>
                                        <th className="px-3 py-3">Calon Warga Belajar</th>
                                        <th className="px-3 py-3">Program &amp; Jalur</th>
                                        <th className="px-3 py-3">Kanal / Sosial</th>
                                        <th className="px-3 py-3">Status</th>
                                        <th className="px-3 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {applications.data.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-3 py-8 text-center text-sm text-slate-500">
                                                Tidak ditemukan pendaftar PPDB yang sesuai filter.
                                            </td>
                                        </tr>
                                    ) : (
                                        applications.data.map((row) => (
                                            <tr key={row.id} className="hover:bg-slate-50/80">
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-mono text-xs font-bold text-[#14533D] tabular-nums">
                                                        {row.registration_number}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {formatTanggal(row.created_at)}
                                                    </p>
                                                    <p className="text-[11px] text-slate-400">{row.wave_name}</p>
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-semibold text-slate-900">{row.full_name}</p>
                                                    <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                        NIK: {row.nik || '-'}
                                                    </p>
                                                    <p className="text-xs text-slate-500">{row.phone}</p>
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <p className="font-medium text-slate-900">{row.program_name}</p>
                                                    <p className="text-xs text-slate-500">
                                                        {labelJalurPendaftar(row.applicant_type)}
                                                    </p>
                                                    {row.assigned_study_group_name && (
                                                        <p className="mt-0.5 text-xs font-medium text-[#14533D]">
                                                            Rombel: {row.assigned_study_group_name}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <Badge tone={row.entry_channel === 'online' ? 'primary' : 'neutral'}>
                                                        {row.entry_channel === 'online' ? 'Online Web' : 'Offline Operator'}
                                                    </Badge>
                                                    {row.economic_condition !== 'umum' && (
                                                        <p className="mt-1 text-[11px] font-medium text-[#B85D19]">
                                                            {labelKondisiEkonomi(row.economic_condition)}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <Badge tone={toneStatusPpdb(row.status)}>
                                                        {labelStatusPpdb(row.status)}
                                                    </Badge>
                                                    {row.converted_nis_local && (
                                                        <p className="mt-1 font-mono text-[11px] font-semibold text-slate-700">
                                                            NIS {row.converted_nis_local}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top text-right">
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={`/admin/ppdb/${row.id}`}>
                                                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Detail &amp; Verifikasi
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <PaginationNav data={applications} />
                    </Card>
                ) : (
                    <Card className="p-5 space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-base font-bold text-slate-900">Pengaturan Gelombang PPDB</h2>
                            {canManageWaves && (
                                <Button type="button" size="sm" onClick={openCreateWave}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    Gelombang Baru
                                </Button>
                            )}
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th className="px-3 py-3">Kode &amp; Nama Gelombang</th>
                                        <th className="px-3 py-3">Tahun Ajaran</th>
                                        <th className="px-3 py-3">Jadwal Pendaftaran</th>
                                        <th className="px-3 py-3">Kuota / Terisi</th>
                                        <th className="px-3 py-3">Biaya Daftar</th>
                                        <th className="px-3 py-3">Status</th>
                                        <th className="px-3 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {waves.map((wave) => (
                                        <tr key={wave.id}>
                                            <td className="px-3 py-3">
                                                <p className="font-mono text-xs font-bold text-[#14533D]">{wave.code}</p>
                                                <p className="font-semibold text-slate-900">{wave.name}</p>
                                            </td>
                                            <td className="px-3 py-3 text-xs text-slate-700">{wave.academic_year_name}</td>
                                            <td className="px-3 py-3 text-xs text-slate-700">
                                                {formatTanggal(wave.registration_start)} – {formatTanggal(wave.registration_end)}
                                            </td>
                                            <td className="px-3 py-3 font-mono text-xs font-semibold tabular-nums">
                                                {wave.applications_count} / {wave.quota}
                                            </td>
                                            <td className="px-3 py-3 font-mono text-xs tabular-nums">
                                                {Number(wave.registration_fee) === 0
                                                    ? 'Gratis'
                                                    : formatRupiah(wave.registration_fee)}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge tone={wave.is_active ? 'success' : 'neutral'}>
                                                    {wave.is_active ? 'Aktif Dibuka' : 'Nonaktif'}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 text-right">
                                                {canManageWaves && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => openEditWave(wave)}
                                                    >
                                                        Ubah
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}
            </div>

            {/* Wave Form Modal */}
            <Dialog open={waveDialogOpen} onOpenChange={setWaveDialogOpen}>
                <DialogContent
                    title={editingWave ? `Ubah ${editingWave.name}` : 'Tambah Gelombang PPDB'}
                    description="Atur jadwal pendaftaran, kuota, dan status aktif gelombang PPDB PKBM."
                >
                    <form onSubmit={submitWave} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="wave-ay" required>
                                    Tahun Ajaran
                                </FieldLabel>
                                <SelectNative
                                    id="wave-ay"
                                    value={waveForm.data.academic_year_id}
                                    onChange={(e) => waveForm.setData('academic_year_id', e.target.value)}
                                    required
                                >
                                    {academicYears.map((ay) => (
                                        <option key={ay.id} value={ay.id}>
                                            {ay.name}
                                        </option>
                                    ))}
                                </SelectNative>
                                <FieldError message={waveForm.errors.academic_year_id} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="wave-code" required>
                                    Kode Gelombang
                                </FieldLabel>
                                <Input
                                    id="wave-code"
                                    value={waveForm.data.code}
                                    onChange={(e) => waveForm.setData('code', e.target.value.toUpperCase())}
                                    placeholder="PPDB-2026-G3"
                                    required
                                />
                                <FieldError message={waveForm.errors.code} />
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="wave-name" required>
                                Nama Gelombang
                            </FieldLabel>
                            <Input
                                id="wave-name"
                                value={waveForm.data.name}
                                onChange={(e) => waveForm.setData('name', e.target.value)}
                                placeholder="Gelombang 3 — Jalur Susulan"
                                required
                            />
                            <FieldError message={waveForm.errors.name} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="wave-start" required>
                                    Tanggal Mulai
                                </FieldLabel>
                                <Input
                                    id="wave-start"
                                    type="date"
                                    value={waveForm.data.registration_start}
                                    onChange={(e) => waveForm.setData('registration_start', e.target.value)}
                                    required
                                />
                                <FieldError message={waveForm.errors.registration_start} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="wave-end" required>
                                    Tanggal Selesai
                                </FieldLabel>
                                <Input
                                    id="wave-end"
                                    type="date"
                                    value={waveForm.data.registration_end}
                                    onChange={(e) => waveForm.setData('registration_end', e.target.value)}
                                    required
                                />
                                <FieldError message={waveForm.errors.registration_end} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="wave-quota" required>
                                    Kuota Pendaftar
                                </FieldLabel>
                                <Input
                                    id="wave-quota"
                                    type="text"
                                    inputMode="numeric"
                                    value={waveForm.data.quota}
                                    onChange={(e) => waveForm.setData('quota', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                                <FieldError message={waveForm.errors.quota} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="wave-fee" required>
                                    Biaya Pendaftaran (Rp, 0 jika gratis)
                                </FieldLabel>
                                <Input
                                    id="wave-fee"
                                    type="text"
                                    inputMode="numeric"
                                    value={waveForm.data.registration_fee}
                                    onChange={(e) => waveForm.setData('registration_fee', e.target.value.replace(/\D/g, ''))}
                                    required
                                />
                                <FieldError message={waveForm.errors.registration_fee} />
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="wave-desc">Keterangan</FieldLabel>
                            <Textarea
                                id="wave-desc"
                                value={waveForm.data.description}
                                onChange={(e) => waveForm.setData('description', e.target.value)}
                            />
                        </div>

                        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input
                                type="checkbox"
                                checked={waveForm.data.is_active}
                                onChange={(e) => waveForm.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 text-[#14533D]"
                            />
                            Buka gelombang ini di formulir PPDB publik
                        </label>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setWaveDialogOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={waveForm.processing}>
                                {waveForm.processing ? 'Menyimpan...' : 'Simpan Gelombang'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
