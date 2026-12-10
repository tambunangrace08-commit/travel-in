<?php

namespace Tests\Feature;

use App\Enums\StatusPerjalanan;
use App\Models\Booking;
use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\PenumpangSudahDijemput;
use App\Notifications\PerjalananSelesai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_journey_status_is_always_a_safe_enum_for_legacy_values(): void
    {
        $booking = new Booking();
        $booking->setRawAttributes([
            'journey_status' => null,
            'status' => 'pending',
        ]);
        $this->assertSame(StatusPerjalanan::MenungguDriver, $booking->journey_status);

        $trip = new Trip();
        $trip->setRawAttributes(['status' => 'ongoing']);
        $booking->setRelation('trip', $trip);
        $booking->setRawAttributes([
            'journey_status' => 'legacy_confirmed',
            'status' => 'confirmed',
        ]);
        $this->assertSame(StatusPerjalanan::DriverMenujuLokasi, $booking->journey_status);

        $booking->setRawAttributes([
            'journey_status' => 'unknown_status',
            'status' => 'completed',
        ]);
        $this->assertSame(StatusPerjalanan::SudahDiantar, $booking->journey_status);
        $this->assertSame(StatusPerjalanan::class, (new Booking())->getCasts()['journey_status']);
    }

    public function test_new_bookings_receive_the_default_journey_status(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $booking = $this->booking($trip, $this->passenger());

        $this->assertSame(StatusPerjalanan::MenungguDriver, $booking->journey_status);
    }

    public function test_driver_dashboard_handles_an_invalid_legacy_journey_status(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $booking = $this->booking($trip, $this->passenger(), [
            'status' => 'accepted',
            'journey_status' => 'driver_menuju_lokasi',
        ]);
        DB::table('bookings')
            ->where('id', $booking->id)
            ->update(['journey_status' => 'legacy_confirmed']);

        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Driver menuju lokasi')
            ->assertSee('Sudah Dijemput');
    }

    public function test_driver_dashboard_shows_pickup_action_for_an_accepted_waiting_booking(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $booking = $this->booking($trip, $this->passenger(), [
            'status' => 'accepted',
            'journey_status' => 'menunggu_driver',
        ]);

        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Sudah Dijemput');
    }

    public function test_driver_can_pick_up_an_accepted_booking_still_waiting(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $passenger = $this->passenger();
        $booking = $this->booking($trip, $passenger, [
            'status' => 'accepted',
            'journey_status' => 'menunggu_driver',
        ]);

        $this->actingAs($profile->user)
            ->patch(route('driver.bookings.picked-up', $booking))
            ->assertRedirect(route('driver.dashboard'));

        $booking->refresh();
        $this->assertSame(StatusPerjalanan::SudahDijemput, $booking->journey_status);
        $this->assertNotNull($booking->driver_menuju_lokasi_at);
        $this->assertNotNull($booking->dijemput_at);
    }

    public function test_picking_up_from_waiting_starts_an_open_trip_first(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $booking = $this->booking($trip, $this->passenger(), [
            'status' => 'accepted',
            'journey_status' => 'menunggu_driver',
        ]);

        $this->actingAs($profile->user)
            ->patch(route('driver.bookings.picked-up', $booking))
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('ongoing', $trip->fresh()->status);
        $this->assertSame(StatusPerjalanan::SudahDijemput, $booking->fresh()->journey_status);
    }

    public function test_driver_advances_a_booking_in_order_and_notifies_the_passenger(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $passenger = $this->passenger();
        $booking = $this->booking($trip, $passenger, [
            'status' => 'accepted',
            'journey_status' => 'driver_menuju_lokasi',
            'driver_menuju_lokasi_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($profile->user)
            ->patchJson(route('driver.bookings.picked-up', $booking))
            ->assertOk()
            ->assertJsonPath('status', 'sudah_dijemput');

        $booking->refresh();
        $this->assertSame('accepted', $booking->status);
        $this->assertSame('sudah_dijemput', $booking->journey_status->value);
        $this->assertNotNull($booking->dijemput_at);
        Notification::assertSentTo($passenger, PenumpangSudahDijemput::class);

        $this->patch(route('driver.bookings.dropped-off', $booking))
            ->assertRedirect(route('driver.dashboard'));

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame('sudah_diantar', $booking->journey_status->value);
        $this->assertNotNull($booking->diantar_at);
        Notification::assertSentTo($passenger, PerjalananSelesai::class);

        $this->patch(route('driver.bookings.dropped-off', $booking))
            ->assertSessionHasErrors('booking');
        $this->assertSame('sudah_diantar', $booking->fresh()->journey_status->value);
    }

    public function test_driver_cannot_skip_a_stage_or_complete_the_trip_early(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $booking = $this->booking($trip, $this->passenger(), [
            'status' => 'accepted',
            'journey_status' => 'driver_menuju_lokasi',
        ]);

        $this->actingAs($profile->user)
            ->patch(route('driver.bookings.dropped-off', $booking))
            ->assertSessionHasErrors('booking');

        $this->patch(route('driver.trips.complete', $trip), ['confirm' => '1'])
            ->assertSessionHasErrors('trip');

        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertSame('driver_menuju_lokasi', $booking->fresh()->journey_status->value);
        $this->assertSame('ongoing', $trip->fresh()->status);
    }

    public function test_only_the_booking_passenger_can_read_journey_status(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $passenger = $this->passenger();
        $booking = $this->booking($trip, $passenger, [
            'status' => 'accepted',
            'journey_status' => 'driver_menuju_lokasi',
        ]);

        $this->actingAs($passenger)
            ->getJson(route('bookings.status', $booking))
            ->assertOk()
            ->assertJsonPath('booking_status', 'accepted')
            ->assertJsonPath('status', 'driver_menuju_lokasi')
            ->assertJsonPath('driver.name', $profile->user->name)
            ->assertJsonPath('origin', $trip->originCity->name)
            ->assertJsonPath('destination', $trip->destinationCity->name);

        $this->actingAs($this->passenger())
            ->getJson(route('bookings.status', $booking))
            ->assertForbidden();
    }

    private function approvedDriver(): DriverProfile
    {
        return DriverProfile::factory()->create([
            'status' => 'approved',
            'passenger_seats' => 4,
        ]);
    }

    private function passenger(): User
    {
        return User::factory()->create(['role' => 'passenger']);
    }

    private function trip(User $driver, array $overrides = []): Trip
    {
        $origin = City::factory()->create();
        $destination = City::factory()->create();

        return $driver->trips()->create(array_merge([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'departure_date' => today()->toDateString(),
            'open_at' => now()->subHour(),
            'price_per_seat' => 20000,
            'total_seats' => 4,
            'available_seats' => 3,
            'status' => 'open',
        ], $overrides));
    }

    private function booking(Trip $trip, User $passenger, array $overrides = []): Booking
    {
        return $trip->bookings()->create(array_merge([
            'passenger_id' => $passenger->id,
            'seats' => 1,
            'pickup_note' => 'Terminal',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.8,
            'pickup_address' => 'Alamat jemput uji',
            'total_price' => 20000,
            'status' => 'pending',
        ], $overrides));
    }
}
