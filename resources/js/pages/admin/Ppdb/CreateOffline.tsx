import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';

interface CreateOfflineProps {
    waves: Array<{ id: number; name: string; is_active: boolean }>;
    programs: Array<{
        id: number;
        name: string;
        equivalency_label: string;
        levels: Array<{ id: number; name: string }>;
    }>;
}

const OPTIONAL_DOC_FIELDS = [
    ['doc_kk', 'Kartu Keluarga (KK)', '.pdf,.jpg,.jpeg,.png'],
    ['doc_akta_lahir', 'Akta Kelahiran', '.pdf,.jpg,.jpeg,.png'],
    ['doc_ktp_kia', 'KTP / KIA', '.pdf,.jpg,.jpeg,.png'],
    ['doc_pas_foto', 'Pas Foto 3x4', '.jpg,.jpeg,.png'],
    ['doc_ijazah_rapor', 'Ijazah / Rapor Terakhir', '.pdf,.jpg,.jpeg,.png'],
    ['doc_surat_pindah', 'Surat Pindah / Mutasi', '.pdf,.jpg,.jpeg,.png'],
] as const;

export default function AdminPpdbCreateOffline({ waves, programs }: CreateOfflineProps) {
    const defaultWave = waves.find((w) => w.is_active) ?? waves[0];
    const defaultProgram = programs[0];

    const form = useForm<{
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
    }>({
        ppdb_wave_id: String(defaultWave?.id ?? ''),
        education_program_id: String(defaultProgram?.id ?? ''),
        target_program_level_id: String(defaultProgram?.levels[0]?.id ?? ''),
        applicant_type: 'reguler',
        preferred_learning_mode: 'tutorial',
        full_name: '',
        nik: '',
        kk_number: '',
        nisn: '',
        gender: 'L',
        birth_place: 'Bandung',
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
    });

    const selectedProgram = programs.find((p) => String(p.id) === form.data.education_program_id);

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        form.post('/admin/ppdb/tambah', { forceFormData: true });
    };

    return (
        <AdminLayout>
            <SeoHead title="Input Pendaftar PPDB Offline" />

            <div className="mx-auto max-w-4xl space-y-6">
                <div>
                    <Link
                        href="/admin/ppdb"
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-[#14533D] hover:underline"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        Kembali ke Daftar PPDB
                    </Link>
                    <h1 className="mt-2 text-2xl font-bold text-slate-900">Input Pendaftar PPDB Offline (Sekretariat)</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Untuk calon Warga Belajar yang mendaftar langsung di sekretariat PKBM. Berkas pindaian bersifat opsional saat pencatatan awal dan dapat disusulkan kemudian.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    <Card className="p-6">
                        <fieldset className="space-y-4">
                            <legend className="text-base font-bold text-slate-900">1. Gelombang &amp; Program Pilihan</legend>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="off-wave" required>Gelombang PPDB</FieldLabel>
                                    <SelectNative
                                        id="off-wave"
                                        value={form.data.ppdb_wave_id}
                                        onChange={(e) => form.setData('ppdb_wave_id', e.target.value)}
                                        required
                                    >
                                        {waves.map((w) => (
                                            <option key={w.id} value={w.id}>
                                                {w.name} {w.is_active ? '(Aktif)' : ''}
                                            </option>
                                        ))}
                                    </SelectNative>
                                    <FieldError message={form.errors.ppdb_wave_id} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-prog" required>Program Pendidikan</FieldLabel>
                                    <SelectNative
                                        id="off-prog"
                                        value={form.data.education_program_id}
                                        onChange={(e) => {
                                            const nextProg = programs.find((p) => String(p.id) === e.target.value);
                                            form.setData((prev) => ({
                                                ...prev,
                                                education_program_id: e.target.value,
                                                target_program_level_id: String(nextProg?.levels[0]?.id ?? ''),
                                            }));
                                        }}
                                        required
                                    >
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name} ({p.equivalency_label})
                                            </option>
                                        ))}
                                    </SelectNative>
                                    <FieldError message={form.errors.education_program_id} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-level">Target Tingkatan / Fase</FieldLabel>
                                    <SelectNative
                                        id="off-level"
                                        value={form.data.target_program_level_id}
                                        onChange={(e) => form.setData('target_program_level_id', e.target.value)}
                                    >
                                        <option value="">Tentukan saat verifikasi</option>
                                        {(selectedProgram?.levels ?? []).map((lvl) => (
                                            <option key={lvl.id} value={lvl.id}>
                                                {lvl.name}
                                            </option>
                                        ))}
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-type" required>Jalur Pendaftar</FieldLabel>
                                    <SelectNative
                                        id="off-type"
                                        value={form.data.applicant_type}
                                        onChange={(e) => form.setData('applicant_type', e.target.value)}
                                    >
                                        <option value="reguler">Reguler / Baru</option>
                                        <option value="pindahan">Pindahan Sekolah / PKBM</option>
                                        <option value="putus_sekolah">Kembali Belajar / Putus Sekolah</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-mode" required>Modus Belajar Pilihan</FieldLabel>
                                    <SelectNative
                                        id="off-mode"
                                        value={form.data.preferred_learning_mode}
                                        onChange={(e) => form.setData('preferred_learning_mode', e.target.value)}
                                    >
                                        <option value="tatap_muka">Tatap Muka</option>
                                        <option value="tutorial">Tutorial</option>
                                        <option value="mandiri">Mandiri / Daring</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-econ" required>Kondisi Sosial / Prioritas Beasiswa</FieldLabel>
                                    <SelectNative
                                        id="off-econ"
                                        value={form.data.economic_condition}
                                        onChange={(e) => form.setData('economic_condition', e.target.value)}
                                    >
                                        <option value="umum">Reguler / Umum</option>
                                        <option value="yatim_piatu">Yatim / Piatu</option>
                                        <option value="dhuafa">Keluarga Dhuafa</option>
                                        <option value="penerima_bansos">Penerima Bansos / KIP / PKH</option>
                                    </SelectNative>
                                </div>
                            </div>
                        </fieldset>
                    </Card>

                    <Card className="p-6">
                        <fieldset className="space-y-4">
                            <legend className="text-base font-bold text-slate-900">2. Biodata Calon Warga Belajar</legend>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <FieldLabel htmlFor="off-name" required>Nama Lengkap (Sesuai KK/Akta)</FieldLabel>
                                    <Input
                                        id="off-name"
                                        autoComplete="name"
                                        value={form.data.full_name}
                                        onChange={(e) => form.setData('full_name', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.full_name} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-nik" required>NIK (16 Digit)</FieldLabel>
                                    <Input
                                        id="off-nik"
                                        type="text"
                                        inputMode="numeric"
                                        maxLength={16}
                                        value={form.data.nik}
                                        onChange={(e) => form.setData('nik', e.target.value.replace(/\D/g, ''))}
                                        required
                                    />
                                    <FieldError message={form.errors.nik} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-kk">Nomor KK (16 Digit)</FieldLabel>
                                    <Input
                                        id="off-kk"
                                        type="text"
                                        inputMode="numeric"
                                        maxLength={16}
                                        value={form.data.kk_number}
                                        onChange={(e) => form.setData('kk_number', e.target.value.replace(/\D/g, ''))}
                                    />
                                    <FieldError message={form.errors.kk_number} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-nisn">NISN (10 Digit, opsional)</FieldLabel>
                                    <Input
                                        id="off-nisn"
                                        type="text"
                                        inputMode="numeric"
                                        maxLength={10}
                                        value={form.data.nisn}
                                        onChange={(e) => form.setData('nisn', e.target.value.replace(/\D/g, ''))}
                                    />
                                    <FieldError message={form.errors.nisn} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-gender" required>Jenis Kelamin</FieldLabel>
                                    <SelectNative
                                        id="off-gender"
                                        value={form.data.gender}
                                        onChange={(e) => form.setData('gender', e.target.value)}
                                    >
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-bplace" required>Tempat Lahir</FieldLabel>
                                    <Input
                                        id="off-bplace"
                                        value={form.data.birth_place}
                                        onChange={(e) => form.setData('birth_place', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.birth_place} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-bdate" required>Tanggal Lahir</FieldLabel>
                                    <Input
                                        id="off-bdate"
                                        type="date"
                                        value={form.data.birth_date}
                                        onChange={(e) => form.setData('birth_date', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.birth_date} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-phone" required>Nomor HP / WhatsApp</FieldLabel>
                                    <Input
                                        id="off-phone"
                                        type="tel"
                                        inputMode="tel"
                                        value={form.data.phone}
                                        onChange={(e) => form.setData('phone', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.phone} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-occ">Pekerjaan Saat Ini (jika ada)</FieldLabel>
                                    <Input
                                        id="off-occ"
                                        value={form.data.occupation}
                                        onChange={(e) => form.setData('occupation', e.target.value)}
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <FieldLabel htmlFor="off-addr" required>Alamat Domisili</FieldLabel>
                                    <Textarea
                                        id="off-addr"
                                        autoComplete="street-address"
                                        value={form.data.address}
                                        onChange={(e) => form.setData('address', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.address} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-city" required>Kota / Kabupaten</FieldLabel>
                                    <Input
                                        id="off-city"
                                        value={form.data.city}
                                        onChange={(e) => form.setData('city', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-prov" required>Provinsi</FieldLabel>
                                    <Input
                                        id="off-prov"
                                        value={form.data.province}
                                        onChange={(e) => form.setData('province', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>
                        </fieldset>
                    </Card>

                    <Card className="p-6">
                        <fieldset className="space-y-4">
                            <legend className="text-base font-bold text-slate-900">
                                3. Riwayat Pendidikan &amp; Orang Tua / Wali
                            </legend>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="off-prev-school">Asal Sekolah / PKBM Sebelumnya</FieldLabel>
                                    <Input
                                        id="off-prev-school"
                                        value={form.data.previous_school_name}
                                        onChange={(e) => form.setData('previous_school_name', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-prev-edu">Pendidikan Terakhir</FieldLabel>
                                    <Input
                                        id="off-prev-edu"
                                        value={form.data.last_education_completed}
                                        onChange={(e) => form.setData('last_education_completed', e.target.value)}
                                        placeholder="Mis. Lulus SMP / Kelas X SMA"
                                    />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-guardian-name" required>Nama Orang Tua / Wali Penanggung Jawab</FieldLabel>
                                    <Input
                                        id="off-guardian-name"
                                        value={form.data.guardian_name}
                                        onChange={(e) => form.setData('guardian_name', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.guardian_name} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-guardian-rel" required>Hubungan dengan Calon WB</FieldLabel>
                                    <SelectNative
                                        id="off-guardian-rel"
                                        value={form.data.guardian_relationship}
                                        onChange={(e) => form.setData('guardian_relationship', e.target.value)}
                                    >
                                        <option value="ayah">Ayah Kandung</option>
                                        <option value="ibu">Ibu Kandung</option>
                                        <option value="wali">Wali</option>
                                        <option value="pasangan">Suami / Istri</option>
                                    </SelectNative>
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-guardian-phone" required>Nomor HP / WhatsApp Wali</FieldLabel>
                                    <Input
                                        id="off-guardian-phone"
                                        type="tel"
                                        inputMode="tel"
                                        value={form.data.guardian_phone}
                                        onChange={(e) => form.setData('guardian_phone', e.target.value)}
                                        required
                                    />
                                    <FieldError message={form.errors.guardian_phone} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="off-guardian-occ">Pekerjaan Orang Tua / Wali</FieldLabel>
                                    <Input
                                        id="off-guardian-occ"
                                        value={form.data.guardian_occupation}
                                        onChange={(e) => form.setData('guardian_occupation', e.target.value)}
                                    />
                                </div>
                            </div>
                        </fieldset>
                    </Card>

                    <Card className="p-6">
                        <fieldset className="space-y-4">
                            <legend className="text-base font-bold text-slate-900">
                                4. Pindaian Berkas Persyaratan (Opsional untuk Input Offline)
                            </legend>
                            <div className="grid gap-4 sm:grid-cols-2">
                                {OPTIONAL_DOC_FIELDS.map(([field, label, accept]) => (
                                    <div key={field}>
                                        <FieldLabel htmlFor={`off-${field}`}>{label}</FieldLabel>
                                        <Input
                                            id={`off-${field}`}
                                            type="file"
                                            accept={accept}
                                            onChange={(e) => form.setData(field, e.target.files?.[0] ?? null)}
                                            className="file:mr-3 file:rounded file:border-0 file:bg-[#E9F3EE] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#14533D]"
                                        />
                                        <FieldError message={form.errors[field]} />
                                    </div>
                                ))}
                            </div>
                        </fieldset>
                    </Card>

                    <div className="flex items-center justify-end gap-3">
                        <Button asChild variant="outline">
                            <Link href="/admin/ppdb">Batal</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            <Save className="h-4 w-4" aria-hidden="true" />
                            {form.processing ? 'Menyimpan Pendaftar...' : 'Simpan Pendaftar Offline'}
                        </Button>
                    </div>
                </form>
            </div>
        </AdminLayout>
    );
}
