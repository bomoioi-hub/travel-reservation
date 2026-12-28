<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPackage>
 */
class TourPackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_id' => User::factory()->role(RoleName::TourOperator),
            'name' => 'Tur '.fake()->lastName(),
            'destination' => 'Danau Toba',
            'duration_days' => 3,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
