<?php

namespace App\Enums;

enum RoleName: string
{
    case Owner = 'owner';
    case FlightOperator = 'flight_operator';
    case HotelOperator = 'hotel_operator';
    case TourOperator = 'tour_operator';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::FlightOperator => 'Operator Penerbangan',
            self::HotelOperator => 'Operator Hotel',
            self::TourOperator => 'Operator Tur',
            self::Customer => 'Customer',
        };
    }

    public function isOperator(): bool
    {
        return in_array($this, self::operators(), true);
    }

    /**
     * @return list<self>
     */
    public static function operators(): array
    {
        return [self::FlightOperator, self::HotelOperator, self::TourOperator];
    }
}
