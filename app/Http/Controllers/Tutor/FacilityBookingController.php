<?php

namespace App\Http\Controllers\Tutor;

use App\Actions\Facilities\RecordFacilityBookingAction;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FacilityBookingController extends Controller
{
    public function index(Request $request): Response
    {
        $facilities = Facility::query()
            ->whereIn('category', ['ruang_belajar', 'tbm', 'bengkel_keterampilan'])
            ->where('condition', '!=', 'rusak_berat')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'capacity']);

        $bookings = FacilityBooking::query()
            ->where('booked_by', $request->user()->id)
            ->with(['facility:id,name,code', 'approver:id,name'])
            ->latest('starts_at')
            ->get()
            ->map(static fn (FacilityBooking $booking): array => [
                'id' => $booking->id,
                'facility_name' => $booking->facility?->name ?? '-',
                'purpose' => $booking->purpose,
                'notes' => $booking->notes,
                'starts_at' => $booking->starts_at->toIso8601String(),
                'ends_at' => $booking->ends_at->toIso8601String(),
                'status' => $booking->status,
                'rejection_reason' => $booking->rejection_reason,
                'approver_name' => $booking->approver?->name,
            ]);

        return Inertia::render('tutor/FacilityBookings', [
            'facilities' => $facilities,
            'bookings' => $bookings,
        ]);
    }

    public function store(Request $request, RecordFacilityBookingAction $action): RedirectResponse
    {
        Gate::authorize('create', FacilityBooking::class);

        $validated = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'purpose' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['required', 'date', 'after_or_equal:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $action->execute($request->user(), $validated, false);

        return back()->with('success', 'Pengajuan pemakaian ruang belajar telah dikirim ke Tata Usaha.');
    }

    public function cancel(FacilityBooking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        if (! in_array($booking->status, ['diajukan', 'disetujui'], true)) {
            return back()->with('error', 'Pengajuan ini tidak dapat dibatalkan.');
        }

        $booking->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Pengajuan pemakaian ruang telah dibatalkan.');
    }
}
