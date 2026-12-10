<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'passenger_id' => User::factory()->state(['role' => 'passenger']),
            'seats' => 1,
            'pickup_note' => fake()->streetAddress(),
            'pickup_lat' => -6.175392,
            'pickup_lng' => 106.827153,
            'pickup_address' => fake()->streetAddress(),
            'total_price' => fake()->numberBetween(50000, 500000),
            'status' => 'pending',
            'responded_at' => null,
        ];
    }
}
