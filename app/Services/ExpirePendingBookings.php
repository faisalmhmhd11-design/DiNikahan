<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;

class ExpirePendingBookings
{
    public function handle(): int
    {
        $now = now();

        return Booking::query()
            ->where(function (Builder $query) use ($now): void {
                $query->where('status', 'pending_payment')
                    ->whereNotNull('payment_deadline')
                    ->where('payment_deadline', '<=', $now);
            })
            ->orWhere(function (Builder $query) use ($now): void {
                $query->where('status', 'approved')
                    ->whereNotNull('vendor_approved_at')
                    ->where('vendor_approved_at', '<=', $now->copy()->subHours(24));
            })
            ->update([
                'status' => 'expired',
                'reserved_date' => null,
                'updated_at' => $now,
            ]);
    }
}
