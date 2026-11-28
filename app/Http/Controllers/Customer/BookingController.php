<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Package;
use App\Services\ExpirePendingBookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(ExpirePendingBookings $expiry): View
    {
        $expiry->handle();

        $bookings = Booking::query()
            ->where('user_id', request()->user()->id)
            ->with('package')
            ->latest()
            ->paginate(10);

        return view('customer.bookings.index', compact('bookings'));
    }

    public function create(): View
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->whereHas('vendor', fn ($query) => $query->where('role', 'vendor'))
            ->orderBy('price')
            ->get();

        return view('customer.bookings.create', [
            'packages' => $packages,
            'addonsByCategory' => Addon::query()
                ->where('is_active', true)
                ->orderBy('category')
                ->orderBy('price')
                ->get()
                ->groupBy('category'),
            'selectedPackage' => request()->query('package'),
            'user' => request()->user(),
        ]);
    }

    public function show(Booking $booking, ExpirePendingBookings $expiry): View
    {
        $expiry->handle();
        $booking = Booking::query()
            ->where('user_id', request()->user()->id)
            ->with(['package', 'payments', 'addons'])
            ->findOrFail($booking->id);

        return view('customer.bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, ExpirePendingBookings $expiry): RedirectResponse
    {
        $expiry->handle();

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = DB::transaction(function () use ($booking, $request, $validated): Booking {
            $ownedBooking = Booking::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($ownedBooking->status, ['pending_vendor_approval', 'approved', 'pending_payment', 'deposit_paid', 'confirmed'], true)) {
                throw ValidationException::withMessages(['booking' => 'Booking ini tidak dapat dibatalkan.']);
            }

            if ($ownedBooking->event_date->isPast() && ! $ownedBooking->event_date->isToday()) {
                throw ValidationException::withMessages(['booking' => 'Acara yang sudah lewat tidak dapat dibatalkan.']);
            }

            $ownedBooking->update([
                'status' => 'cancelled',
                'reserved_date' => null,
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'] ?? null,
            ]);

            return $ownedBooking;
        });

        $withinForfeitWindow = now()->startOfDay()->diffInDays($booking->event_date, false) < 30;
        $depositWasSubmitted = $booking->payments()
            ->where('type', 'deposit')
            ->whereIn('status', ['submitted', 'verified'])
            ->exists();

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', $withinForfeitWindow && $depositWasSubmitted
                ? 'Booking dibatalkan. Sesuai kebijakan, DP hangus karena pembatalan kurang dari 30 hari sebelum acara.'
                : ($depositWasSubmitted
                    ? 'Booking dibatalkan. Hubungi tim kami untuk membicarakan tindak lanjut pembayaran.'
                    : 'Permintaan dibatalkan. Belum ada pembayaran yang perlu ditindaklanjuti.'));
    }
}
