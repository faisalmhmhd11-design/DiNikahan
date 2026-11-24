<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ExpirePendingBookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentController extends Controller
{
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
