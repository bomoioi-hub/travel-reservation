<?php

namespace Database\Factories;

use App\Models\TourDeparture;
use App\Models\TourPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourDeparture>
 */
class TourDepartureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_package_id' => TourPackage::factory(),
            'departs_on' => now()->addDays(20)->toDateString(),
            'price' => 900_000,
            'quota' => 12,
            'is_active' => true,
        ];
    }
}
