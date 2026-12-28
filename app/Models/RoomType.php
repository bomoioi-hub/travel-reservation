<?php

namespace App\Models;

use App\Contracts\Bookable;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RoomType extends Model implements Bookable
{
    use HasFactory;

    protected $fillable = ['name', 'capacity', 'rooms_total', 'price_per_night', 'is_active'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'rooms_total' => 'integer',
            'price_per_night' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function isSellable(): bool
    {
        return $this->is_active && $this->hotel->isPublished();
    }

    public function period(?string $startsOn, ?string $endsOn): array
    {
        return [(string) $startsOn, (string) $endsOn];
    }

    /**
     * Malam tersibuk menentukan sisa kamar untuk seluruh masa inap.
     */
    public function availableUnits(string $startsOn, string $endsOn, bool $lock = false): int
    {
        $busiest = $this->nights($startsOn, $endsOn)
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->pluck('rooms_booked')
            ->max() ?? 0;

        return max(0, $this->rooms_total - $busiest);
    }

    public function reserve(int $quantity, string $startsOn, string $endsOn): void
    {
        $rows = [];

        for ($night = CarbonImmutable::parse($startsOn); $night->toDateString() < $endsOn; $night = $night->addDay()) {
            $rows[] = ['room_type_id' => $this->id, 'night' => $night->toDateString(), 'rooms_booked' => 0];
        }

        DB::table('room_nights')->insertOrIgnore($rows);
        $this->nights($startsOn, $endsOn)->increment('rooms_booked', $quantity);
    }

    public function release(int $quantity, string $startsOn, string $endsOn): void
    {
        $this->nights($startsOn, $endsOn)->decrement('rooms_booked', $quantity);
    }

    /**
     * Jumlah kamar terpesan pada malam tersibuk mulai hari ini; batas bawah saat rooms_total diubah.
     */
    public function busiestUpcomingNight(): int
    {
        return (int) DB::table('room_nights')
            ->where('room_type_id', $this->id)
            ->where('night', '>=', app(Settings::class)->today())
            ->max('rooms_booked');
    }

    public function priceFor(string $startsOn, string $endsOn): int
    {
        return $this->price_per_night * (int) CarbonImmutable::parse($startsOn)->diffInDays(CarbonImmutable::parse($endsOn));
    }

    public function bookingDescription(): string
    {
        return "{$this->hotel->name}, {$this->hotel->city}, kamar {$this->name}";
    }

    public function operatorId(): int
    {
        return $this->hotel->operator_id;
    }

    public function unitLabel(): string
    {
        return 'kamar';
    }

    /**
     * Malam check-out tidak dihitung menginap.
     */
    private function nights(string $startsOn, string $endsOn): Builder
    {
        return DB::table('room_nights')
            ->where('room_type_id', $this->id)
            ->where('night', '>=', $startsOn)
            ->where('night', '<', $endsOn);
    }
}
