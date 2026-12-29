import { router, useForm } from '@inertiajs/react';
import { ImagePlus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import { formatTanggal } from '@/lib/utils';

interface AlbumRow {
    id: number;
    category_id: number | null;
    category_name: string;
    title: string;
    slug: string;
    description: string;
    event_date: string;
    is_published: boolean;
    sort_order: number;
    photos: Array<{
        id: number;
        url: string;
        caption: string;
        alt_text: string;
    }>;
}

export default function CmsAlbums({
    albums,
    categories,
}: {
    albums: AlbumRow[];
    categories: Array<{ id: number; name: string }>;
}) {
    const [albumOpen, setAlbumOpen] = useState(false);
    const [photoAlbumId, setPhotoAlbumId] = useState<number | null>(null);

    const albumForm = useForm({
        category_id: String(categories[0]?.id ?? ''),
        title: '',
        slug: '',
        description: '',
        event_date: new Date().toISOString().slice(0, 10),
        is_published: true,
        sort_order: albums.length + 1,
    });

    const photoForm = useForm<{
        photo_file: File | null;
        caption: string;
        alt_text: string;
    }>({
        photo_file: null,
        caption: '',
        alt_text: '',
    });

    return (
        <AdminLayout>
            <SeoHead title="Galeri Kegiatan CMS" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Album &amp; Foto Galeri Kegiatan</h1>
                        <p className="mt-1 text-sm text-slate-600">Dokumentasi kegiatan publik disimpan di disk publik dengan teks alternatif aksesibel.</p>
                    </div>
                    <Button onClick={() => setAlbumOpen(true)}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        Buat Album Baru
                    </Button>
                </div>

                <div className="space-y-6">
                    {albums.map((album) => (
                        <Card key={album.id} className="p-6">
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge tone={album.is_published ? 'success' : 'warning'}>
                                            {album.is_published ? 'Terbit' : 'Draft'}
                                        </Badge>
                                        <Badge tone="neutral">{album.category_name}</Badge>
                                        <span className="text-xs text-slate-500">{formatTanggal(album.event_date)}</span>
                                    </div>
                                    <h2 className="mt-2 text-lg font-bold text-slate-900">{album.title}</h2>
                                    {album.description && <p className="mt-1 text-sm text-slate-600">{album.description}</p>}
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            photoForm.reset();
                                            setPhotoAlbumId(album.id);
                                        }}
                                    >
                                        <ImagePlus className="h-4 w-4" aria-hidden="true" />
                                        Unggah Foto
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            if (window.confirm(`Hapus album "${album.title}" beserta seluruh fotonya?`)) {
                                                router.delete(`/admin/cms/galeri/${album.id}`);
                                            }
                                        }}
                                    >
                                        <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                    </Button>
                                </div>
                            </div>

                            <div className="mt-5 grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                                {album.photos.map((photo) => (
                                    <div key={photo.id} className="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                        <img src={photo.url} alt={photo.alt_text} className="aspect-16/10 w-full object-cover" />
                                        <div className="flex items-center justify-between gap-2 p-2.5">
                                            <p className="truncate text-xs text-slate-700">{photo.caption || photo.alt_text}</p>
                                            <button
                                                type="button"
                                                aria-label="Hapus foto"
                                                onClick={() => router.delete(`/admin/cms/galeri/foto/${photo.id}`)}
                                                className="rounded p-1 text-red-600 hover:bg-red-50"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </Card>
                    ))}
                </div>
            </div>

            <Dialog open={albumOpen} onOpenChange={setAlbumOpen}>
                <DialogContent title="Buat Album Galeri Baru">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            albumForm.post('/admin/cms/galeri', { onSuccess: () => { albumForm.reset(); setAlbumOpen(false); } });
                        }}
                        className="space-y-4"
                    >
                        <div>
                            <FieldLabel htmlFor="alb_title" required>Judul Album</FieldLabel>
                            <Input id="alb_title" value={albumForm.data.title} onChange={(e) => albumForm.setData('title', e.target.value)} required />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="alb_cat">Kategori</FieldLabel>
                                <SelectNative id="alb_cat" value={albumForm.data.category_id} onChange={(e) => albumForm.setData('category_id', e.target.value)}>
                                    <option value="">Umum</option>
                                    {categories.map((cat) => (
                                        <option key={cat.id} value={cat.id}>{cat.name}</option>
                                    ))}
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="alb_date" required>Tanggal Kegiatan</FieldLabel>
                                <Input id="alb_date" type="date" value={albumForm.data.event_date} onChange={(e) => albumForm.setData('event_date', e.target.value)} required />
                            </div>
                        </div>
                        <div>
                            <FieldLabel htmlFor="alb_desc">Deskripsi Singkat</FieldLabel>
                            <Textarea id="alb_desc" rows={3} value={albumForm.data.description} onChange={(e) => albumForm.setData('description', e.target.value)} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setAlbumOpen(false)}>Batal</Button>
                            <Button type="submit" disabled={albumForm.processing}>Buat Album</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={photoAlbumId !== null} onOpenChange={(o) => !o && setPhotoAlbumId(null)}>
                <DialogContent title="Unggah Foto ke Album">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!photoAlbumId) return;
                            photoForm.post(`/admin/cms/galeri/${photoAlbumId}/foto`, {
                                forceFormData: true,
                                onSuccess: () => setPhotoAlbumId(null),
                            });
                        }}
                        className="space-y-4"
                    >
                        <div>
                            <FieldLabel htmlFor="ph_file" required>Pilih Berkas Gambar</FieldLabel>
                            <Input id="ph_file" type="file" accept="image/png,image/jpeg,image/webp" required onChange={(e) => photoForm.setData('photo_file', e.target.files?.[0] ?? null)} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ph_alt" required>Teks Alternatif (Aksesibilitas)</FieldLabel>
                            <Input id="ph_alt" value={photoForm.data.alt_text} onChange={(e) => photoForm.setData('alt_text', e.target.value)} placeholder="Contoh: Warga Belajar Paket B sedang diskusi kelompok" required />
                        </div>
                        <div>
                            <FieldLabel htmlFor="ph_cap">Keterangan Foto (Caption)</FieldLabel>
                            <Input id="ph_cap" value={photoForm.data.caption} onChange={(e) => photoForm.setData('caption', e.target.value)} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setPhotoAlbumId(null)}>Batal</Button>
                            <Button type="submit" disabled={photoForm.processing}>Unggah Foto</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}
