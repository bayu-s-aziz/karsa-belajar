import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ClipboardCheck,
    Download,
    Lock,
    Phone,
    Search,
    Send,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatRupiah, formatTanggal, labelModusBelajar, whatsappUrl } from '@/lib/utils';

interface WaveItem {
    id: number;
    code: string;
    name: string;
    academic_year_name: string;
    registration_start: string;
    registration_end: string;
    quota: number;
    registration_fee: string;
    description: string | null;
}

interface ProgramItem {
    id: number;
    code: string;
    slug: string;
    name: string;
    equivalency_label: string;
    target_age_description: string;
    learning_modes: string[];
    duration_description: string;
    total_skk_target: number;
    requirements: string[];
    is_accepting_ppdb: boolean;
    levels: Array<{ id: number; code: string; name: string; phase_code: string }>;
}

interface PpdbRegisterProps {
    ppdb: {
        is_open: boolean;
        active_wave_label: string;
        period_label: string;
        information_html: string | null;
        whatsapp_number: string;
        phone: string;
        service_hours: string;
        address: string;
        city: string;
    } | null;
    activeWaves: WaveItem[];
    programs: ProgramItem[];
    selectedProgramSlug: string;
    brochureUrl: string | null;
    honeypot: {
        enabled: boolean;
        nameFieldName: string;
        validFromFieldName: string;
        encryptedValidFrom: string;
    };
}

const WIZARD_STEPS = [
    { id: 1, title: 'Program & Gelombang', desc: 'Pilih program kesetaraan & jalur' },
    { id: 2, title: 'Biodata & Domisili', desc: 'Identitas kependudukan calon WB' },
    { id: 3, title: 'Pendidikan & Wali', desc: 'Riwayat belajar & penanggung jawab' },
    { id: 4, title: 'Berkas Persyaratan', desc: 'Unggah ke penyimpanan privat' },
] as const;

const PUBLIC_UPLOAD_FIELDS = [
    ['doc_kk', 'Kartu Keluarga (KK)', true, '.pdf,.jpg,.jpeg,.png', 'PDF/JPG/PNG maks. 4 MB'],
    ['doc_akta_lahir', 'Akta Kelahiran / Surat Lahir', true, '.pdf,.jpg,.jpeg,.png', 'PDF/JPG/PNG maks. 4 MB'],
    ['doc_pas_foto', 'Pas Foto 3x4 Terbaru', true, '.jpg,.jpeg,.png', 'JPG/PNG maks. 2 MB'],
    ['doc_ktp_kia', 'KTP / KIA (opsional)', false, '.pdf,.jpg,.jpeg,.png', 'PDF/JPG/PNG maks. 4 MB'],
    ['doc_ijazah_rapor', 'Ijazah / Rapor Terakhir (opsional)', false, '.pdf,.jpg,.jpeg,.png', 'Wajib bagi Paket B/C & pindahan'],
    ['doc_surat_pindah', 'Surat Pindah / Mutasi (opsional)', false, '.pdf,.jpg,.jpeg,.png', 'Khusus pendaftar pindahan'],
] as const;

type PpdbFormData = {
    ppdb_wave_id: string;
    education_program_id: string;
    target_program_level_id: string;
    applicant_type: string;
    preferred_learning_mode: string;
    full_name: string;
    nik: string;
    kk_number: string;
    nisn: string;
    gender: string;
    birth_place: string;
    birth_date: string;
    religion: string;
    marital_status: string;
    occupation: string;
    phone: string;
    email: string;
    address: string;
    rt_rw: string;
    village: string;
    district: string;
    city: string;
    province: string;
    postal_code: string;
    previous_school_name: string;
    previous_school_npsn: string;
    last_education_completed: string;
    leave_year: string;
    drop_out_reason: string;
    father_name: string;
    mother_name: string;
    guardian_name: string;
    guardian_relationship: string;
    guardian_nik: string;
    guardian_phone: string;
    guardian_occupation: string;
    economic_condition: string;
    doc_kk: File | null;
    doc_akta_lahir: File | null;
    doc_ktp_kia: File | null;
    doc_pas_foto: File | null;
    doc_ijazah_rapor: File | null;
    doc_surat_pindah: File | null;
    [key: string]: string | File | null;
};

