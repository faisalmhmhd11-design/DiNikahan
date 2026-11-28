<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_code',
    'user_id',
    'vendor_id',
    'package_id',
    'event_date',
    'reserved_date',
    'customer_name',
    'customer_phone',
    'customer_email',
    'customer_address',
    'guest_count',
    'venue_address',
    'theme',
    'additional_notes',
    'additional_cost',
    'total_price',
    'status',
    'vendor_approved_at',
    'payment_deadline',
    'cancelled_at',
    'cancellation_reason',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'additional_cost' => 'integer',
            'total_price' => 'integer',
            'vendor_approved_at' => 'datetime',
            'payment_deadline' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'booking_addons')
            ->withPivot(['unit_price', 'quantity', 'total_price']);
    }
}
