<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TripSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_search_page_and_passenger_dashboard_show_the_search_form(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Tujuan driver, pilihan perjalanan Anda.');
        $this->get(route('trips.search'))->assertOk()->assertSee('Cari perjalanan antarkota');

        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->actingAs($passenger)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Penumpang')
            ->assertSee('Kota asal');
    }

    public function test_search_only_shows_open_trips_from_approved_active_drivers_with_enough_seats_and_exact_destination(): void
    {
        $origin = $this->city('Asal Uji', -5.0, 105.0);
        $destination = $this->city('Tujuan Uji', -3.0, 105.0);
        $otherDestination = $this->city('Tujuan Lain', -2.0, 105.0);

        $visible = $this->profile('Tampil Driver');
        $full = $this->profile('Penuh Driver');
        $pending = $this->profile('Pending Driver', ['status' => 'pending']);
        $suspended = $this->profile('Suspend Driver', [], ['is_suspended' => true]);
        $tooFewSeats = $this->profile('Kursi Driver');
        $wrongDestination = $this->profile('Salah Driver');

        $this->trip($visible, $origin, $destination);
        $this->trip($full, $origin, $destination, ['status' => 'full']);
        $this->trip($pending, $origin, $destination);
        $this->trip($suspended, $origin, $destination);
        $this->trip($tooFewSeats, $origin, $destination, ['available_seats' => 1]);
        $this->trip($wrongDestination, $origin, $otherDestination);

        $response = $this->get(route('trips.search', $this->filters($origin, $destination, ['seats' => 2])));

        $response->assertOk()->assertSee('Tampil');
        $response->assertDontSee('Penuh');
        $response->assertDontSee('Pending');
        $response->assertDontSee('Suspend');
        $response->assertDontSee('Kursi');
        $response->assertDontSee('Salah');
    }

    public function test_search_uses_haversine_radius_and_prioritizes_exact_origin_then_nearer_origins(): void
    {
        $origin = $this->city('Asal Radius', -5.0, 105.0);
        $nearby = $this->city('Kota Dekat', -4.7, 105.0);
        $outside = $this->city('Kota Jauh', -4.4, 105.0);
        $destination = $this->city('Tujuan Radius', -3.0, 105.0);

        $this->trip($this->profile('Terdekat Driver'), $nearby, $destination);
        $this->trip($this->profile('Luar Driver'), $outside, $destination);
        $this->trip($this->profile('Sama Driver'), $origin, $destination);

        $response = $this->get(route('trips.search', $this->filters($origin, $destination)));

        $response->assertOk()
            ->assertSeeInOrder(['Sama', 'Terdekat'])
            ->assertSee('Sama dengan kotamu')
            ->assertDontSee('Luar');
    }

    public function test_search_sorts_by_driver_location_distance_when_passenger_coordinates_are_provided(): void
    {
        $origin = $this->city('Asal Lokasi Driver', -5.0, 105.0);
        $destination = $this->city('Tujuan Lokasi Driver', -3.0, 105.0);
        $nearby = $this->profile('Dekat Driver');
        $farther = $this->profile('Jauh Driver');

        $this->trip($farther, $origin, $destination, [
            'driver_lat' => -5.08,
            'driver_lng' => 105.0,
            'driver_address' => 'Lokasi driver jauh',
        ]);
        $this->trip($nearby, $origin, $destination, [
            'driver_lat' => -5.01,
            'driver_lng' => 105.0,
            'driver_address' => 'Lokasi driver dekat',
        ]);

        $this->get(route('trips.search', [
            ...$this->filters($origin, $destination),
            'passenger_lat' => -5.0,
            'passenger_lng' => 105.0,
            'urut' => 'termurah',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Dekat', 'Jauh'])
            ->assertSee('Terdekat')
            ->assertSee('km dari lokasi Anda');
    }

    public function test_sort_options_work_and_invalid_option_uses_nearest_default(): void
    {
        $origin = $this->city('Asal Urut', -5.0, 105.0);
        $destination = $this->city('Tujuan Urut', -3.0, 105.0);

        $highFare = $this->profile('Mahal Driver', ['avg_rating' => 4.5, 'total_reviews' => 5]);
        $lowFare = $this->profile('Murah Driver', ['avg_rating' => 3.5, 'total_reviews' => 5]);
        $topRated = $this->profile('Rating Driver', ['avg_rating' => 4.9, 'total_reviews' => 8]);

        $this->trip($highFare, $origin, $destination, ['price_per_seat' => 40000, 'open_at' => Carbon::tomorrow(config('app.display_timezone'))->setTime(7, 0)->utc()]);
        $this->trip($lowFare, $origin, $destination, ['price_per_seat' => 20000, 'open_at' => Carbon::tomorrow(config('app.display_timezone'))->setTime(10, 0)->utc()]);
        $this->trip($topRated, $origin, $destination, ['price_per_seat' => 30000, 'open_at' => Carbon::tomorrow(config('app.display_timezone'))->setTime(9, 0)->utc()]);

        $base = $this->filters($origin, $destination);

        $this->get(route('trips.search', [...$base, 'urut' => 'termurah']))
            ->assertOk()
            ->assertSeeInOrder(['Murah', 'Rating', 'Mahal']);

        $this->get(route('trips.search', [...$base, 'urut' => 'rating']))
            ->assertOk()
            ->assertSeeInOrder(['Rating', 'Mahal', 'Murah']);

        $this->get(route('trips.search', [...$base, 'urut' => 'terbaru_dibuka']))
            ->assertOk()
            ->assertSeeInOrder(['Murah', 'Rating', 'Mahal']);

        $this->get(route('trips.search', [...$base, 'urut' => 'jam']))
            ->assertOk()
            ->assertSeeInOrder(['Rating', 'Mahal', 'Murah']);

        $this->get(route('trips.search', [...$base, 'urut' => 'ilegal']))
            ->assertOk()
            ->assertSeeInOrder(['Rating', 'Mahal', 'Murah']);
    }

    public function test_search_validation_rejects_same_cities_but_allows_past_open_dates(): void
    {
        $origin = $this->city('Asal Validasi', -5.0, 105.0);
        $destination = $this->city('Tujuan Validasi', -3.0, 105.0);

        $this->get(route('trips.search', $this->filters($origin, $origin)))
            ->assertRedirect()
            ->assertSessionHasErrors('destination_city_id');

        $this->get(route('trips.search', $this->filters($origin, $destination, [
            'departure_date' => Carbon::yesterday()->toDateString(),
        ])))
            ->assertOk()
            ->assertSee('Tidak ada perjalanan yang cocok pada tanggal ini');
    }

    public function test_search_defaults_to_one_seat_when_query_omits_seat_count(): void
    {
        $origin = $this->city('Asal Default Kursi', -5.0, 105.0);
        $destination = $this->city('Tujuan Default Kursi', -3.0, 105.0);
        $this->trip($this->profile('Satu Driver'), $origin, $destination, ['available_seats' => 1]);
        $filters = $this->filters($origin, $destination);
        unset($filters['seats']);

        $this->get(route('trips.search', $filters))
            ->assertOk()
            ->assertSee('Satu');
    }

    public function test_stale_trips_are_hidden_and_future_open_trips_are_visible_but_not_bookable(): void
    {
        $origin = $this->city('Asal Waktu Buka', -5.0, 105.0);
        $destination = $this->city('Tujuan Waktu Buka', -3.0, 105.0);
        $stale = $this->trip($this->profile('Basi Driver'), $origin, $destination, [
            'open_at' => now()->subHours(49),
        ]);
        $future = $this->trip($this->profile('Nanti Driver'), $origin, $destination, [
            'open_at' => now()->addHours(3),
        ]);

        $this->get(route('trips.search', $this->filters($origin, $destination, [
            'departure_date' => $future->departure_date->format('Y-m-d'),
        ])))
            ->assertOk()
            ->assertSee('Nanti')
            ->assertSee('Dibuka pukul')
            ->assertDontSee('Basi')
            ->assertDontSee('jam berangkat');

        $this->get(route('trips.show', $future))
            ->assertOk()
            ->assertSee('Dibuka pukul')
            ->assertSee('Pesanan belum dibuka.')
            ->assertDontSee('href="'.route('trips.bookings.create', $future).'"', false)
            ->assertDontSee('jam berangkat');

        $this->assertFalse(app(\App\Services\BookingService::class)->canBookTrip(
            User::factory()->create(['role' => 'passenger']),
            $future,
        ));

        $this->get(route('trips.search', $this->filters($origin, $destination, [
            'departure_date' => $stale->departure_date->format('Y-m-d'),
        ])))
            ->assertOk()
            ->assertDontSee('Driver Basi');
    }

    public function test_search_hides_trips_owned_by_the_logged_in_driver(): void
    {
        $origin = $this->city('Asal Driver', -5.0, 105.0);
        $destination = $this->city('Tujuan Driver', -3.0, 105.0);
        $owner = $this->profile('Pemilik Driver');
        $other = $this->profile('Lain Driver');

        $this->trip($owner, $origin, $destination);
        $this->trip($other, $origin, $destination);

        $this->actingAs($owner->user)
            ->get(route('trips.search', $this->filters($origin, $destination)))
            ->assertOk()
            ->assertSee('Lain')
            ->assertDontSee('Pemilik');
    }

    public function test_trip_detail_masks_plate_and_never_renders_private_driver_data(): void
    {
        $origin = $this->city('Asal Detail', -5.0, 105.0);
        $destination = $this->city('Tujuan Detail', -3.0, 105.0);
        $profile = $this->profile(
            'Rina NamaLengkap',
            [
                'license_plate' => 'BE 1234 XY',
                'license_number' => 'SIM-RAHASIA-123',
                'national_id' => 'KTP-RAHASIA-456',
                'emergency_contact_name' => 'KONTAK-RAHASIA',
                'emergency_contact_phone' => 'NOMOR-KONTAK-RAHASIA',
                'license_photo' => 'documents/SIM-RAHASIA-FOTO.jpg',
                'national_id_photo' => 'documents/KTP-RAHASIA-FOTO.jpg',
            ],
            ['email' => 'email-rahasia@travelin.test', 'phone' => 'NOMOR-DRIVER-RAHASIA'],
        );
        $trip = $this->trip($profile, $origin, $destination);

        $this->get(route('trips.show', $trip))
            ->assertOk()
            ->assertSee('BE 12** XY')
            ->assertSee('Rina')
            ->assertDontSee('NamaLengkap')
            ->assertDontSee('SIM-RAHASIA')
            ->assertDontSee('KTP-RAHASIA')
            ->assertDontSee('KONTAK-RAHASIA')
            ->assertDontSee('NOMOR-KONTAK-RAHASIA')
            ->assertDontSee('email-rahasia@travelin.test')
            ->assertDontSee('NOMOR-DRIVER-RAHASIA');
    }

    public function test_guest_is_sent_to_login_before_booking_then_returns_to_booking_confirmation(): void
    {
        $origin = $this->city('Asal Tamu', -5.0, 105.0);
        $destination = $this->city('Tujuan Tamu', -3.0, 105.0);
        $trip = $this->trip($this->profile('Driver Tamu'), $origin, $destination);
        $bookingUrl = route('trips.bookings.create', $trip);

        $this->get($bookingUrl)->assertRedirect(route('login'));
        $this->assertSame($bookingUrl, session('url.intended'));

        $passenger = User::factory()->create([
            'role' => 'passenger',
            'password' => 'password',
        ]);

        $this->post(route('login'), [
            'email' => $passenger->email,
            'password' => 'password',
        ])->assertRedirect($bookingUrl);

        $this->get($bookingUrl)->assertOk()->assertSee('Konfirmasi Pesanan');
        $this->get(route('trips.show', $trip))->assertOk();
    }

    public function test_trip_owner_sees_lifecycle_controls_and_full_trip_remains_viewable(): void
    {
        $origin = $this->city('Asal Nonaktif', -5.0, 105.0);
        $destination = $this->city('Tujuan Nonaktif', -3.0, 105.0);
        $profile = $this->profile('Driver Tombol');
        $openTrip = $this->trip($profile, $origin, $destination, ['open_at' => now()->subHour()]);

        $this->actingAs($profile->user)
            ->get(route('trips.show', $openTrip))
            ->assertOk()
            ->assertSee('Mulai Perjalanan')
            ->assertSee(route('driver.trips.start', $openTrip), false)
            ->assertDontSee('href="'.route('trips.bookings.create', $openTrip).'"', false);

        $fullTrip = $this->trip($profile, $origin, $destination, [
            'status' => 'full',
            'available_seats' => 0,
            'open_at' => now()->subHour(),
        ]);

        $this->get(route('trips.show', $fullTrip))
            ->assertOk()
            ->assertSee('Penuh')
        ->assertSee('Mulai Perjalanan')
            ->assertDontSee('href="'.route('trips.bookings.create', $fullTrip).'"', false);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('trips.show', $openTrip))
            ->assertOk()
            ->assertSee('Hanya akun penumpang yang dapat memesan')
            ->assertDontSee('href="'.route('trips.bookings.create', $openTrip).'"', false);

        $expiredTrip = $this->trip($profile, $origin, $destination, [
            'departure_date' => Carbon::yesterday()->toDateString(),
            'open_at' => now()->subHours(49),
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->actingAs($passenger)
            ->get(route('trips.show', $expiredTrip))
            ->assertOk()
            ->assertSee('Perjalanan ini tidak tersedia untuk dipesan.')
            ->assertSee('<button type="button" disabled', false);
    }

    public function test_no_results_suggest_nearby_available_dates(): void
    {
        $origin = $this->city('Asal Tanggal', -5.0, 105.0);
        $destination = $this->city('Tujuan Tanggal', -3.0, 105.0);
        $this->trip($this->profile('Driver Jadwal'), $origin, $destination, [
            'departure_date' => Carbon::tomorrow(config('app.display_timezone'))->addDays(3)->toDateString(),
            'open_at' => Carbon::tomorrow(config('app.display_timezone'))->addDays(3)->setTime(9, 0)->utc(),
        ]);

        $this->get(route('trips.search', $this->filters($origin, $destination)))
            ->assertOk()
            ->assertSee('Tidak ada perjalanan yang cocok pada tanggal ini')
            ->assertSee('1 perjalanan');
    }

    public function test_trip_detail_shows_only_five_recent_reviews_with_masked_passenger_names(): void
    {
        $origin = $this->city('Asal Ulasan', -5.0, 105.0);
        $destination = $this->city('Tujuan Ulasan', -3.0, 105.0);
        $profile = $this->profile('Driver Ulasan', ['total_reviews' => 6, 'avg_rating' => 4.5]);
        $trip = $this->trip($profile, $origin, $destination);

        for ($index = 1; $index <= 6; $index++) {
            $passenger = User::factory()->create([
                'name' => 'Penumpang'.$index.' Rahasia'.$index,
                'role' => 'passenger',
            ]);
            $booking = $trip->bookings()->create([
                'passenger_id' => $passenger->id,
                'seats' => 1,
                'pickup_note' => 'Titik jemput '.$index,
                'total_price' => $trip->price_per_seat,
                'status' => 'completed',
            ]);
            $createdAt = now()->subDays($index);

            Review::query()->create([
                'booking_id' => $booking->id,
                'trip_id' => $trip->id,
                'driver_id' => $profile->user_id,
                'passenger_id' => $passenger->id,
                'rating' => 5,
                'comment' => 'Komentar ulasan '.$index,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->get(route('trips.show', $trip))
            ->assertOk()
            ->assertSee('Penumpang1 R.')
            ->assertSee('Penumpang5 R.')
            ->assertDontSee('Penumpang6 R.')
            ->assertSee('Komentar ulasan 1')
            ->assertDontSee('Komentar ulasan 6');
    }

    public function test_search_paginates_filtered_results_and_preserves_query_string(): void
    {
        $origin = $this->city('Asal Halaman', -5.0, 105.0);
        $destination = $this->city('Tujuan Halaman', -3.0, 105.0);

        for ($index = 1; $index <= 12; $index++) {
            $profile = $this->profile(sprintf('Nama%02d Driver', $index));
            $this->trip($profile, $origin, $destination);
        }

        $this->get(route('trips.search', [...$this->filters($origin, $destination), 'page' => 2]))
            ->assertOk()
            ->assertSee('Nama11')
            ->assertSee('Nama12')
            ->assertDontSee('Nama01')
            ->assertSee('origin_city_id='.$origin->id, false)
            ->assertSee('urut=terdekat', false);
    }

    public function test_database_seeder_creates_demo_trips_for_nearby_lampung_origins(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('trips', 3);
        $this->assertDatabaseHas('trips', [
            'origin_city_id' => City::query()->where('name', 'Metro')->value('id'),
            'destination_city_id' => City::query()->where('name', 'Palembang')->value('id'),
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'passenger@travelin.test',
            'phone' => '081234567890',
            'role' => 'passenger',
        ]);
        $this->assertNotNull(Trip::query()->whereNotNull('driver_lat')->whereNotNull('driver_lng')->first());
        $this->assertTrue(Trip::query()->where('open_at', '>', now())->exists());
        $this->assertSame([1, 1, 1], Trip::query()
            ->whereIn('status', ['open', 'full', 'ongoing'])
            ->selectRaw('count(*) as trips_count')
            ->groupBy('driver_id')
            ->orderBy('driver_id')
            ->pluck('trips_count')
            ->all());
    }

    private function profile(string $name, array $profileAttributes = [], array $userAttributes = []): DriverProfile
    {
        $user = User::factory()->create(array_merge([
            'name' => $name,
            'role' => 'driver',
            'is_suspended' => false,
        ], $userAttributes));

        return DriverProfile::factory()->create(array_merge([
            'user_id' => $user->id,
            'status' => 'approved',
            'passenger_seats' => 4,
            'avg_rating' => 0,
            'total_reviews' => 0,
        ], $profileAttributes));
    }

    private function city(string $name, float $latitude, float $longitude): City
    {
        return City::factory()->create([
            'name' => $name,
            'province' => 'Provinsi Uji',
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    private function trip(DriverProfile $profile, City $origin, City $destination, array $attributes = []): Trip
    {
        return $profile->user->trips()->create(array_merge([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'driver_lat' => (float) $origin->latitude,
            'driver_lng' => (float) $origin->longitude,
            'driver_address' => $origin->name,
            'departure_date' => Carbon::tomorrow(config('app.display_timezone'))->toDateString(),
            'open_at' => Carbon::tomorrow(config('app.display_timezone'))->setTime(20, 0)->utc(),
            'price_per_seat' => 50000,
            'total_seats' => 4,
            'available_seats' => 4,
            'notes' => 'Catatan publik',
            'status' => 'open',
        ], $attributes));
    }

    private function filters(City $origin, City $destination, array $overrides = []): array
    {
        return array_merge([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'departure_date' => Carbon::tomorrow(config('app.display_timezone'))->toDateString(),
            'seats' => 1,
            'urut' => 'terdekat',
        ], $overrides);
    }
}
