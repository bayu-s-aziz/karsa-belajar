<?php

namespace App\Actions\Facilities;

use App\Models\FacilityBooking;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordFacilityBookingAction
{
    /**
     * @param  array{facility_id: int, purpose: string, notes?: ?string, starts_at: string, ends_at: string}  $data
     */
    public function execute(User $requester, array $data, bool $autoApprove = false): FacilityBooking
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);

        return DB::transaction(function () use ($requester, $data, $startsAt, $endsAt, $autoApprove): FacilityBooking {
            $hasConflict = FacilityBooking::query()
                ->where('facility_id', $data['facility_id'])
                ->where('status', 'disetujui')
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Jadwal pemakaian ruang bentrok dengan agenda lain yang sudah disetujui pada rentang waktu tersebut.',
                ]);
            }

            return FacilityBooking::query()->create([
                'facility_id' => $data['facility_id'],
                'booked_by' => $requester->id,
                'approved_by' => $autoApprove ? $requester->id : null,
                'purpose' => $data['purpose'],
                'notes' => $data['notes'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $autoApprove ? 'disetujui' : 'diajukan',
            ]);
        });
    }

    public function approve(FacilityBooking $booking, User $approver): FacilityBooking
    {
        return DB::transaction(function () use ($booking, $approver): FacilityBooking {
            $hasConflict = FacilityBooking::query()
                ->where('facility_id', $booking->facility_id)
                ->where('id', '!=', $booking->id)
                ->where('status', 'disetujui')
                ->where('starts_at', '<', $booking->ends_at)
                ->where('ends_at', '>', $booking->starts_at)
                ->lockForUpdate()
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'status' => 'Tidak dapat menyetujui karena jadwal ruang bentrok dengan pemakaian lain yang telah disetujui.',
                ]);
            }

            $booking->update([
                'status' => 'disetujui',
                'approved_by' => $approver->id,
                'rejection_reason' => null,
            ]);

            return $booking;
        });
    }
}
