<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripCancelledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DriverTripTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_driver_can_create_trip_with_seats_available(): void
    {
        $profile = $this->approvedDriver();
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertRedirect(route('driver.dashboard'));

        $trip = Trip::firstOrFail();
        $this->assertSame($profile->user_id, $trip->driver_id);
        $this->assertSame(4, $trip->total_seats);
        $this->assertSame(4, $trip->available_seats);
        $this->assertSame('open', $trip->status);
        $expectedOpenAt = Carbon::createFromFormat(
            'Y-m-d\TH:i',
            $data['open_at'],
            config('app.display_timezone'),
        )->utc();
        $this->assertSame($expectedOpenAt->format('Y-m-d H:i'), $trip->open_at->format('Y-m-d H:i'));

        $this->get(route('driver.dashboard'))->assertOk()->assertSee('Perjalanan Saya');
    }

    public function test_trip_rejects_same_origin_and_destination(): void
    {
        $profile = $this->approvedDriver();
        $city = City::factory()->create();
        $data = $this->tripData($city, $city);

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('destination_city_id');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_trip_requires_a_driver_pickup_location(): void
    {
        $profile = $this->approvedDriver();
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);
        unset($data['driver_lat']);

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('driver_lat', 'Pilih lokasi penjemputan di peta');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_trip_rejects_open_at_more_than_five_minutes_in_the_past(): void
    {
        $profile = $this->approvedDriver();
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);
        $data['open_at'] = now(config('app.display_timezone'))->subMinutes(6)->format('Y-m-d\TH:i');

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('open_at');
    }

    public function test_trip_rejects_open_at_more_than_seven_days_ahead(): void
    {
        $profile = $this->approvedDriver();
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);
        $data['open_at'] = now(config('app.display_timezone'))->addDays(8)->format('Y-m-d\TH:i');

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('open_at');
    }

    public function test_trip_rejects_seats_above_vehicle_capacity(): void
    {
        $profile = $this->approvedDriver(4);
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);
        $data['total_seats'] = 5;

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('total_seats');
    }

    public function test_driver_cannot_create_a_second_active_trip(): void
    {
        $profile = $this->approvedDriver();
        $cities = [City::factory()->create(), City::factory()->create()];
        $data = $this->tripData($cities[0], $cities[1]);
        $profile->user->trips()->create([
            'origin_city_id' => $cities[0]->id,
            'destination_city_id' => $cities[1]->id,
            'departure_date' => Carbon::parse($data['open_at'], config('app.display_timezone'))->toDateString(),
            'open_at' => Carbon::createFromFormat('Y-m-d\TH:i', $data['open_at'], config('app.display_timezone'))->utc(),
            'price_per_seat' => 10000,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => 'full',
        ]);

        $this->actingAs($profile->user)
            ->post(route('driver.trips.store'), $data)
            ->assertSessionHasErrors('trip');

        $this->assertDatabaseCount('trips', 1);
    }

    public function test_active_bookings_lock_trip_details_but_allow_notes(): void
    {
        $profile = $this->approvedDriver(5);
        $trip = $this->createTrip($profile->user);
        $cities = [City::factory()->create(), City::factory()->create()];
        $this->createBooking($trip, 'pending');
        $this->createBooking($trip, 'accepted');

        $this->actingAs($profile->user)
            ->get(route('driver.trips.edit', $trip))
            ->assertOk()
            ->assertSee('Dikunci karena sudah ada penumpang yang memesan')
            ->assertSee('name="origin_city_id"', false)
            ->assertSee('name="total_seats"', false)
            ->assertSee('name="open_at"', false)
            ->assertSee('name="notes"', false)
            ->assertSee('disabled', false);

        $changes = [
            'origin_city_id' => $cities[0]->id,
            'destination_city_id' => $cities[1]->id,
            'open_at' => $trip->open_at->copy()->timezone(config('app.display_timezone'))->addDay()->format('Y-m-d\TH:i'),
            'price_per_seat' => 26000,
            'total_seats' => 3,
        ];

        foreach ($changes as $field => $value) {
            $this->actingAs($profile->user)
                ->put(route('driver.trips.update', $trip), [$field => $value])
                ->assertSessionHasErrors($field);
        }

        $this->put(route('driver.trips.update', $trip), ['notes' => 'Titik jemput mudah ditemukan.'])
            ->assertRedirect(route('driver.dashboard'));

        $trip->refresh();
        $this->assertSame('Titik jemput mudah ditemukan.', $trip->notes);
        $this->assertSame(10000.0, (float) $trip->price_per_seat);
        $this->assertSame(4, $trip->total_seats);
    }

    public function test_trip_without_active_bookings_can_be_fully_edited_and_seats_resync(): void
    {
        $profile = $this->approvedDriver(5);
        $trip = $this->createTrip($profile->user);
        $cities = [City::factory()->create(), City::factory()->create()];
        $newOpenAt = now(config('app.display_timezone'))->addDays(3)->startOfMinute();

        $this->actingAs($profile->user)
            ->put(route('driver.trips.update', $trip), [
                'origin_city_id' => $cities[0]->id,
                'destination_city_id' => $cities[1]->id,
                'open_at' => $newOpenAt->format('Y-m-d\TH:i'),
                'price_per_seat' => 25000,
                'total_seats' => 2,
                'notes' => 'Catatan terbaru',
            ])
            ->assertRedirect(route('driver.dashboard'));

        $trip->refresh();
        $this->assertSame($cities[0]->id, $trip->origin_city_id);
        $this->assertSame($cities[1]->id, $trip->destination_city_id);
        $this->assertSame($newOpenAt->copy()->utc()->format('Y-m-d H:i'), $trip->open_at->format('Y-m-d H:i'));
        $this->assertSame($newOpenAt->toDateString(), $trip->departure_date->format('Y-m-d'));
        $this->assertSame(2, $trip->total_seats);
        $this->assertSame(2, $trip->available_seats);
        $this->assertSame('Catatan terbaru', $trip->notes);
    }

    public function test_ongoing_completed_and_cancelled_trips_cannot_be_edited(): void
    {
        $profile = $this->approvedDriver();

        foreach (['ongoing', 'completed', 'cancelled'] as $status) {
            $trip = $this->createTrip($profile->user, ['status' => $status]);

            $this->actingAs($profile->user)
                ->put(route('driver.trips.update', $trip), ['notes' => 'Tidak boleh diubah'])
                ->assertForbidden();
        }
    }

    public function test_driver_cannot_edit_or_cancel_another_drivers_trip(): void
    {
        $ownerProfile = $this->approvedDriver();
        $otherProfile = $this->approvedDriver();
        $trip = $this->createTrip($ownerProfile->user);

        $this->actingAs($otherProfile->user)
            ->put(route('driver.trips.update', $trip), ['notes' => 'Tidak berwenang'])
            ->assertForbidden();
        $this->patch(route('driver.trips.cancel', $trip))->assertForbidden();

        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'open']);
    }

    public function test_cancelling_trip_cancels_active_bookings_and_notifies_passengers(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->createTrip($profile->user);
        $pending = $this->createBooking($trip, 'pending');
        $accepted = $this->createBooking($trip, 'accepted');
        $rejected = $this->createBooking($trip, 'rejected');

        $this->actingAs($profile->user)
            ->patch(route('driver.trips.cancel', $trip))
            ->assertRedirect(route('driver.dashboard'));

        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'available_seats' => $trip->total_seats]);
        $this->assertDatabaseHas('bookings', ['id' => $pending->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('bookings', ['id' => $accepted->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('bookings', ['id' => $rejected->id, 'status' => 'rejected']);

        foreach ([$pending, $accepted] as $booking) {
            $notification = $booking->passenger->notifications()->firstOrFail();
            $this->assertSame(TripCancelledNotification::class, $notification->type);
            $this->assertSame('Perjalanan dibatalkan oleh driver', $notification->data['message']);
        }
    }

    public function test_auto_accept_toggle_is_saved(): void
    {
        $profile = $this->approvedDriver();

        $this->actingAs($profile->user)
            ->patch(route('driver.auto-accept'), ['auto_accept' => '1'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'auto_accept' => true,
        ]);

        $this->patch(route('driver.auto-accept'), ['auto_accept' => '0']);
        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'auto_accept' => false,
        ]);
    }

    public function test_passenger_and_pending_driver_cannot_access_trip_routes(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $pendingProfile = DriverProfile::factory()->create(['status' => 'pending']);

        $this->actingAs($passenger)
            ->get(route('driver.trips.create'))
            ->assertForbidden();

        $this->actingAs($pendingProfile->user)
            ->get(route('driver.trips.create'))
            ->assertRedirect(route('driver.status'));
    }

    private function approvedDriver(int $seats = 4): DriverProfile
    {
        return DriverProfile::factory()->create([
            'status' => 'approved',
            'passenger_seats' => $seats,
        ]);
    }

    private function tripData(City $origin, City $destination): array
    {
        return [
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'driver_lat' => (float) $origin->latitude,
            'driver_lng' => (float) $origin->longitude,
            'driver_address' => $origin->name,
            'open_at' => now(config('app.display_timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'price_per_seat' => 10000,
            'total_seats' => 4,
            'notes' => 'Titik jemput di depan stasiun.',
        ];
    }

    private function createTrip(User $driver, array $overrides = []): Trip
    {
        $origin = City::factory()->create();
        $destination = City::factory()->create();

        return $driver->trips()->create(array_merge([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'driver_lat' => (float) $origin->latitude,
            'driver_lng' => (float) $origin->longitude,
            'driver_address' => $origin->name,
            'departure_date' => now()->addDays(2)->toDateString(),
            'open_at' => now()->addDays(2)->setTime(20, 0),
            'price_per_seat' => 10000,
            'total_seats' => 4,
            'available_seats' => 4,
            'notes' => 'Catatan awal',
            'status' => 'open',
        ], $overrides));
    }

    private function createBooking(Trip $trip, string $status): Booking
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        return $trip->bookings()->create([
            'passenger_id' => $passenger->id,
            'seats' => 1,
            'pickup_note' => 'Depan stasiun',
            'total_price' => $trip->price_per_seat,
            'status' => $status,
        ]);
    }
}
