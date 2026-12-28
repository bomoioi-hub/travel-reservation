<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Flight>
 */
class FlightFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_id' => User::factory()->role(RoleName::FlightOperator),
            'airline' => 'Nusantara Air',
            'flight_number' => 'NA '.fake()->numberBetween(100, 999),
            'origin' => 'Medan',
            'destination' => 'Jakarta',
            'departs_at' => now()->addDays(10),
            'arrives_at' => now()->addDays(10)->addHours(2),
            'price' => 1_200_000,
            'seats_total' => 10,
            'is_active' => true,
        ];
    }
}
