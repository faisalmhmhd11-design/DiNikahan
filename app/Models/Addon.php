<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'category', 'description', 'price', 'is_active'])]
class Addon extends Model
{
    public const array CATEGORY_LABELS = [
        'decoration' => 'Dekorasi',
        'catering' => 'Catering',
        'photography' => 'Fotografi & dokumentasi',
        'entertainment' => 'Hiburan & acara',
        'makeup' => 'Rias & busana',
        'other' => 'Layanan lainnya',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class, 'booking_addons')
            ->withPivot(['unit_price', 'quantity', 'total_price']);
    }
}
