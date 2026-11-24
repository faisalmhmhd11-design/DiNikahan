<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Package;
use App\Services\ExpirePendingBookings;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
        $packages = Package::query()->where('is_active', true)->orderBy('price')->get();

        return view('customer.bookings.create', [
            'packages' => $packages,
            'addons' => Addon::query()->where('is_active', true)->orderBy('price')->get(),
            'selectedPackage' => request()->query('package'),
            'user' => request()->user(),
        ]);
    }

    public function store(Request $request, ExpirePendingBookings $expiry): RedirectResponse
    {
        $expiry->handle();

        $validated = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('packages', 'id')->where('is_active', true)],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_address' => ['required', 'string', 'max:2000'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:5000'],
            'venue_address' => ['required', 'string', 'max:2000'],
            'theme' => ['nullable', 'string', 'max:255'],
            'additional_notes' => ['nullable', 'string', 'max:3000'],
            'addons' => ['sometimes', 'array', 'max:10'],
            'addons.*' => ['required', 'integer', 'distinct', Rule::exists('addons', 'id')->where('is_active', true)],
            'terms' => ['accepted'],
        ]);

        $package = Package::query()->where('is_active', true)->findOrFail($validated['package_id']);

        if ($validated['guest_count'] > $package->guest_capacity) {
            throw ValidationException::withMessages([
                'guest_count' => "Kapasitas paket ini maksimal {$package->guest_capacity} tamu.",
            ]);
        }

        try {
            $booking = DB::transaction(function () use ($validated, $package, $request): Booking {
                $date = $validated['event_date'];

                if (BlockedDate::query()->whereDate('date', $date)->exists()) {
                    throw ValidationException::withMessages(['event_date' => 'Tanggal tersebut tidak tersedia. Silakan pilih tanggal lain.']);
                }

                if (Booking::query()->where('reserved_date', $date)->exists()) {
                    throw ValidationException::withMessages(['event_date' => 'Tanggal tersebut baru saja dipesan. Silakan pilih tanggal lain.']);
                }

                $selectedAddons = Addon::query()
                    ->where('is_active', true)
                    ->whereIn('id', $validated['addons'] ?? [])
                    ->get();
                $additionalCost = $selectedAddons->sum('price');
                $total = $package->price + $additionalCost;
                $booking = Booking::create([
                    'booking_code' => 'DN-'.Str::upper(Str::random(10)),
                    'user_id' => $request->user()->id,
                    'package_id' => $package->id,
                    'event_date' => $date,
                    'reserved_date' => $date,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_email' => $validated['customer_email'],
                    'customer_address' => $validated['customer_address'],
                    'guest_count' => $validated['guest_count'],
                    'venue_address' => $validated['venue_address'],
                    'theme' => $validated['theme'] ?? null,
                    'additional_notes' => $validated['additional_notes'] ?? null,
                    'additional_cost' => $additionalCost,
                    'total_price' => $total,
                    'status' => 'pending_payment',
                    'payment_deadline' => now()->addHours(24),
                ]);

                $booking->addons()->sync($selectedAddons->mapWithKeys(fn (Addon $addon): array => [
                    $addon->id => [
                        'unit_price' => $addon->price,
                        'quantity' => 1,
                        'total_price' => $addon->price,
                    ],
                ])->all());

                $booking->payments()->create([
                    'type' => 'deposit',
                    'amount' => (int) ceil($total * 0.3),
                    'status' => 'pending',
                ]);

                return $booking;
            });
        } catch (QueryException $exception) {
            if (Booking::query()->where('reserved_date', $validated['event_date'])->exists()) {
                throw ValidationException::withMessages([
                    'event_date' => 'Tanggal tersebut baru saja dipesan. Silakan pilih tanggal lain.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('payments.show', $booking)->with('success', 'Booking dibuat. Selesaikan pembayaran DP sebelum batas waktu.');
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

            if (! in_array($ownedBooking->status, ['pending_payment', 'deposit_paid', 'confirmed'], true)) {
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
                : 'Booking dibatalkan. Hubungi tim kami untuk membicarakan tindak lanjut pembayaran.');
    }
}
