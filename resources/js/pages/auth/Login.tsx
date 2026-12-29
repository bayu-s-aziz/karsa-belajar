import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Eye, EyeOff, Lock, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input } from '@/components/ui/form-controls';
import type { SharedProps } from '@/types';

export default function Login() {
    const { appName, site } = usePage<SharedProps>().props;
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        identity: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        post('/login');
    };

    return (
        <div className="min-h-dvh bg-[#FAF8F5] flex flex-col justify-between">
            <SeoHead
                title="Masuk Portal"
                description="Masuk ke portal operasional Karsa Belajar untuk Pengelola PKBM, Tutor, Warga Belajar, dan Orang Tua/Wali."
            />

            <div className="mx-auto flex w-full max-w-5xl flex-1 items-center px-4 py-10 sm:px-6">
                <div className="grid w-full overflow-hidden rounded-2xl border border-[#E5E2DC] bg-white shadow-sm lg:grid-cols-12">
                    {/* Left Credential Panel */}
                    <div className="flex flex-col justify-between bg-[#14533D] p-8 text-white lg:col-span-5 lg:p-10">
                        <div>
                            <Link
                                href="/"
                                className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-200 hover:text-white"
                            >
                                <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                                Kembali ke Website Publik
                            </Link>

                            <div className="mt-8 flex items-center gap-3">
                                <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-[#B85D19] font-editorial text-xl font-bold">
                                    KB
                                </div>
                                <div>
                                    <p className="font-editorial text-xl font-bold">{appName}</p>
                                    <p className="text-xs text-emerald-200">
                                        {site.institution?.name || 'Sistem Informasi Manajemen PKBM'}
                                    </p>
                                </div>
                            </div>

                            <h1 className="mt-8 font-editorial text-2xl font-bold leading-snug">
                                Satu Portal Terpadu untuk Seluruh Ekosistem PKBM
                            </h1>
                            <p className="mt-3 text-sm leading-relaxed text-emerald-100/90">
                                Sistem secara otomatis mengarahkan Anda ke workspace yang sesuai dengan peran akun Anda:
                                Manajemen PKBM, Workspace Tutor, atau Portal Warga Belajar &amp; Wali.
                            </p>
                        </div>

                        <div className="mt-8 rounded-xl border border-white/15 bg-white/10 p-4 text-xs text-emerald-50 space-y-1.5">
                            <div className="flex items-center gap-2 font-semibold text-amber-200">
                                <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                                Keamanan Akses &amp; Audit
                            </div>
                            <p className="leading-relaxed text-emerald-100/90">
                                Login dilindungi pembatasan percobaan masuk dan pencatatan jejak audit demi menjaga kerahasiaan data Warga Belajar.
                            </p>
                        </div>
                    </div>

                    {/* Right Sign-in Form */}
                    <div className="p-8 sm:p-10 lg:col-span-7">
                        <div className="max-w-md mx-auto">
                            <p className="text-xs font-bold uppercase tracking-wider text-[#B85D19]">
                                Autentikasi Portal
                            </p>
                            <h2 className="mt-1 font-editorial text-2xl font-bold text-slate-900">
                                Masuk ke Akun Anda
                            </h2>
                            <p className="mt-2 text-sm text-slate-600">
                                Gunakan alamat surel terdaftar atau nama pengguna (NIS bagi Warga Belajar).
                            </p>

                            <form onSubmit={handleSubmit} className="mt-7 space-y-5" noValidate={false}>
                                <div>
                                    <FieldLabel htmlFor="identity" required>
                                        Surel atau Nama Pengguna / NIS
                                    </FieldLabel>
                                    <Input
                                        id="identity"
                                        name="identity"
                                        type="text"
                                        value={data.identity}
                                        onChange={(e) => setData('identity', e.target.value)}
                                        autoComplete="username"
                                        spellCheck={false}
                                        autoCapitalize="none"
                                        autoCorrect="off"
                                        enterKeyHint="next"
                                        required
                                        aria-invalid={Boolean(errors.identity)}
                                        aria-describedby={errors.identity ? 'identity-error' : undefined}
                                        placeholder="contoh: ketua@karsabelajar.id atau 202603001"
                                    />
                                    <FieldError id="identity-error" message={errors.identity} />
                                </div>

                                <div>
                                    <FieldLabel htmlFor="password" required>
                                        Kata Sandi
                                    </FieldLabel>
                                    <div className="relative">
                                        <Input
                                            id="password"
                                            name="password"
                                            type={showPassword ? 'text' : 'password'}
                                            value={data.password}
                                            onChange={(e) => setData('password', e.target.value)}
                                            autoComplete="current-password"
                                            enterKeyHint="done"
                                            required
                                            aria-invalid={Boolean(errors.password)}
                                            aria-describedby={errors.password ? 'password-error' : undefined}
                                            className="pr-11"
                                            placeholder="Masukkan kata sandi"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPassword((prev) => !prev)}
                                            aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                                            className="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                        >
                                            {showPassword ? (
                                                <EyeOff className="h-4 w-4" aria-hidden="true" />
                                            ) : (
                                                <Eye className="h-4 w-4" aria-hidden="true" />
                                            )}
                                        </button>
                                    </div>
                                    <FieldError id="password-error" message={errors.password} />
                                </div>

                                <div className="flex items-center justify-between">
                                    <label className="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={data.remember}
                                            onChange={(e) => setData('remember', e.target.checked)}
                                            className="h-4 w-4 rounded border-slate-300 text-[#14533D] focus:ring-[#14533D]"
                                        />
                                        Ingat perangkat ini
                                    </label>
                                    <Link href="/kontak" className="text-xs font-medium text-[#14533D] hover:underline">
                                        Butuh bantuan akses?
                                    </Link>
                                </div>

                                <Button type="submit" variant="primary" size="lg" className="w-full" disabled={processing}>
                                    <Lock className="h-4 w-4" aria-hidden="true" />
                                    {processing ? 'Memverifikasi...' : 'Masuk ke Portal'}
                                </Button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
