<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CitySeeder::class);

        User::updateOrCreate(['email' => 'admin@travelin.test'], [
            'name' => 'Admin Travelin',
            'role' => 'admin',
            'phone' => '080000000001',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        User::updateOrCreate(['email' => 'passenger@travelin.test'], [
            'name' => 'Penumpang Demo',
            'role' => 'passenger',
            'phone' => '081234567890',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        $drivers = [
            ['name' => 'Budi Santoso', 'email' => 'driver1@travelin.test', 'phone' => '080000000101', 'plate' => 'BE 1234 AB', 'vehicle' => 'Toyota Avanza'],
            ['name' => 'Siti Rahma', 'email' => 'driver2@travelin.test', 'phone' => '080000000102', 'plate' => 'BE 2345 CD', 'vehicle' => 'Mitsubishi Xpander'],
            ['name' => 'Andi Wijaya', 'email' => 'driver3@travelin.test', 'phone' => '080000000103', 'plate' => 'BG 3456 EF', 'vehicle' => 'Suzuki Ertiga'],
        ];

        foreach ($drivers as $index => $driver) {
            $user = User::updateOrCreate(['email' => $driver['email']], [
                'name' => $driver['name'],
                'role' => 'driver',
                'phone' => $driver['phone'],
                'last_lat' => -5.4292 + ($index * 0.002),
                'last_lng' => 105.2610 + ($index * 0.002),
                'last_address' => 'Bandar Lampung, Lampung',
                'location_updated_at' => now(),
                'email_verified_at' => now(),
                'password' => 'password',
            ]);

            DriverProfile::updateOrCreate(['user_id' => $user->id], [
                'vehicle_type' => $driver['vehicle'],
                'vehicle_model' => 'Demo',
                'vehicle_year' => 2022,
                'vehicle_color' => 'Putih',
                'license_plate' => $driver['plate'],
                'passenger_seats' => 4,
                'car_photos' => ['cars/demo-'.($index + 1).'.jpg'],
                'driver_photo' => 'drivers/demo-'.($index + 1).'.jpg',
                'license_number' => 'SIM-DEMO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'license_photo' => 'documents/demo-sim-'.($index + 1).'.jpg',
                'national_id' => null,
                'emergency_contact_name' => 'Kontak Darurat Demo',
                'emergency_contact_phone' => '080000000201',
                'status' => 'approved',
                'rejection_reason' => null,
                'avg_rating' => 0,
                'total_reviews' => 0,
                'auto_accept' => false,
            ]);
        }

        $cities = City::query()
            ->whereIn('name', ['Bandar Lampung', 'Metro', 'Terbanggi Besar', 'Palembang', 'Jakarta'])
            ->get()
            ->keyBy('name');

        $demoTrips = [
            ['driver1@travelin.test', 'Bandar Lampung', 'Palembang', 0, 150000],
            ['driver2@travelin.test', 'Metro', 'Palembang', 2, 140000],
            ['driver3@travelin.test', 'Terbanggi Besar', 'Jakarta', 4, 225000],
        ];
        $demoDriverIds = User::query()
            ->whereIn('email', array_column($demoTrips, 0))
            ->pluck('id');
        Trip::query()
            ->whereIn('driver_id', $demoDriverIds)
            ->where('notes', 'Perjalanan demo Travelin.')
            ->whereIn('status', ['open', 'full', 'ongoing'])
            ->update(['status' => 'cancelled']);

        foreach ($demoTrips as [$email, $originName, $destinationName, $hoursAhead, $price]) {
            $driver = User::query()->where('email', $email)->firstOrFail();
            $origin = $cities->get($originName);
            $destination = $cities->get($destinationName);

            if (! $origin || ! $destination) {
                throw new RuntimeException('Kota demo untuk seeder perjalanan tidak ditemukan.');
            }

            $openAt = now()->startOfHour()->addHours($hoursAhead);

            Trip::updateOrCreate([
                'driver_id' => $driver->id,
                'origin_city_id' => $origin->id,
                'destination_city_id' => $destination->id,
            ], [
                'open_at' => $openAt,
                'departure_date' => $openAt->toDateString(),
                'driver_lat' => (float) $origin->latitude,
                'driver_lng' => (float) $origin->longitude,
                'driver_address' => $origin->name.', '.$origin->province,
                'price_per_seat' => $price,
                'total_seats' => 4,
                'available_seats' => 4,
                'notes' => 'Perjalanan demo Travelin.',
                'status' => 'open',
            ]);
        }
    }
}
