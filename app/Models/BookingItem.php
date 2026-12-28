<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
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
        'operator_id', 'bookable_type', 'bookable_id', 'description', 'starts_on', 'ends_on', 'quantity', 'unit_price', 'subtotal', 'cancellation_request_id', 'withdrawal_reason',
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

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class, 'booking_item_id')->latest('id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancellation_request_id');
    }

    public function isCancelled(): bool
    {
        return $this->cancellation_request_id !== null;
    }

    /**
     * Operator sudah membatalkan produknya, tetapi pembayaran booking ini belum diperiksa.
     */
    public function isWithdrawn(): bool
    {
        return $this->withdrawal_reason !== null && ! $this->isCancelled();
    }

    /**
     * Penerbangan dan keberangkatan tur dapat dibatalkan seluruhnya, juga dari pesanan yang masih divalidasi.
     */
    public function canWithdrawProduct(): bool
    {
        return $this->bookable_type !== 'room_type'
            && ($this->canOperatorCancel() || (
                ! $this->isCancelled() && ! $this->isWithdrawn()
                && $this->booking->status === BookingStatus::WaitingForValidation
                && $this->starts_on->toDateString() >= app(Settings::class)->today()
            ));
    }

    /**
     * Operator dapat mengajukan sampai hari mulai, karena pembatalan mendadak justru sering terjadi pada hari itu.
     */
    public function canOperatorCancel(): bool
    {
        return ! $this->isCancelled()
            && $this->booking->status === BookingStatus::Confirmed
            && $this->starts_on->toDateString() >= app(Settings::class)->today()
            && ! $this->booking->cancellationRequests()->where('status', ReviewStatus::Pending)
                ->where(fn (Builder $query) => $query->whereNull('booking_item_id')->orWhere('booking_item_id', $this->id))->exists();
    }

    public function guests(): HasMany
    {
        return $this->hasMany(BookingGuest::class);
    }
}
