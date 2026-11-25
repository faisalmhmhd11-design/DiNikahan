<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'user_id',
    'package_id',
    'event_date',
    'customer_name',
    'customer_phone',
    'customer_email',
    'customer_address',
    'guest_count',
    'venue_address',
    'theme',
    'additional_notes',
    'package_price',
    'additional_cost',
    'total_price',
])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'guest_count' => 'integer',
            'package_price' => 'integer',
            'additional_cost' => 'integer',
            'total_price' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'cart_item_addons')
            ->withPivot(['unit_price', 'quantity', 'total_price']);
    }
}
