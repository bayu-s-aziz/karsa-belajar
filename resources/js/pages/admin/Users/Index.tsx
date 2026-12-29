import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';
import type { Paginated } from '@/types';

interface UserRow {
    id: number;
    name: string;
    username: string;
    email: string;
    phone: string;
    is_active: boolean;
    role: string;
    last_login_at: string | null;
}

export default function AdminUsersIndex({
    users,
    availableRoles,
    filters,
}: {
    users: Paginated<UserRow>;
    availableRoles: Array<{ value: string; label: string }>;
    filters: { cari: string; role: string };
}) {
    const [search, setSearch] = useState(filters.cari);
    const [roleFilter, setRoleFilter] = useState(filters.role);
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);

    const form = useForm({
        name: '',
        username: '',
        email: '',
        phone: '',
        role: 'staf_tu',
        password: '',
        is_active: true,
    });

    const roleLabelMap = Object.fromEntries(availableRoles.map((r) => [r.value, r.label]));

    const openCreate = (): void => {
        setEditing(null);
        form.setData({ name: '', username: '', email: '', phone: '', role: 'staf_tu', password: '', is_active: true });
        setOpen(true);
    };

    const openEdit = (row: UserRow): void => {
        setEditing(row);
        form.setData({
            name: row.name,
            username: row.username,
            email: row.email,
            phone: row.phone,
            role: row.role || 'staf_tu',
            password: '',
            is_active: row.is_active,
        });
        setOpen(true);
    };

    return (
        <AdminLayout>
            <SeoHead title="Manajemen Pengguna & Role RBAC" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Pengguna &amp; Hak Akses (RBAC)</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Kelola akun dan penetapan peran operasional khusus otoritas Ketua PKBM.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Tambah Pengguna
                    </Button>
                </div>

                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/admin/pengguna',
                                { ...(search ? { cari: search } : {}), ...(roleFilter ? { role: roleFilter } : {}) },
                                { preserveState: true, replace: true },
                            );
                        }}
                        className="grid gap-3 sm:grid-cols-12"
                    >
                        <div className="relative sm:col-span-6">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari nama, username, atau surel..." className="pl-9" />
                        </div>
                        <div className="sm:col-span-4">
                            <SelectNative value={roleFilter} onChange={(e) => setRoleFilter(e.target.value)}>
                                <option value="">Semua Role</option>
                                {availableRoles.map((r) => (
                                    <option key={r.value} value={r.value}>{r.label}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" variant="outline" className="w-full">Filter</Button>
                        </div>
                    </form>
                </Card>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Daftar Pengguna Sistem">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Nama &amp; Identitas</th>
                                    <th className="px-4 py-3">Role RBAC</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Login Terakhir</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.data.map((u) => (
                                    <tr key={u.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-slate-900">{u.name}</p>
                                            <p className="text-xs text-slate-500">
                                                <span className="font-mono">{u.username}</span>
                                                {u.email ? ` • ${u.email}` : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone="primary">{roleLabelMap[u.role] ?? u.role}</Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge tone={u.is_active ? 'success' : 'danger'}>
                                                {u.is_active ? 'Aktif' : 'Nonaktif'}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-600">
                                            {u.last_login_at ? formatTanggal(u.last_login_at, true) : 'Belum pernah'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="inline-flex gap-1">
                                                <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(u)}>
                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (window.confirm(`Hapus akun ${u.name}?`)) {
                                                            router.delete(`/admin/pengguna/${u.id}`);
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="h-3.5 w-3.5 text-red-600" aria-hidden="true" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="px-4 pb-4"><PaginationNav data={users} /></div>
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent title={editing ? `Ubah Akun: ${editing.name}` : 'Tambah Pengguna Baru'}>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (editing) {
                                form.put(`/admin/pengguna/${editing.id}`, { onSuccess: () => setOpen(false) });
                            } else {
                                form.post('/admin/pengguna', { onSuccess: () => setOpen(false) });
                            }
                        }}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="u_name" required>Nama Lengkap</FieldLabel>
                            <Input id="u_name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                            <FieldError message={form.errors.name} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="u_username" required>Username / NIS</FieldLabel>
                            <Input id="u_username" value={form.data.username} onChange={(e) => form.setData('username', e.target.value)} className="font-mono" required />
                            <FieldError message={form.errors.username} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="u_role" required>Role RBAC</FieldLabel>
                            <SelectNative id="u_role" value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                                {availableRoles.map((r) => (
                                    <option key={r.value} value={r.value}>{r.label}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div>
                            <FieldLabel htmlFor="u_email">Surel</FieldLabel>
                            <Input id="u_email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                            <FieldError message={form.errors.email} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="u_phone">Telepon / WhatsApp</FieldLabel>
                            <Input id="u_phone" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldLabel htmlFor="u_pass" required={!editing}>
                                {editing ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi Awal'}
                            </FieldLabel>
                            <Input id="u_pass" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} required={!editing} />
                            <FieldError message={form.errors.password} />
                        </div>
                        <label className="sm:col-span-2 inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                            Status Akun Aktif (Diizinkan Masuk Portal)
                        </label>
                        <div className="sm:col-span-2 flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={form.processing}>Simpan Pengguna</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
