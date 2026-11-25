<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ExpirePendingBookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentController extends Controller
{
    public function start(Request $request, Booking $booking, ExpirePendingBookings $expiry): RedirectResponse
    {
        $expiry->handle();

        $booking = DB::transaction(function () use ($request, $booking): Booking {
            $ownedBooking = Booking::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($ownedBooking->status === 'pending_payment') {
                return $ownedBooking;
            }

            if ($ownedBooking->status === 'expired') {
                throw ValidationException::withMessages([
                    'booking' => 'Batas 24 jam setelah persetujuan vendor berakhir. Tanggal sudah dilepas; hubungi vendor untuk mengajukan kembali.',
                ]);
            }

            if ($ownedBooking->status !== 'approved' || ! $ownedBooking->vendor_approved_at) {
                throw ValidationException::withMessages([
                    'booking' => 'Pembayaran hanya tersedia setelah vendor menyetujui permintaan.',
                ]);
            }

            $eventDate = $ownedBooking->event_date->toDateString();
            $paymentDeadline = $ownedBooking->vendor_approved_at->copy()->addHours(24);

            if ($ownedBooking->event_date->lt(today())) {
                throw ValidationException::withMessages([
                    'booking' => 'Tanggal acara sudah lewat. Silakan hubungi tim vendor.',
                ]);
            }

            if ($paymentDeadline->lte(now())) {
                throw ValidationException::withMessages([
                    'booking' => 'Batas 24 jam setelah persetujuan vendor berakhir. Tanggal sudah dilepas; hubungi vendor untuk mengajukan kembali.',
                ]);
            }

            if (! Booking::query()->whereKey($ownedBooking->id)->whereDate('reserved_date', $eventDate)->exists()) {
                throw ValidationException::withMessages([
                    'booking' => 'Tanggal belum ditahan oleh vendor. Silakan hubungi vendor sebelum melakukan pembayaran.',
                ]);
            }

            if (BlockedDate::query()->whereDate('date', $eventDate)->exists()
                || Booking::query()
                    ->whereDate('reserved_date', $eventDate)
                    ->where('id', '<>', $ownedBooking->id)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'booking' => 'Tanggal acara tidak tersedia lagi. Silakan hubungi tim vendor.',
                ]);
            }

            $ownedBooking->update([
                'status' => 'pending_payment',
                'payment_deadline' => $paymentDeadline,
            ]);
            $ownedBooking->payments()->firstOrCreate(
                ['type' => 'deposit'],
                [
                    'amount' => (int) ceil($ownedBooking->total_price * 0.3),
                    'status' => 'pending',
                ],
            );

            return $ownedBooking;
        });

        return redirect()->route('payments.show', $booking)
            ->with('success', 'Vendor menyetujui permintaan. Selesaikan pembayaran DP sebelum 24 jam sejak persetujuan.');
    }

    public function show(Booking $booking, ExpirePendingBookings $expiry): View|RedirectResponse
    {
        $expiry->handle();
        $booking = Booking::query()
            ->where('user_id', request()->user()->id)
            ->with(['package', 'payments'])
            ->findOrFail($booking->id);

        if ($booking->status !== 'pending_payment') {
            return redirect()->route('bookings.show', $booking);
        }

        return view('customer.payments.show', [
            'booking' => $booking,
            'payment' => $booking->payments->where('type', 'deposit')->sortByDesc('id')->first(),
        ]);
    }

    public function upload(Request $request, Booking $booking, ExpirePendingBookings $expiry): RedirectResponse
    {
        $expiry->handle();
        $booking = Booking::query()
            ->where('user_id', $request->user()->id)
            ->with('payments')
            ->findOrFail($booking->id);

        if ($booking->status !== 'pending_payment') {
            return redirect()->route('bookings.show', $booking)
                ->withErrors(['proof' => 'Booking ini tidak lagi menunggu pembayaran.']);
        }

        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $payment = $booking->payments->where('type', 'deposit')->sortByDesc('id')->firstOrFail();
        $path = $validated['proof']->store('payment-proofs', 'local');

        if ($path === false) {
            throw new RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        $payment->update([
            'status' => 'submitted',
            'proof_path' => $path,
            'submitted_at' => now(),
        ]);
        $booking->update(['status' => 'deposit_paid']);

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Bukti transfer berhasil dikirim dan menunggu verifikasi tim kami.');
    }

    public function proof(Booking $booking, Payment $payment): BinaryFileResponse
    {
        abort_unless($booking->user_id === request()->user()->id && $payment->booking_id === $booking->id, 404);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return response()->download(Storage::disk('local')->path($payment->proof_path));
    }
}
