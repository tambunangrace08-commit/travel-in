<?php

namespace Database\Factories;

use App\Models\DriverProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverProfile>
 */
class DriverProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'driver']),
            'vehicle_type' => fake()->randomElement(['Toyota Avanza', 'Honda Mobilio', 'Suzuki Ertiga']),
            'vehicle_model' => fake()->randomElement(['G', 'E', 'GL']),
            'vehicle_year' => fake()->numberBetween(2015, 2025),
            'vehicle_color' => fake()->safeColorName(),
            'license_plate' => strtoupper(fake()->unique()->bothify('?? #### ??')),
            'passenger_seats' => fake()->numberBetween(3, 7),
            'car_photos' => ['cars/demo-mobil.jpg'],
            'driver_photo' => 'drivers/demo-driver.jpg',
            'license_number' => strtoupper(fake()->bothify('SIM-########')),
            'license_photo' => 'documents/demo-sim.jpg',
            'national_id' => null,
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->numerify('081#########'),
            'status' => 'pending',
            'rejection_reason' => null,
            'avg_rating' => 0,
            'total_reviews' => 0,
            'auto_accept' => false,
        ];
    }
}
