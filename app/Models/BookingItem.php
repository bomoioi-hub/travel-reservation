<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Deskripsi dan harga adalah salinan saat pemesanan, tidak mengikuti perubahan produk.
 */
class BookingItem extends Model
{
    protected $fillable = [
        'operator_id', 'bookable_type', 'bookable_id', 'description', 'starts_on', 'ends_on', 'quantity', 'unit_price', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function guests(): HasMany
    {
        return $this->hasMany(BookingGuest::class);
    }
}
