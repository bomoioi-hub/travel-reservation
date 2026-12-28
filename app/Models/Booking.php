<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Status hanya boleh diubah melalui BookingService agar stok selalu ikut disesuaikan.
 */
class Booking extends Model
{
    protected $fillable = ['code', 'customer_id', 'status', 'total', 'expires_at'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'total' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class)->latest('id');
    }

    public function cancelledAmount(): int
    {
        return $this->items->filter(fn (BookingItem $item) => $item->isCancelled())->sum('subtotal');
    }

    public function hasPendingCancellation(): bool
    {
        return $this->cancellationRequests()->where('status', ReviewStatus::Pending)->exists();
    }

    public function isPayable(): bool
    {
        return $this->status === BookingStatus::WaitingForPayment && $this->expires_at->isFuture();
    }

    /**
     * Pembatalan hanya dapat diajukan sebelum hari perjalanan pertama.
     */
    public function canRequestCancellation(): bool
    {
        return $this->status->isPaidAndOpen()
            && $this->items->reject(fn (BookingItem $item) => $item->isCancelled())->min(fn (BookingItem $item) => $item->starts_on->toDateString()) > app(Settings::class)->today()
            && ! $this->hasPendingCancellation();
    }
}
