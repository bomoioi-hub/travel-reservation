<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hotel>
 */
class HotelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_id' => User::factory()->role(RoleName::HotelOperator),
            'name' => 'Hotel '.fake()->lastName(),
            'city' => 'Medan',
            'address' => fake()->streetAddress(),
            'is_active' => true,
        ];
    }
}
