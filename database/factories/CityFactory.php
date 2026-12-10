<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'province' => fake()->randomElement(['Lampung', 'Sumatera Selatan', 'Jawa Barat', 'Jawa Tengah']),
            'latitude' => fake()->randomFloat(7, -8.5, -5.0),
            'longitude' => fake()->randomFloat(7, 104.0, 115.0),
        ];
    }
}
