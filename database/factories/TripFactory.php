<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $seats = fake()->numberBetween(2, 7);

        return [
            'driver_id' => User::factory()->state(['role' => 'driver']),
            'origin_city_id' => City::factory(),
            'destination_city_id' => City::factory(),
            'departure_date' => now()->toDateString(),
            'open_at' => Carbon::now()->subMinutes(fake()->numberBetween(0, 60)),
            'price_per_seat' => fake()->numberBetween(50000, 500000),
            'total_seats' => $seats,
            'available_seats' => $seats,
            'notes' => fake()->optional()->sentence(),
            'status' => 'open',
        ];
    }
}
