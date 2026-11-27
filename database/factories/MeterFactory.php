<?php

namespace Database\Factories;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meter>
 */
class MeterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'fuel' => Fuel::Electricity,
            'point_number' => fake()->numerify('#############'),
            'serial_number' => fake()->bothify('##?#######'),
            'is_export' => false,
        ];
    }

    public function gas(): static
    {
        return $this->state(fn () => [
            'fuel' => Fuel::Gas,
            'point_number' => fake()->numerify('##########'),
            'serial_number' => fake()->bothify('?#?########'),
        ]);
    }
}
