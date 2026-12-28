<?php

namespace App\Models;

use App\Contracts\Bookable;
use App\Models\Concerns\BelongsToOperator;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flight extends Model implements Bookable
{
    use BelongsToOperator, HasFactory;

    protected $fillable = [
        'operator_id', 'airline', 'flight_number', 'origin', 'destination',
        'departs_at', 'arrives_at', 'price', 'seats_total', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'departs_at' => 'immutable_datetime',
            'arrives_at' => 'immutable_datetime',
            'price' => 'integer',
            'seats_total' => 'integer',
            'seats_booked' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isSellable(): bool
    {
        return $this->isPublished() && $this->departs_at->isFuture();
    }

    public function period(?string $startsOn, ?string $endsOn): array
    {
        $timezone = app(Settings::class)->timezone();

        return [
            $this->departs_at->setTimezone($timezone)->toDateString(),
            $this->arrives_at->setTimezone($timezone)->toDateString(),
        ];
    }

    public function availableUnits(string $startsOn, string $endsOn, bool $lock = false): int
    {
        return max(0, $this->seats_total - $this->seats_booked);
    }

    public function reserve(int $quantity, string $startsOn, string $endsOn): void
    {
        $this->increment('seats_booked', $quantity);
    }

    public function release(int $quantity, string $startsOn, string $endsOn): void
    {
        $this->decrement('seats_booked', $quantity);
    }

    public function priceFor(string $startsOn, string $endsOn): int
    {
        return $this->price;
    }

    public function bookingDescription(): string
    {
        $time = app(Settings::class)->formatDateTime($this->departs_at);

        return "{$this->airline} {$this->flight_number}, {$this->origin} ke {$this->destination}, {$time}";
    }

    public function operatorId(): int
    {
        return $this->operator_id;
    }

    public function unitLabel(): string
    {
        return 'kursi';
    }
}