export default function PpdbRegisterPage({
    ppdb,
    activeWaves,
    programs,
    selectedProgramSlug,
    brochureUrl,
    honeypot,
}: PpdbRegisterProps) {
    const acceptingPrograms = programs.filter((p) => p.is_accepting_ppdb);
    const matchedProgram =
        acceptingPrograms.find((p) => p.slug === selectedProgramSlug) ?? acceptingPrograms[0];
    const defaultWave = activeWaves[0];

    const [step, setStep] = useState<number>(1);
    const stepHeadingRef = useRef<HTMLHeadingElement | null>(null);
    const isInitialRender = useRef(true);

    const form = useForm<PpdbFormData>({
        ppdb_wave_id: String(defaultWave?.id ?? ''),
        education_program_id: String(matchedProgram?.id ?? ''),
        target_program_level_id: String(matchedProgram?.levels[0]?.id ?? ''),
        applicant_type: 'reguler',
        preferred_learning_mode: 'tutorial',
        full_name: '',
        nik: '',
        kk_number: '',
        nisn: '',
        gender: 'L',
        birth_place: '',
        birth_date: '',
        religion: 'Islam',
        marital_status: 'belum_kawin',
        occupation: '',
        phone: '',
        email: '',
        address: '',
        rt_rw: '',
        village: '',
        district: '',
        city: 'Kota Bandung',
        province: 'Jawa Barat',
        postal_code: '',
        previous_school_name: '',
        previous_school_npsn: '',
        last_education_completed: '',
        leave_year: '',
        drop_out_reason: '',
        father_name: '',
        mother_name: '',
        guardian_name: '',
        guardian_relationship: 'ayah',
        guardian_nik: '',
        guardian_phone: '',
        guardian_occupation: '',
        economic_condition: 'umum',
        doc_kk: null,
        doc_akta_lahir: null,
        doc_ktp_kia: null,
        doc_pas_foto: null,
        doc_ijazah_rapor: null,
        doc_surat_pindah: null,
        ...(honeypot.enabled
            ? {
                  [honeypot.nameFieldName]: '',
                  [honeypot.validFromFieldName]: honeypot.encryptedValidFrom,
              }
            : {}),
    });

    useEffect(() => {
        if (isInitialRender.current) {
            isInitialRender.current = false;
            return;
        }
        stepHeadingRef.current?.focus();
    }, [step]);

    const selectedProgram = acceptingPrograms.find(
        (p) => String(p.id) === form.data.education_program_id,
    );

    const canSubmitOnline = Boolean(ppdb?.is_open && activeWaves.length > 0 && acceptingPrograms.length > 0);

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post('/ppdb', {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                const keys = Object.keys(errors);
                if (keys.some((k) => ['ppdb_wave_id', 'education_program_id', 'applicant_type'].includes(k))) {
                    setStep(1);
                } else if (
                    keys.some((k) =>
                        ['full_name', 'nik', 'kk_number', 'nisn', 'birth_place', 'birth_date', 'phone', 'address', 'city', 'province'].includes(k),
                    )
                ) {
                    setStep(2);
                } else if (keys.some((k) => k.startsWith('guardian_') || k === 'economic_condition')) {
                    setStep(3);
                } else {
                    setStep(4);
                }
            },
        });
    };

    return (
        <PublicLayout>
            <SeoHead
                title="Pendaftaran PPDB Online"
                description="Formulir pendaftaran peserta didik baru (PPDB) online Program Paket A, Paket B, Paket C, Keaksaraan, dan Kursus Kecakapan Hidup PKBM."
            />

            {/* Editorial Header */}
            <section className="border-b border-[#E5E2DC] bg-[#14533D] text-white py-12">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-start justify-between gap-6">
                        <div className="max-w-3xl">
                            <div className="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-amber-200">
                                <ClipboardCheck className="h-3.5 w-3.5" aria-hidden="true" />
                                {ppdb?.is_open
                                    ? `PPDB Dibuka • ${ppdb.active_wave_label}`
                                    : 'Informasi Penerimaan Warga Belajar'}
                            </div>
                            <h1 className="mt-4 font-editorial text-3xl font-bold tracking-tight sm:text-4xl">
                                Pendaftaran Warga Belajar Baru (PPDB Online)
                            </h1>
                            <p className="mt-3 text-sm leading-relaxed text-emerald-100 sm:text-base">
                                Terbuka untuk seluruh usia pada program Kesetaraan Paket A, Paket B, Paket C,
                                Pendidikan Keaksaraan, dan Kursus Kecakapan Hidup. Seluruh dokumen persyaratan disimpan
                                secara privat dan terenkripsi akses.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2.5">
                            <Button asChild variant="accent">
                                <Link href="/ppdb/cek-status">
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                    Cek Status Pendaftaran
                                </Link>
                            </Button>
                            {brochureUrl && (
                                <Button asChild variant="outline" className="border-white/30 bg-white/10 text-white hover:bg-white/20">
                                    <a href={brochureUrl}>
                                        <Download className="h-4 w-4" aria-hidden="true" />
                                        Unduh Brosur PPDB
                                    </a>
                                </Button>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="grid gap-8 lg:grid-cols-12">
                    {/* Main Wizard Form */}
                    <div className="lg:col-span-8 space-y-6">
                        {!canSubmitOnline ? (
                            <Card className="p-8 text-center">
                                <h2 className="font-editorial text-xl font-bold text-slate-900">
                                    Pendaftaran PPDB Online Sedang Ditutup Sementara
                                </h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    Silakan hubungi sekretariat PKBM melalui WhatsApp resmi atau pantau pengumuman gelombang berikutnya.
                                </p>
                                {ppdb?.whatsapp_number && (
                                    <Button asChild variant="primary" className="mt-5">
                                        <a
                                            href={whatsappUrl(
                                                ppdb.whatsapp_number,
                                                'Halo Sekretariat, saya ingin menanyakan jadwal pembukaan gelombang PPDB berikutnya.',
                                            )}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <Phone className="h-4 w-4" aria-hidden="true" />
                                            Hubungi Sekretariat via WhatsApp
                                        </a>
                                    </Button>
                                )}
                            </Card>
                        ) : (
                            <Card className="p-6 sm:p-8">
                                {/* Accessible Multi-step Progress Nav */}
                                <nav aria-label="Tahapan Pendaftaran PPDB" className="mb-8">
                                    <ol className="grid gap-2 sm:grid-cols-4">
                                        {WIZARD_STEPS.map((item) => {
                                            const active = step === item.id;
                                            const completed = step > item.id;

                                            return (
                                                <li key={item.id}>
                                                    <button
                                                        type="button"
                                                        onClick={() => setStep(item.id)}
                                                        aria-current={active ? 'step' : undefined}
                                                        className={`w-full rounded-lg border p-3 text-left transition-colors ${
                                                            active
                                                                ? 'border-[#14533D] bg-[#E9F3EE]'
                                                                : completed
                                                                  ? 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50'
                                                                  : 'border-slate-200 bg-white hover:bg-slate-50'
                                                        }`}
                                                    >
                                                        <div className="flex items-center gap-1.5 text-xs font-bold">
                                                            {completed ? (
                                                                <CheckCircle2 className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                                            ) : (
                                                                <span
                                                                    className={`inline-flex h-4 w-4 items-center justify-center rounded-full text-[10px] ${
                                                                        active
                                                                            ? 'bg-[#14533D] text-white'
                                                                            : 'bg-slate-200 text-slate-600'
                                                                    }`}
                                                                >
                                                                    {item.id}
                                                                </span>
                                                            )}
                                                            <span className={active ? 'text-[#14533D]' : 'text-slate-700'}>
                                                                {item.title}
                                                            </span>
                                                        </div>
                                                        <p className="mt-1 text-[11px] text-slate-500">{item.desc}</p>
                                                    </button>
                                                </li>
                                            );
                                        })}
                                    </ol>
                                </nav>

                                <form onSubmit={handleSubmit} className="space-y-6" noValidate>
                                    {honeypot.enabled && (
                                        <div className="hidden" aria-hidden="true">
                                            <input
                                                type="text"
                                                name={honeypot.nameFieldName}
                                                value={String(form.data[honeypot.nameFieldName] ?? '')}
                                                onChange={(e) => form.setData(honeypot.nameFieldName, e.target.value)}
                                                tabIndex={-1}
                                                autoComplete="off"
                                            />
                                            <input
                                                type="text"
                                                name={honeypot.validFromFieldName}
                                                value={String(form.data[honeypot.validFromFieldName] ?? '')}
                                                readOnly
                                                tabIndex={-1}
                                            />
                                        </div>
                                    )}

                                    {/* STEP 1 */}
                                    {step === 1 && (
                                        <fieldset className="space-y-5">
                                            <legend className="sr-only">Langkah 1: Pilih Gelombang dan Program Pendidikan</legend>
                                            <h2
                                                ref={stepHeadingRef}
                                                tabIndex={-1}
                                                className="font-editorial text-xl font-bold text-slate-900 focus:outline-none"
                                            >
                                                1. Pilihan Gelombang, Program &amp; Jalur Pendaftaran
                                            </h2>

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-wave" required>Gelombang Pendaftaran</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-wave"
                                                        value={form.data.ppdb_wave_id}
                                                        onChange={(e) => form.setData('ppdb_wave_id', e.target.value)}
                                                        required
                                                    >
                                                        {activeWaves.map((w) => (
                                                            <option key={w.id} value={w.id}>
                                                                {w.name} ({formatTanggal(w.registration_start)} –{' '}
                                                                {formatTanggal(w.registration_end)})
                                                            </option>
                                                        ))}
                                                    </SelectNative>
                                                    <FieldError message={form.errors.ppdb_wave_id} />
                                                </div>

                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-program" required>Program Pendidikan Tujuan</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-program"
                                                        value={form.data.education_program_id}
                                                        onChange={(e) => {
                                                            const next = acceptingPrograms.find(
                                                                (p) => String(p.id) === e.target.value,
                                                            );
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                education_program_id: e.target.value,
                                                                target_program_level_id: String(next?.levels[0]?.id ?? ''),
                                                            }));
                                                        }}
                                                        required
                                                    >
                                                        {acceptingPrograms.map((p) => (
                                                            <option key={p.id} value={p.id}>
                                                                {p.name} — {p.equivalency_label}
                                                            </option>
                                                        ))}
                                                    </SelectNative>
                                                    <FieldError message={form.errors.education_program_id} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-level">Perkiraan Tingkatan / Fase</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-level"
                                                        value={form.data.target_program_level_id}
                                                        onChange={(e) => form.setData('target_program_level_id', e.target.value)}
                                                    >
                                                        <option value="">Biarkan panitia menentukan saat verifikasi</option>
                                                        {(selectedProgram?.levels ?? []).map((lvl) => (
                                                            <option key={lvl.id} value={lvl.id}>
                                                                {lvl.name}
                                                            </option>
                                                        ))}
                                                    </SelectNative>
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-type" required>Jalur Pendaftaran</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-type"
                                                        value={form.data.applicant_type}
                                                        onChange={(e) => form.setData('applicant_type', e.target.value)}
                                                    >
                                                        <option value="reguler">Reguler / Lulusan Jenjang Sebelumnya</option>
                                                        <option value="pindahan">Pindahan Sekolah Formal / PKBM Lain</option>
                                                        <option value="putus_sekolah">Kembali Belajar / Putus Sekolah</option>
                                                    </SelectNative>
                                                </div>

                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-mode" required>
                                                        Modus Belajar yang Diharapkan
                                                    </FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-mode"
                                                        value={form.data.preferred_learning_mode}
                                                        onChange={(e) => form.setData('preferred_learning_mode', e.target.value)}
                                                    >
                                                        <option value="tatap_muka">Tatap Muka di Ruang Belajar PKBM</option>
                                                        <option value="tutorial">Tutorial Terjadwal (Cocok untuk Pekerja / Akhir Pekan)</option>
                                                        <option value="mandiri">Mandiri / Daring dengan Modul &amp; Pendampingan</option>
                                                    </SelectNative>
                                                </div>
                                            </div>

                                            {selectedProgram && (
                                                <div className="rounded-lg border border-slate-200 bg-[#FAF8F5] p-4 text-xs text-slate-700 space-y-1.5">
                                                    <p className="font-bold text-[#14533D]">
                                                        Ringkasan Program: {selectedProgram.name} ({selectedProgram.equivalency_label})
                                                    </p>
                                                    <p>Sasaran: {selectedProgram.target_age_description}</p>
                                                    <p>
                                                        Modus tersedia:{' '}
                                                        {selectedProgram.learning_modes.map(labelModusBelajar).join(', ')} &bull; Target:{' '}
                                                        {selectedProgram.total_skk_target} SKK
                                                    </p>
                                                </div>
                                            )}
                                        </fieldset>
                                    )}

                                    {/* STEP 2 */}
                                    {step === 2 && (
                                        <fieldset className="space-y-5">
                                            <legend className="sr-only">Langkah 2: Biodata dan Domisili Calon Warga Belajar</legend>
                                            <h2
                                                ref={stepHeadingRef}
                                                tabIndex={-1}
                                                className="font-editorial text-xl font-bold text-slate-900 focus:outline-none"
                                            >
                                                2. Biodata &amp; Alamat Domisili Calon Warga Belajar
                                            </h2>

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-name" required>
                                                        Nama Lengkap (Sesuai KK / Akta Kelahiran)
                                                    </FieldLabel>
                                                    <Input
                                                        id="ppdb-name"
                                                        autoComplete="name"
                                                        value={form.data.full_name}
                                                        onChange={(e) => form.setData('full_name', e.target.value)}
                                                        required
                                                        aria-invalid={Boolean(form.errors.full_name)}
                                                    />
                                                    <FieldError message={form.errors.full_name} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-nik" required>NIK (16 Digit)</FieldLabel>
                                                    <Input
                                                        id="ppdb-nik"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={16}
                                                        value={form.data.nik}
                                                        onChange={(e) => form.setData('nik', e.target.value.replace(/\D/g, ''))}
                                                        placeholder="3273xxxxxxxxxxxx"
                                                        required
                                                        aria-invalid={Boolean(form.errors.nik)}
                                                    />
                                                    <FieldError message={form.errors.nik} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-kk">Nomor Kartu Keluarga / KK (16 Digit)</FieldLabel>
                                                    <Input
                                                        id="ppdb-kk"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={16}
                                                        value={form.data.kk_number}
                                                        onChange={(e) => form.setData('kk_number', e.target.value.replace(/\D/g, ''))}
                                                    />
                                                    <FieldError message={form.errors.kk_number} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-nisn">NISN (10 Digit, jika pernah memiliki)</FieldLabel>
                                                    <Input
                                                        id="ppdb-nisn"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={10}
                                                        value={form.data.nisn}
                                                        onChange={(e) => form.setData('nisn', e.target.value.replace(/\D/g, ''))}
                                                    />
                                                    <FieldError message={form.errors.nisn} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-gender" required>Jenis Kelamin</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-gender"
                                                        value={form.data.gender}
                                                        onChange={(e) => form.setData('gender', e.target.value)}
                                                    >
                                                        <option value="L">Laki-laki</option>
                                                        <option value="P">Perempuan</option>
                                                    </SelectNative>
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-bplace" required>Tempat Lahir</FieldLabel>
                                                    <Input
                                                        id="ppdb-bplace"
                                                        value={form.data.birth_place}
                                                        onChange={(e) => form.setData('birth_place', e.target.value)}
                                                        required
                                                        aria-invalid={Boolean(form.errors.birth_place)}
                                                    />
                                                    <FieldError message={form.errors.birth_place} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-bdate" required>Tanggal Lahir</FieldLabel>
                                                    <Input
                                                        id="ppdb-bdate"
                                                        type="date"
                                                        autoComplete="bday"
                                                        value={form.data.birth_date}
                                                        onChange={(e) => form.setData('birth_date', e.target.value)}
                                                        required
                                                        aria-invalid={Boolean(form.errors.birth_date)}
                                                    />
                                                    <FieldError message={form.errors.birth_date} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-religion" required>Agama</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-religion"
                                                        value={form.data.religion}
                                                        onChange={(e) => form.setData('religion', e.target.value)}
                                                    >
                                                        <option value="Islam">Islam</option>
                                                        <option value="Kristen Protestan">Kristen Protestan</option>
                                                        <option value="Katolik">Katolik</option>
                                                        <option value="Hindu">Hindu</option>
                                                        <option value="Buddha">Buddha</option>
                                                        <option value="Khonghucu">Khonghucu</option>
                                                        <option value="Kepercayaan">Kepercayaan terhadap Tuhan YME</option>
                                                    </SelectNative>
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-marital" required>Status Perkawinan</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-marital"
                                                        value={form.data.marital_status}
                                                        onChange={(e) => form.setData('marital_status', e.target.value)}
                                                    >
                                                        <option value="belum_kawin">Belum Kawin</option>
                                                        <option value="kawin">Kawin</option>
                                                        <option value="cerai_hidup">Cerai Hidup</option>
                                                        <option value="cerai_mati">Cerai Mati</option>
                                                    </SelectNative>
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-phone" required>Nomor HP / WhatsApp Aktif</FieldLabel>
                                                    <Input
                                                        id="ppdb-phone"
                                                        type="tel"
                                                        inputMode="tel"
                                                        autoComplete="tel"
                                                        value={form.data.phone}
                                                        onChange={(e) => form.setData('phone', e.target.value)}
                                                        placeholder="08xxxxxxxxxx"
                                                        required
                                                        aria-invalid={Boolean(form.errors.phone)}
                                                    />
                                                    <FieldError message={form.errors.phone} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-email">Email (opsional)</FieldLabel>
                                                    <Input
                                                        id="ppdb-email"
                                                        type="email"
                                                        autoComplete="email"
                                                        value={form.data.email}
                                                        onChange={(e) => form.setData('email', e.target.value)}
                                                    />
                                                    <FieldError message={form.errors.email} />
                                                </div>

                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-occ">Pekerjaan / Aktivitas Saat Ini (opsional)</FieldLabel>
                                                    <Input
                                                        id="ppdb-occ"
                                                        value={form.data.occupation}
                                                        onChange={(e) => form.setData('occupation', e.target.value)}
                                                        placeholder="Mis. Karyawan toko, pelaku UMKM, ibu rumah tangga, belum bekerja"
                                                    />
                                                </div>

                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-addr" required>Alamat Domisili Lengkap</FieldLabel>
                                                    <Textarea
                                                        id="ppdb-addr"
                                                        autoComplete="street-address"
                                                        value={form.data.address}
                                                        onChange={(e) => form.setData('address', e.target.value)}
                                                        placeholder="Nama jalan, nomor rumah, blok/gang..."
                                                        required
                                                        aria-invalid={Boolean(form.errors.address)}
                                                    />
                                                    <FieldError message={form.errors.address} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-village">Kelurahan / Desa</FieldLabel>
                                                    <Input
                                                        id="ppdb-village"
                                                        value={form.data.village}
                                                        onChange={(e) => form.setData('village', e.target.value)}
                                                    />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-district">Kecamatan</FieldLabel>
                                                    <Input
                                                        id="ppdb-district"
                                                        value={form.data.district}
                                                        onChange={(e) => form.setData('district', e.target.value)}
                                                    />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-city" required>Kota / Kabupaten</FieldLabel>
                                                    <Input
                                                        id="ppdb-city"
                                                        autoComplete="address-level2"
                                                        value={form.data.city}
                                                        onChange={(e) => form.setData('city', e.target.value)}
                                                        required
                                                    />
                                                    <FieldError message={form.errors.city} />
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-prov" required>Provinsi</FieldLabel>
                                                    <Input
                                                        id="ppdb-prov"
                                                        autoComplete="address-level1"
                                                        value={form.data.province}
                                                        onChange={(e) => form.setData('province', e.target.value)}
                                                        required
                                                    />
                                                    <FieldError message={form.errors.province} />
                                                </div>
                                            </div>
                                        </fieldset>
                                    )}

                                    {/* STEP 3 */}
                                    {step === 3 && (
                                        <fieldset className="space-y-5">
                                            <legend className="sr-only">Langkah 3: Riwayat Pendidikan dan Orang Tua atau Wali</legend>
                                            <h2
                                                ref={stepHeadingRef}
                                                tabIndex={-1}
                                                className="font-editorial text-xl font-bold text-slate-900 focus:outline-none"
                                            >
                                                3. Riwayat Pendidikan &amp; Data Orang Tua / Wali
                                            </h2>

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-prev-school">Nama Sekolah / PKBM Asal</FieldLabel>
                                                    <Input
                                                        id="ppdb-prev-school"
                                                        value={form.data.previous_school_name}
                                                        onChange={(e) => form.setData('previous_school_name', e.target.value)}
                                                        placeholder="Mis. SMPN 14 Bandung"
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-prev-npsn">NPSN Sekolah Asal (jika diketahui)</FieldLabel>
                                                    <Input
                                                        id="ppdb-prev-npsn"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={12}
                                                        value={form.data.previous_school_npsn}
                                                        onChange={(e) =>
                                                            form.setData('previous_school_npsn', e.target.value.replace(/\D/g, ''))
                                                        }
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-last-edu">Pendidikan Terakhir / Kelas Terakhir</FieldLabel>
                                                    <Input
                                                        id="ppdb-last-edu"
                                                        value={form.data.last_education_completed}
                                                        onChange={(e) => form.setData('last_education_completed', e.target.value)}
                                                        placeholder="Mis. Lulus SMP 2024 / Putus Kelas XI"
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-leave-year">Tahun Lulus / Berhenti Sekolah</FieldLabel>
                                                    <Input
                                                        id="ppdb-leave-year"
                                                        type="text"
                                                        inputMode="numeric"
                                                        maxLength={4}
                                                        value={form.data.leave_year}
                                                        onChange={(e) =>
                                                            form.setData('leave_year', e.target.value.replace(/\D/g, ''))
                                                        }
                                                        placeholder="2024"
                                                    />
                                                </div>

                                                <div className="sm:col-span-2 border-t border-slate-200 pt-4">
                                                    <p className="text-sm font-bold text-slate-900">Data Orang Tua / Wali Penanggung Jawab</p>
                                                    <p className="text-xs text-slate-500">
                                                        Bagi calon WB dewasa/sudah menikah, dapat mencantumkan pasangan atau kerabat penanggung jawab.
                                                    </p>
                                                </div>

                                                <div>
                                                    <FieldLabel htmlFor="ppdb-father">Nama Ayah Kandung</FieldLabel>
                                                    <Input
                                                        id="ppdb-father"
                                                        value={form.data.father_name}
                                                        onChange={(e) => form.setData('father_name', e.target.value)}
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-mother">Nama Ibu Kandung</FieldLabel>
                                                    <Input
                                                        id="ppdb-mother"
                                                        value={form.data.mother_name}
                                                        onChange={(e) => form.setData('mother_name', e.target.value)}
                                                    />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-gname" required>Nama Kontak Wali / Orang Tua</FieldLabel>
                                                    <Input
                                                        id="ppdb-gname"
                                                        value={form.data.guardian_name}
                                                        onChange={(e) => form.setData('guardian_name', e.target.value)}
                                                        required
                                                        aria-invalid={Boolean(form.errors.guardian_name)}
                                                    />
                                                    <FieldError message={form.errors.guardian_name} />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-grel" required>Hubungan Wali</FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-grel"
                                                        value={form.data.guardian_relationship}
                                                        onChange={(e) => form.setData('guardian_relationship', e.target.value)}
                                                    >
                                                        <option value="ayah">Ayah</option>
                                                        <option value="ibu">Ibu</option>
                                                        <option value="wali">Wali</option>
                                                        <option value="pasangan">Suami / Istri</option>
                                                    </SelectNative>
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-gphone" required>Nomor HP / WhatsApp Wali</FieldLabel>
                                                    <Input
                                                        id="ppdb-gphone"
                                                        type="tel"
                                                        inputMode="tel"
                                                        value={form.data.guardian_phone}
                                                        onChange={(e) => form.setData('guardian_phone', e.target.value)}
                                                        required
                                                        aria-invalid={Boolean(form.errors.guardian_phone)}
                                                    />
                                                    <FieldError message={form.errors.guardian_phone} />
                                                </div>
                                                <div>
                                                    <FieldLabel htmlFor="ppdb-gocc">Pekerjaan Orang Tua / Wali</FieldLabel>
                                                    <Input
                                                        id="ppdb-gocc"
                                                        value={form.data.guardian_occupation}
                                                        onChange={(e) => form.setData('guardian_occupation', e.target.value)}
                                                    />
                                                </div>

                                                <div className="sm:col-span-2">
                                                    <FieldLabel htmlFor="ppdb-econ" required>
                                                        Informasi Sosial Ekonomi (Untuk Pemetaan Beasiswa / Keringanan Biaya)
                                                    </FieldLabel>
                                                    <SelectNative
                                                        id="ppdb-econ"
                                                        value={form.data.economic_condition}
                                                        onChange={(e) => form.setData('economic_condition', e.target.value)}
                                                    >
                                                        <option value="umum">Reguler / Umum</option>
                                                        <option value="yatim_piatu">Yatim / Piatu (Prioritas Subsidi / Beasiswa)</option>
                                                        <option value="dhuafa">Keluarga Dhuafa (Prioritas Keringanan Iuran)</option>
                                                        <option value="penerima_bansos">Penerima KIP / PKH / Bantuan Sosial</option>
                                                    </SelectNative>
                                                </div>
                                            </div>
                                        </fieldset>
                                    )}

                                    {/* STEP 4 */}
                                    {step === 4 && (
                                        <fieldset className="space-y-5">
                                            <legend className="sr-only">Langkah 4: Unggah Berkas Persyaratan Privat</legend>
                                            <h2
                                                ref={stepHeadingRef}
                                                tabIndex={-1}
                                                className="font-editorial text-xl font-bold text-slate-900 focus:outline-none"
                                            >
                                                4. Unggah Berkas Persyaratan (Penyimpanan Privat)
                                            </h2>

                                            <div className="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-emerald-950">
                                                <Lock className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                                <p>
                                                    Berkas identitas (KK, Akta, KTP, Ijazah) disimpan di direktori privat yang tidak
                                                    dapat diakses publik. Hanya verifikator PPDB resmi yang dapat memeriksa berkas Anda.
                                                </p>
                                            </div>

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                {PUBLIC_UPLOAD_FIELDS.map(([field, label, required, accept, hint]) => (
                                                    <div key={field} className="rounded-lg border border-slate-200 p-3.5">
                                                        <FieldLabel htmlFor={`up-${field}`} required={required}>
                                                            {label}
                                                        </FieldLabel>
                                                        <Input
                                                            id={`up-${field}`}
                                                            type="file"
                                                            accept={accept}
                                                            onChange={(e) => form.setData(field, e.target.files?.[0] ?? null)}
                                                            className="file:mr-2.5 file:rounded file:border-0 file:bg-[#E9F3EE] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#14533D]"
                                                            aria-invalid={Boolean(form.errors[field])}
                                                        />
                                                        <p className="mt-1 text-[11px] text-slate-500">{hint}</p>
                                                        <FieldError message={form.errors[field]} />
                                                    </div>
                                                ))}
                                            </div>
                                        </fieldset>
                                    )}

                                    {/* Step Navigation Bar */}
                                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-6">
                                        {step > 1 ? (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => setStep((s) => Math.max(1, s - 1))}
                                            >
                                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                                Langkah Sebelumnya
                                            </Button>
                                        ) : (
                                            <span className="text-xs text-slate-500">Langkah 1 dari 4</span>
                                        )}

                                        {step < 4 ? (
                                            <Button
                                                type="button"
                                                variant="primary"
                                                onClick={() => setStep((s) => Math.min(4, s + 1))}
                                            >
                                                Lanjut ke Langkah {step + 1}
                                                <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                            </Button>
                                        ) : (
                                            <Button type="submit" variant="accent" disabled={form.processing}>
                                                <Send className="h-4 w-4" aria-hidden="true" />
                                                {form.processing ? 'Mengirim Pendaftaran...' : 'Kirim Formulir PPDB'}
                                            </Button>
                                        )}
                                    </div>
                                </form>
                            </Card>
                        )}
                    </div>

                    {/* Right Sidebar: Wave Info, Requirements & Help */}
                    <aside className="lg:col-span-4 space-y-6">
                        <Card className="p-6">
                            <h2 className="font-editorial text-lg font-bold text-slate-900">Gelombang Aktif</h2>
                            <div className="mt-4 space-y-3">
                                {activeWaves.map((wave) => (
                                    <div key={wave.id} className="rounded-lg border border-slate-200 bg-[#FAF8F5] p-4 text-sm">
                                        <div className="flex items-center justify-between gap-2">
                                            <Badge tone="primary">{wave.code}</Badge>
                                            <span className="text-xs font-semibold text-[#14533D]">
                                                {Number(wave.registration_fee) === 0
                                                    ? 'Gratis Daftar'
                                                    : formatRupiah(wave.registration_fee)}
                                            </span>
                                        </div>
                                        <p className="mt-2 font-bold text-slate-900">{wave.name}</p>
                                        <p className="mt-1 text-xs text-slate-600">
                                            {formatTanggal(wave.registration_start)} – {formatTanggal(wave.registration_end)}
                                        </p>
                                        {wave.description && (
                                            <p className="mt-1.5 text-xs text-slate-600">{wave.description}</p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </Card>

                        {selectedProgram && selectedProgram.requirements.length > 0 && (
                            <Card className="p-6">
                                <h2 className="font-editorial text-lg font-bold text-slate-900">
                                    Syarat {selectedProgram.name}
                                </h2>
                                <ul className="mt-3 space-y-2 text-sm text-slate-700">
                                    {selectedProgram.requirements.map((req) => (
                                        <li key={req} className="flex items-start gap-2">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                            <span>{req}</span>
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        )}

                        {ppdb && (
                            <Card className="p-6 space-y-3">
                                <h2 className="font-editorial text-lg font-bold text-slate-900">
                                    Butuh Bantuan Pendaftaran?
                                </h2>
                                <p className="text-xs leading-relaxed text-slate-600">
                                    Warga belajar juga dapat datang langsung ke sekretariat PKBM membawa berkas fisik untuk
                                    dibantu pencatatan oleh Operator PPDB.
                                </p>
                                <p className="text-xs text-slate-700">
                                    <strong>Alamat:</strong> {ppdb.address}, {ppdb.city}
                                </p>
                                <p className="text-xs text-slate-700">
                                    <strong>Jam Layanan:</strong> {ppdb.service_hours}
                                </p>
                                {ppdb.whatsapp_number && (
                                    <Button asChild variant="outline" size="sm" className="w-full">
                                        <a
                                            href={whatsappUrl(
                                                ppdb.whatsapp_number,
                                                'Halo Panitia PPDB PKBM Karsa Belajar, saya butuh bantuan pendaftaran online.',
                                            )}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <Phone className="h-4 w-4" aria-hidden="true" />
                                            Tanya Panitia PPDB (WhatsApp)
                                        </a>
                                    </Button>
                                )}
                            </Card>
                        )}
                    </aside>
                </div>
            </section>
        </PublicLayout>
    );
}
