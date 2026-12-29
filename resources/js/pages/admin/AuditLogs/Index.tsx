import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Input, SelectNative } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';
import type { Paginated } from '@/types';

interface AuditRow {
    id: number;
    log_name: string;
    description: string;
    event: string;
    subject_type: string;
    subject_id: number | null;
    causer_name: string;
    causer_username: string | null;
    attribute_changes: Record<string, unknown>;
    created_at: string | null;
}

export default function AdminAuditLogsIndex({
    logs,
    modules,
    filters,
}: {
    logs: Paginated<AuditRow>;
    modules: string[];
    filters: { cari: string; modul: string };
}) {
    const [search, setSearch] = useState(filters.cari);
    const [modul, setModul] = useState(filters.modul);

    return (
        <AdminLayout>
            <SeoHead title="Log Aktivitas Audit" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Log Aktivitas Audit Sistem</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Jejak perubahan data kelembagaan, konten publik, sarana prasarana, dokumen privat, dan autentikasi.
                    </p>
                </div>

                <Card className="p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/admin/audit-log',
                                { ...(search ? { cari: search } : {}), ...(modul ? { modul } : {}) },
                                { preserveState: true, replace: true },
                            );
                        }}
                        className="grid gap-3 sm:grid-cols-12"
                    >
                        <div className="relative sm:col-span-6">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari deskripsi, model, atau event..." className="pl-9" />
                        </div>
                        <div className="sm:col-span-4">
                            <SelectNative value={modul} onChange={(e) => setModul(e.target.value)}>
                                <option value="">Semua Modul Audit</option>
                                {modules.map((m) => (
                                    <option key={m} value={m}>{m}</option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="sm:col-span-2">
                            <Button type="submit" variant="outline" className="w-full">Filter</Button>
                        </div>
                    </form>
                </Card>

                <Card className="overflow-hidden">
                    <div className="table-scroll-region" tabIndex={0} role="region" aria-label="Log Aktivitas Audit">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">Modul &amp; Aksi</th>
                                    <th className="px-4 py-3">Pelaku</th>
                                    <th className="px-4 py-3">Keterangan &amp; Perubahan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {logs.data.map((log) => (
                                    <tr key={log.id} className="align-top">
                                        <td className="px-4 py-3 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                            {formatTanggal(log.created_at, true)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                <Badge tone="primary">{log.log_name}</Badge>
                                                <Badge tone="neutral">{log.event}</Badge>
                                            </div>
                                            <p className="mt-1 font-mono text-[11px] text-slate-500">
                                                {log.subject_type}#{log.subject_id ?? '-'}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <p className="font-semibold text-slate-900">{log.causer_name}</p>
                                            {log.causer_username && <p className="font-mono text-slate-500">{log.causer_username}</p>}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-700">
                                            <p className="font-medium text-slate-900">{log.description}</p>
                                            {Object.keys(log.attribute_changes).length > 0 && (
                                                <pre className="mt-1.5 max-w-md overflow-x-auto rounded bg-slate-100 p-2 font-mono text-[11px] text-slate-700">
                                                    {JSON.stringify(log.attribute_changes, null, 2)}
                                                </pre>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="px-4 pb-4"><PaginationNav data={logs} /></div>
                </Card>
            </div>
        </AdminLayout>
    );
}
