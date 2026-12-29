<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Facilities\RecordFacilityBookingAction;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\TbmCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FacilityController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Facility::class);

        $facilities = Facility::query()
            ->withCount('bookings')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (Facility $facility): array => [
                'id' => $facility->id,
                'code' => $facility->code,
                'name' => $facility->name,
                'category' => $facility->category,
                'capacity' => $facility->capacity,
                'quantity' => $facility->quantity,
                'condition' => $facility->condition,
                'description' => $facility->description ?? '',
                'is_public_featured' => $facility->is_public_featured,
                'sort_order' => $facility->sort_order,
                'bookings_count' => (int) $facility->bookings_count,
            ]);

        $bookings = FacilityBooking::query()
            ->with(['facility:id,name,code', 'requester:id,name', 'approver:id,name'])
            ->latest('starts_at')
            ->limit(30)
            ->get()
            ->map(static fn (FacilityBooking $booking): array => [
                'id' => $booking->id,
                'facility_id' => $booking->facility_id,
                'facility_name' => $booking->facility?->name ?? '-',
                'requester_name' => $booking->requester?->name ?? '-',
                'approver_name' => $booking->approver?->name,
                'purpose' => $booking->purpose,
                'notes' => $booking->notes,
                'starts_at' => $booking->starts_at->toIso8601String(),
                'ends_at' => $booking->ends_at->toIso8601String(),
                'status' => $booking->status,
                'rejection_reason' => $booking->rejection_reason,
            ]);

        $tbmCollections = TbmCollection::query()
            ->orderBy('title')
            ->get()
            ->map(static fn (TbmCollection $book): array => [
                'id' => $book->id,
                'code' => $book->code,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher ?? '',
                'publication_year' => $book->publication_year,
                'category' => $book->category,
                'isbn' => $book->isbn ?? '',
                'stock_total' => $book->stock_total,
                'stock_available' => $book->stock_available,
                'synopsis' => $book->synopsis ?? '',
                'is_featured_public' => $book->is_featured_public,
            ]);

        return Inertia::render('admin/Facilities/Index', [
            'facilities' => $facilities,
            'bookings' => $bookings,
            'tbmCollections' => $tbmCollections,
            'canManage' => $request->user()->can('facilities.manage'),
            'canApproveBooking' => $request->user()->can('facilities.approve_booking'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Facility::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:facilities,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:ruang_belajar,tbm,bengkel_keterampilan,kantor,ibadah,sanitasi,inventaris_alat'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'condition' => ['required', 'string', 'in:baik,rusak_ringan,rusak_berat'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        Facility::query()->create($validated);

        return back()->with('success', 'Data sarana prasarana berhasil ditambahkan.');
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        Gate::authorize('update', $facility);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('facilities', 'code')->ignore($facility->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:ruang_belajar,tbm,bengkel_keterampilan,kantor,ibadah,sanitasi,inventaris_alat'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'condition' => ['required', 'string', 'in:baik,rusak_ringan,rusak_berat'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $facility->update($validated);

        return back()->with('success', "Sarana prasarana {$facility->name} berhasil diperbarui.");
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        Gate::authorize('delete', $facility);

        if ($facility->bookings()->exists()) {
            return back()->with('error', 'Sarana tidak dapat dihapus karena memiliki riwayat pemakaian ruang.');
        }

        $facility->delete();

        return back()->with('success', 'Data sarana prasarana berhasil dihapus.');
    }

    public function storeBooking(Request $request, RecordFacilityBookingAction $action): RedirectResponse
    {
        Gate::authorize('create', FacilityBooking::class);

        $validated = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'purpose' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $action->execute(
            $request->user(),
            $validated,
            $request->user()->can('facilities.approve_booking'),
        );

        return back()->with('success', 'Jadwal pemakaian ruang berhasil dicatat.');
    }

    public function decideBooking(
        Request $request,
        FacilityBooking $booking,
        RecordFacilityBookingAction $action,
    ): RedirectResponse {
        Gate::authorize('approve', $booking);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:disetujui,ditolak,selesai'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['decision'] === 'disetujui') {
            $action->approve($booking, $request->user());

            return back()->with('success', 'Pengajuan pemakaian ruang disetujui.');
        }

        $booking->update([
            'status' => $validated['decision'],
            'approved_by' => $request->user()->id,
            'rejection_reason' => $validated['decision'] === 'ditolak' ? ($validated['rejection_reason'] ?? 'Jadwal tidak tersedia.') : null,
        ]);

        return back()->with('success', 'Status pemakaian ruang berhasil diperbarui.');
    }

    public function storeTbm(Request $request): RedirectResponse
    {
        Gate::authorize('create', TbmCollection::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:tbm_collections,code'],
            'title' => ['required', 'string', 'max:180'],
            'author' => ['required', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'publication_year' => ['nullable', 'integer', 'min:1950', 'max:2030'],
            'category' => ['required', 'string', 'max:60'],
            'isbn' => ['nullable', 'string', 'max:30'],
            'stock_total' => ['required', 'integer', 'min:1', 'max:1000'],
            'stock_available' => ['required', 'integer', 'min:0', 'lte:stock_total'],
            'synopsis' => ['nullable', 'string', 'max:1000'],
            'is_featured_public' => ['required', 'boolean'],
        ]);

        TbmCollection::query()->create($validated);

        return back()->with('success', 'Koleksi buku TBM berhasil ditambahkan.');
    }

    public function updateTbm(Request $request, TbmCollection $tbmCollection): RedirectResponse
    {
        Gate::authorize('update', $tbmCollection);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('tbm_collections', 'code')->ignore($tbmCollection->id)],
            'title' => ['required', 'string', 'max:180'],
            'author' => ['required', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'publication_year' => ['nullable', 'integer', 'min:1950', 'max:2030'],
            'category' => ['required', 'string', 'max:60'],
            'isbn' => ['nullable', 'string', 'max:30'],
            'stock_total' => ['required', 'integer', 'min:1', 'max:1000'],
            'stock_available' => ['required', 'integer', 'min:0', 'lte:stock_total'],
            'synopsis' => ['nullable', 'string', 'max:1000'],
            'is_featured_public' => ['required', 'boolean'],
        ]);

        $tbmCollection->update($validated);

        return back()->with('success', 'Koleksi buku TBM berhasil diperbarui.');
    }

    public function destroyTbm(TbmCollection $tbmCollection): RedirectResponse
    {
        Gate::authorize('delete', $tbmCollection);
        $tbmCollection->delete();

        return back()->with('success', 'Koleksi buku TBM berhasil dihapus.');
    }
}
