<?php

namespace App\Services;

use App\Models\Booking;

class ExpirePendingBookings
{
    public function handle(): int
    {
        return Booking::query()
            ->where('status', 'pending_payment')
            ->whereNotNull('payment_deadline')
            ->where('payment_deadline', '<=', now())
            ->update([
                'status' => 'expired',
                'reserved_date' => null,
                'updated_at' => now(),
            ]);
    }
}
