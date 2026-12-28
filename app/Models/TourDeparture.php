<?php

namespace App\Models;

use App\Contracts\Bookable;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourDeparture extends Model implements Bookable
{
    use HasFactory;

    protected $fillable = ['departs_on', 'price', 'quota', 'is_active'];

    protected function casts(): array
    {
        return [
            'departs_on' => 'immutable_date',
            'price' => 'integer',
            'quota' => 'integer',
            'quota_booked' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    /**
     * Pemesanan ditutup sejak hari keberangkatan.
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('is_active', true)->whereDate('departs_on', '>', app(Settings::class)->today());
    }

    public function isSellable(): bool
    {
        return $this->is_active
            && $this->package->isPublished()
            && $this->departs_on->toDateString() > app(Settings::class)->today();
    }

    public function period(?string $startsOn, ?string $endsOn): array
    {
        return [
            $this->departs_on->toDateString(),
            $this->departs_on->addDays($this->package->duration_days - 1)->toDateString(),
        ];
    }

    public function availableUnits(string $startsOn, string $endsOn, bool $lock = false): int
    {
        return max(0, $this->quota - $this->quota_booked);
    }

    public function reserve(int $quantity, string $startsOn, string $endsOn): void
    {
        $this->increment('quota_booked', $quantity);
    }

    public function release(int $quantity, string $startsOn, string $endsOn): void
    {
        $this->decrement('quota_booked', $quantity);
    }

    public function priceFor(string $startsOn, string $endsOn): int
    {
        return $this->price;
    }

    public function bookingDescription(): string
    {
        return "{$this->package->name}, {$this->package->destination}, {$this->package->duration_days} hari";
    }

    public function operatorId(): int
    {
        return $this->package->operator_id;
    }

    public function unitLabel(): string
    {
        return 'peserta';
    }
}
