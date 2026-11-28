<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\CartItem;
use App\Models\Package;
use App\Services\ExpirePendingBookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cartItems = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->with(['package', 'addons'])
            ->latest()
            ->get();

        return view('customer.cart.index', compact('cartItems'));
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
            'addons' => ['sometimes', 'array', 'max:24'],
            'addons.*' => ['required', 'integer', 'distinct', Rule::exists('addons', 'id')->where('is_active', true)],
        ]);

        $package = Package::query()->where('is_active', true)->findOrFail($validated['package_id']);

        if (! $package->vendor?->isVendor()) {
            throw ValidationException::withMessages([
                'package_id' => 'Paket ini belum ditugaskan kepada vendor dan belum dapat dipesan.',
            ]);
        }

        if ($validated['guest_count'] > $package->guest_capacity) {
            throw ValidationException::withMessages([
                'guest_count' => "Kapasitas paket ini maksimal {$package->guest_capacity} tamu.",
            ]);
        }

        $date = $validated['event_date'];

        if (BlockedDate::query()->whereDate('date', $date)->exists()
            || Booking::query()->whereDate('reserved_date', $date)->exists()) {
            throw ValidationException::withMessages([
                'event_date' => 'Tanggal tersebut tidak tersedia. Silakan pilih tanggal lain.',
            ]);
        }

        if (CartItem::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('event_date', $date)
            ->exists()) {
            throw ValidationException::withMessages([
                'event_date' => 'Tanggal acara ini sudah ada di keranjang.',
            ]);
        }

        $selectedAddons = Addon::query()
            ->where('is_active', true)
            ->whereIn('id', $validated['addons'] ?? [])
            ->get();
        $additionalCost = $selectedAddons->sum('price');

        DB::transaction(function () use ($validated, $request, $package, $selectedAddons, $additionalCost): void {
            $cartItem = CartItem::query()->create([
                'user_id' => $request->user()->id,
                'package_id' => $package->id,
                'event_date' => $validated['event_date'],
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'],
                'customer_address' => $validated['customer_address'],
                'guest_count' => $validated['guest_count'],
                'venue_address' => $validated['venue_address'],
                'theme' => $validated['theme'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
                'package_price' => $package->price,
                'additional_cost' => $additionalCost,
                'total_price' => $package->price + $additionalCost,
            ]);

            $cartItem->addons()->sync($selectedAddons->mapWithKeys(fn (Addon $addon): array => [
                $addon->id => [
                    'unit_price' => $addon->price,
                    'quantity' => 1,
                    'total_price' => $addon->price,
                ],
            ])->all());
        });

        return redirect()->route('cart.index')->with('success', 'Acara berhasil dimasukkan ke keranjang.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        CartItem::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($cartItem->id)
            ->delete();

        return redirect()->route('cart.index')->with('success', 'Acara dihapus dari keranjang.');
    }

    public function submit(Request $request, ExpirePendingBookings $expiry): RedirectResponse
    {
        $expiry->handle();
        $request->validate(['terms' => ['accepted']]);

        $bookings = DB::transaction(function () use ($request): array {
            $cartItems = CartItem::query()
                ->where('user_id', $request->user()->id)
                ->with(['package.vendor', 'addons'])
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang masih kosong. Tambahkan acara sebelum mengirim permintaan.',
                ]);
            }

            $dates = $cartItems->map(fn (CartItem $item): string => $item->event_date->toDateString());

            if ($dates->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Setiap acara di keranjang harus memiliki tanggal yang berbeda.',
                ]);
            }

            $createdBookings = [];

            foreach ($cartItems as $cartItem) {
                $date = $cartItem->event_date->toDateString();

                if ($cartItem->event_date->lt(today())) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu tanggal acara sudah lewat. Hapus acara tersebut lalu pilih tanggal baru.',
                    ]);
                }

                if (! $cartItem->package->is_active
                    || ! $cartItem->package->vendor?->isVendor()
                    || $cartItem->guest_count > $cartItem->package->guest_capacity
                    || $cartItem->addons->contains(fn (Addon $addon): bool => ! $addon->is_active)) {
                    throw ValidationException::withMessages([
                        'cart' => 'Paket atau layanan dalam keranjang sudah tidak tersedia. Hapus acara tersebut lalu pilih ulang.',
                    ]);
                }

                if (BlockedDate::query()->whereDate('date', $date)->exists()
                    || Booking::query()->whereDate('reserved_date', $date)->exists()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu tanggal acara sudah tidak tersedia. Hapus atau ubah acara tersebut sebelum mengirim permintaan.',
                    ]);
                }

                $booking = Booking::query()->create([
                    'booking_code' => 'DN-'.Str::upper(Str::random(10)),
                    'user_id' => $request->user()->id,
                    'vendor_id' => $cartItem->package->vendor_id,
                    'package_id' => $cartItem->package_id,
                    'event_date' => $date,
                    'reserved_date' => null,
                    'customer_name' => $cartItem->customer_name,
                    'customer_phone' => $cartItem->customer_phone,
                    'customer_email' => $cartItem->customer_email,
                    'customer_address' => $cartItem->customer_address,
                    'guest_count' => $cartItem->guest_count,
                    'venue_address' => $cartItem->venue_address,
                    'theme' => $cartItem->theme,
                    'additional_notes' => $cartItem->additional_notes,
                    'additional_cost' => $cartItem->additional_cost,
                    'total_price' => $cartItem->total_price,
                    'status' => 'pending_vendor_approval',
                    'payment_deadline' => null,
                ]);

                $booking->addons()->sync($cartItem->addons->mapWithKeys(fn (Addon $addon): array => [
                    $addon->id => [
                        'unit_price' => $addon->pivot->unit_price,
                        'quantity' => $addon->pivot->quantity,
                        'total_price' => $addon->pivot->total_price,
                    ],
                ])->all());

                $createdBookings[] = $booking;
                $cartItem->delete();
            }

            return $createdBookings;
        });

        return redirect()->route('bookings.index')->with(
            'success',
            count($bookings).' permintaan berhasil dikirim dan sedang menunggu persetujuan vendor. Belum ada pembayaran yang perlu dilakukan.',
        );
    }
}
