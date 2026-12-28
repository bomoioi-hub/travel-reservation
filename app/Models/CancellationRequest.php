<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajuan customer mencakup seluruh booking; pengajuan operator hanya satu item miliknya.
 */
class CancellationRequest extends Model
{
    protected $fillable = ['booking_item_id', 'requested_by', 'reason', 'status', 'decided_by', 'decided_at', 'decision_note'];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'decided_at' => 'immutable_datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class, 'booking_item_id');
    }

    /**
     * Item yang batal akibat pengajuan ini.
     */
    public function cancelledItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function isFromOperator(): bool
    {
        return $this->booking_item_id !== null;
    }

    /**
     * Pengajuan operator lain yang belum diputuskan untuk produk yang sama, misalnya satu penerbangan yang batal.
     */
    public function scopePendingForSameProduct(Builder $query, self $request): void
    {
        $query->where('status', ReviewStatus::Pending)
            ->whereKeyNot($request->id)
            ->whereHas('item', fn (Builder $item) => $item
                ->where('bookable_type', $request->item?->bookable_type)
                ->where('bookable_id', $request->item?->bookable_id));
    }
}
