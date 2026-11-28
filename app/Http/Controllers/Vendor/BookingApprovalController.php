<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\Booking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingApprovalController extends Controller
{
    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        return $this->decide($request, $booking, 'approved');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        return $this->decide($request, $booking, 'rejected');
    }

    private function decide(Request $request, Booking $booking, string $status): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $booking, $status): void {
                $ownedBooking = Booking::query()
                    ->where('vendor_id', $request->user()->id)
                    ->lockForUpdate()
                    ->findOrFail($booking->id);

                if ($ownedBooking->status !== 'pending_vendor_approval') {
                    throw ValidationException::withMessages([
                        'booking' => 'Permintaan ini sudah diproses sebelumnya.',
                    ]);
                }

                $attributes = [
                    'status' => $status,
                    'reserved_date' => null,
                    'vendor_approved_at' => null,
                    'payment_deadline' => null,
                ];

                if ($status === 'approved') {
                    $eventDate = $ownedBooking->event_date->toDateString();

                    if ($ownedBooking->event_date->lt(today())
                        || BlockedDate::query()->whereDate('date', $eventDate)->exists()
                        || Booking::query()
                            ->where('id', '<>', $ownedBooking->id)
                            ->whereDate('reserved_date', $eventDate)
                            ->exists()) {
                        throw ValidationException::withMessages([
                            'booking' => 'Tanggal acara sudah tidak tersedia dan permintaan tidak dapat disetujui.',
                        ]);
                    }

                    $attributes['reserved_date'] = $eventDate;
                    $attributes['vendor_approved_at'] = now();
                }

                $ownedBooking->update($attributes);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'booking' => 'Tanggal acara baru saja dipesan. Permintaan tidak dapat disetujui.',
            ]);
        }

        $message = $status === 'approved'
            ? 'Permintaan booking disetujui. Pelanggan memiliki waktu 24 jam untuk membayar DP.'
            : 'Permintaan booking ditolak.';

        return redirect()->route('vendor.dashboard')->with('success', $message);
    }
}
