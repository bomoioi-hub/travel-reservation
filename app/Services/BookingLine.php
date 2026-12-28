<?php

namespace App\Services;

use App\Contracts\Bookable;
use App\Models\Flight;
use App\Models\RoomType;
use App\Models\TourDeparture;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris keranjang beserta produknya.
 */
readonly class BookingLine
{
    /** @var array<string, class-string<Model&Bookable>> */
    public const TYPES = [
        'flight' => Flight::class,
        'room_type' => RoomType::class,
        'tour_departure' => TourDeparture::class,
    ];

    public function __construct(
        public string $type,
        public Model&Bookable $product,
        public int $quantity,
        public string $startsOn,
        public string $endsOn,
    ) {}

    /**
     * @param  array{type: string, id: int, quantity: int, starts_on: ?string, ends_on: ?string}  $data
     */
    public static function resolve(array $data, bool $lock = false): ?self
    {
        $query = self::TYPES[$data['type']]::query();
        $product = ($lock ? $query->lockForUpdate() : $query)->find($data['id']);

        return $product
            ? new self($data['type'], $product, $data['quantity'], ...$product->period($data['starts_on'], $data['ends_on']))
            : null;
    }

    public function key(): string
    {
        return $this->type === 'room_type'
            ? "{$this->type}-{$this->product->getKey()}-{$this->startsOn}-{$this->endsOn}"
            : "{$this->type}-{$this->product->getKey()}";
    }

    public function unitPrice(): int
    {
        return $this->product->priceFor($this->startsOn, $this->endsOn);
    }

    public function subtotal(): int
    {
        return $this->unitPrice() * $this->quantity;
    }

    /**
     * Alasan baris ini tidak dapat dipesan, atau null bila dapat.
     */
    public function problem(bool $lock = false): ?string
    {
        if (! $this->product->isSellable() || $this->startsOn < app(Settings::class)->today()) {
            return "{$this->product->bookingDescription()} sudah tidak dijual. Hapus dari keranjang untuk melanjutkan.";
        }

        $available = $this->product->availableUnits($this->startsOn, $this->endsOn, $lock);

        return $available < $this->quantity
            ? "{$this->product->bookingDescription()} hanya tersisa {$available} {$this->product->unitLabel()}."
            : null;
    }
}
