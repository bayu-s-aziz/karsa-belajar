import { useForm, usePage } from '@inertiajs/react';
import { KeyRound, Save, UserCheck } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input } from '@/components/ui/form-controls';
import { Card } from '@/components/ui/primitives';
import { AdminLayout, BelajarLayout, TutorLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface ProfileProps {
    profile: {
        name: string;
        username: string;
        email: string | null;
        phone: string | null;
        last_login_at: string | null;
    };
}

export default function Profile({ profile }: ProfileProps) {
    const { auth } = usePage<SharedProps>().props;
    const portalHome = auth.user?.portal_home ?? '/belajar';

    const profileForm = useForm({
        name: profile.name,
        email: profile.email ?? '',
        phone: profile.phone ?? '',
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const content = (
        <div className="mx-auto max-w-3xl space-y-6">
            <SeoHead title="Pengaturan Akun" />

            <div>
                <h1 className="text-2xl font-bold text-slate-900">Pengaturan Akun</h1>
                <p className="mt-1 text-sm text-slate-600">
                    Kelola informasi profil dan keamanan kata sandi akun Anda.
                </p>
            </div>

            <Card className="p-6">
                <div className="flex items-center gap-2 border-b border-slate-200 pb-4">
                    <UserCheck className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                    <div>
                        <h2 className="text-base font-bold text-slate-900">Informasi Akun</h2>
                        <p className="text-xs text-slate-500">
                            Nama pengguna: <span className="font-mono font-semibold text-slate-700">{profile.username}</span>
                            {profile.last_login_at && ` • Masuk terakhir ${formatTanggal(profile.last_login_at, true)}`}
                        </p>
                    </div>
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        profileForm.put('/akun/profil');
                    }}
                    className="mt-5 grid gap-4 sm:grid-cols-2"
                >
                    <div className="sm:col-span-2">
                        <FieldLabel htmlFor="acc_name" required>
                            Nama Lengkap
                        </FieldLabel>
                        <Input
                            id="acc_name"
                            value={profileForm.data.name}
                            onChange={(e) => profileForm.setData('name', e.target.value)}
                            autoComplete="name"
                            required
                        />
                        <FieldError message={profileForm.errors.name} />
                    </div>
                    <div>
                        <FieldLabel htmlFor="acc_email">Alamat Surel</FieldLabel>
                        <Input
                            id="acc_email"
                            type="email"
                            value={profileForm.data.email}
                            onChange={(e) => profileForm.setData('email', e.target.value)}
                            autoComplete="email"
                        />
                        <FieldError message={profileForm.errors.email} />
                    </div>
                    <div>
                        <FieldLabel htmlFor="acc_phone">Nomor Telepon / WhatsApp</FieldLabel>
                        <Input
                            id="acc_phone"
                            type="tel"
                            value={profileForm.data.phone}
                            onChange={(e) => profileForm.setData('phone', e.target.value)}
                            autoComplete="tel"
                        />
                        <FieldError message={profileForm.errors.phone} />
                    </div>
                    <div className="sm:col-span-2 flex justify-end pt-2">
                        <Button type="submit" disabled={profileForm.processing}>
                            <Save className="h-4 w-4" aria-hidden="true" />
                            Simpan Perubahan Profil
                        </Button>
                    </div>
                </form>
            </Card>

            <Card className="p-6">
                <div className="flex items-center gap-2 border-b border-slate-200 pb-4">
                    <KeyRound className="h-5 w-5 text-[#B85D19]" aria-hidden="true" />
                    <div>
                        <h2 className="text-base font-bold text-slate-900">Ubah Kata Sandi</h2>
                        <p className="text-xs text-slate-500">
                            Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
                        </p>
                    </div>
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        passwordForm.put('/akun/kata-sandi', {
                            onSuccess: () => passwordForm.reset(),
                        });
                    }}
                    className="mt-5 space-y-4"
                >
                    <div>
                        <FieldLabel htmlFor="current_password" required>
                            Kata Sandi Saat Ini
                        </FieldLabel>
                        <Input
                            id="current_password"
                            type="password"
                            value={passwordForm.data.current_password}
                            onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                            autoComplete="current-password"
                            required
                        />
                        <FieldError message={passwordForm.errors.current_password} />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <FieldLabel htmlFor="new_password" required>
                                Kata Sandi Baru
                            </FieldLabel>
                            <Input
                                id="new_password"
                                type="password"
                                value={passwordForm.data.password}
                                onChange={(e) => passwordForm.setData('password', e.target.value)}
                                autoComplete="new-password"
                                required
                            />
                            <FieldError message={passwordForm.errors.password} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="password_confirmation" required>
                                Konfirmasi Kata Sandi Baru
                            </FieldLabel>
                            <Input
                                id="password_confirmation"
                                type="password"
                                value={passwordForm.data.password_confirmation}
                                onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                                autoComplete="new-password"
                                required
                            />
                        </div>
                    </div>
                    <div className="flex justify-end pt-2">
                        <Button type="submit" variant="accent" disabled={passwordForm.processing}>
                            Perbarui Kata Sandi
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    );

    if (portalHome === '/admin') {
        return <AdminLayout>{content}</AdminLayout>;
    }
    if (portalHome === '/tutor') {
        return <TutorLayout>{content}</TutorLayout>;
    }

    return <BelajarLayout>{content}</BelajarLayout>;
}
