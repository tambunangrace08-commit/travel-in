<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\BookingAcceptedNotification;
use App\Notifications\BookingCancelledByPassengerNotification;
use App\Notifications\BookingCreatedNotification;
use App\Notifications\BookingRejectedNotification;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_wib_open_at_is_compared_to_the_current_time_as_utc(): void
    {
        $profile = $this->approvedDriver();
        $openAt = Carbon::today(config('app.display_timezone'))
            ->setTime(11, 22)
            ->utc();
        $trip = $this->trip($profile->user, ['open_at' => $openAt]);
        $passenger = $this->passenger();
        $bookingService = app(BookingService::class);

        try {
            $this->travelTo(Carbon::today(config('app.display_timezone'))->setTime(11, 30)->utc());
            $this->assertTrue($bookingService->canBookTrip($passenger, $trip));
            $this->get(route('trips.show', $trip))
                ->assertOk()
                ->assertSee(route('trips.bookings.create', $trip), false)
                ->assertDontSee('Pesanan belum dibuka.');

            $this->travelTo(Carbon::today(config('app.display_timezone'))->setTime(11, 0)->utc());
            $this->assertFalse($bookingService->canBookTrip($passenger, $trip));
            $this->get(route('trips.show', $trip))
                ->assertOk()
                ->assertDontSee('href="'.route('trips.bookings.create', $trip).'"', false)
                ->assertSee('Pesanan belum dibuka.');
        } finally {
            $this->travelBack();
        }
    }

    public function test_booking_holds_seats_calculates_price_and_notifies_driver(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['total_seats' => 4, 'available_seats' => 4]);
        $passenger = $this->passenger('Budi Santoso');

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), [
                ...$this->bookingData(1, $trip),
                'notes' => 'Saya membawa koper.',
                'total_price' => 1,
            ])
            ->assertRedirect(route('bookings.index'));

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertSame(3, $trip->fresh()->available_seats);
        $this->assertSame('20000.00', $booking->total_price);
        $this->assertSame('Saya membawa koper.', $booking->notes);
        Notification::assertSentTo($profile->user, BookingCreatedNotification::class);
    }

    public function test_booking_can_be_created_without_optional_notes(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $data = $this->bookingData(1, $trip);
        unset($data['pickup_note']);

        $this->actingAs($this->passenger())
            ->post(route('trips.bookings.store', $trip), $data)
            ->assertRedirect(route('bookings.index'));

        $booking = Booking::query()->firstOrFail();
        $this->assertNull($booking->pickup_note);
        $this->assertNull($booking->notes);
        $this->assertNull($booking->responded_at);
    }

    public function test_auto_accept_immediately_accepts_and_holds_seats(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver(['auto_accept' => true]);
        $trip = $this->trip($profile->user, ['total_seats' => 4, 'available_seats' => 4]);
        $passenger = $this->passenger();

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), $this->bookingData(2, $trip))
            ->assertRedirect(route('bookings.index'));

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('accepted', $booking->status);
        $this->assertNotNull($booking->responded_at);
        $this->assertSame(2, $trip->fresh()->available_seats);
        Notification::assertSentTo($profile->user, BookingCreatedNotification::class);
        Notification::assertSentTo($passenger, BookingAcceptedNotification::class);
    }

    public function test_booking_last_seats_marks_trip_full_and_insufficient_seats_do_not_go_negative(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['total_seats' => 2, 'available_seats' => 2]);
        $passenger = $this->passenger();

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), $this->bookingData(2, $trip))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame('full', $trip->fresh()->status);
        $this->assertSame(0, $trip->fresh()->available_seats);
        $this->get(route('trips.search', [
            'origin_city_id' => $trip->origin_city_id,
            'destination_city_id' => $trip->destination_city_id,
            'departure_date' => $trip->departure_date->format('Y-m-d'),
            'seats' => 1,
        ]))
            ->assertOk()
            ->assertDontSee($profile->user->first_name);

        $this->actingAs($this->passenger())
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertSessionHasErrors(['seats' => 'Kursi tersisa tinggal 0.']);

        $this->assertSame(0, $trip->fresh()->available_seats);
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_sequential_competing_requests_for_last_seat_allow_only_one_booking(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['total_seats' => 1, 'available_seats' => 1]);

        $this->actingAs($this->passenger())
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertRedirect(route('bookings.index'));

        $this->actingAs($this->passenger())
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertSessionHasErrors('seats');

        $this->assertSame(1, Booking::query()->count());
        $this->assertSame(0, $trip->fresh()->available_seats);
    }

    public function test_passenger_cannot_make_two_active_bookings_for_one_trip(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $passenger = $this->passenger();

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertRedirect(route('bookings.index'));
        $this->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertSessionHasErrors('booking');

        $this->assertSame(3, $trip->fresh()->available_seats);
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_passenger_cannot_book_a_trip_owned_by_the_same_account(): void
    {
        $passenger = $this->passenger('Pemilik Akun');
        DriverProfile::factory()->create([
            'user_id' => $passenger->id,
            'status' => 'approved',
        ]);
        $trip = $this->trip($passenger);

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertForbidden();

        $this->assertSame(4, $trip->fresh()->available_seats);
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_only_passengers_can_create_bookings_and_unavailable_trips_are_rejected(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);

        $this->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertRedirect(route('login'));
        $this->actingAs($profile->user)
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('trips.bookings.store', $trip), $this->bookingData(1, $trip))
            ->assertForbidden();

        $passenger = $this->passenger();
        foreach ([
            ['status' => 'cancelled'],
            ['status' => 'full', 'available_seats' => 0],
            ['open_at' => now()->subHours(49)],
        ] as $overrides) {
            $unavailable = $this->trip($profile->user, $overrides);
            $this->actingAs($passenger)
                ->post(route('trips.bookings.store', $unavailable), $this->bookingData(1, $unavailable))
                ->assertSessionHasErrors('seats');
        }
    }

    public function test_driver_can_accept_pending_booking_without_changing_held_seats(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['available_seats' => 3]);
        $booking = $this->booking($trip, $this->passenger(), 'pending');

        $this->actingAs($profile->user)
            ->patch(route('driver.bookings.accept', $booking))
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->responded_at);
        $this->assertSame(3, $trip->fresh()->available_seats);
        Notification::assertSentTo($booking->passenger, BookingAcceptedNotification::class);

        $this->patch(route('driver.bookings.accept', $booking))
            ->assertSessionHasErrors('booking', 'Pesanan sudah diproses.');
        $this->assertSame(3, $trip->fresh()->available_seats);
    }

    public function test_driver_rejection_restores_seats_and_reopens_a_full_trip_once(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'full', 'available_seats' => 0]);
        $booking = $this->booking($trip, $this->passenger(), 'pending', ['seats' => 2]);

        $this->actingAs($profile->user)
            ->patch(route('driver.bookings.reject', $booking), ['reason' => 'Jadwal tidak cocok.'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertSame('open', $trip->fresh()->status);
        $this->assertSame(2, $trip->fresh()->available_seats);
        Notification::assertSentTo($booking->passenger, BookingRejectedNotification::class);

        $this->patch(route('driver.bookings.reject', $booking))
            ->assertSessionHasErrors('booking', 'Pesanan sudah diproses.');
        $this->assertSame(2, $trip->fresh()->available_seats);
    }

    public function test_other_driver_cannot_accept_or_reject_a_booking(): void
    {
        $owner = $this->approvedDriver();
        $other = $this->approvedDriver();
        $trip = $this->trip($owner->user, ['available_seats' => 3]);
        $booking = $this->booking($trip, $this->passenger(), 'pending');

        $this->actingAs($other->user)
            ->patch(route('driver.bookings.accept', $booking))
            ->assertForbidden();
        $this->patch(route('driver.bookings.reject', $booking))
            ->assertForbidden();

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertSame(3, $trip->fresh()->available_seats);
    }

    public function test_passenger_can_cancel_active_booking_and_other_passengers_cannot(): void
    {
        Notification::fake();
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['available_seats' => 3]);
        $passenger = $this->passenger();
        $booking = $this->booking($trip, $passenger, 'accepted');

        $this->actingAs($this->passenger())
            ->patch(route('bookings.cancel', $booking))
            ->assertForbidden();

        $this->actingAs($passenger)
            ->patch(route('bookings.cancel', $booking))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(4, $trip->fresh()->available_seats);
        Notification::assertSentTo($profile->user, BookingCancelledByPassengerNotification::class);
    }

    public function test_passenger_cannot_cancel_booking_after_trip_started(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing', 'available_seats' => 3]);
        $booking = $this->booking($trip, $this->passenger(), 'accepted');

        $this->actingAs($booking->passenger)
            ->patch(route('bookings.cancel', $booking))
            ->assertSessionHasErrors('booking');

        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertSame(3, $trip->fresh()->available_seats);
    }

    public function test_contacts_are_not_visible_before_acceptance_and_visible_to_booking_parties_afterwards(): void
    {
        $profile = $this->approvedDriver();
        $profile->user->update(['name' => 'Dimas Pratama', 'phone' => '08123456789']);
        $trip = $this->trip($profile->user, ['available_seats' => 3]);
        $passenger = $this->passenger('Sari Utami', ['phone' => '08222222222']);
        $pending = $this->booking($trip, $passenger, 'pending');

        $this->actingAs($passenger)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee('08123456789')
            ->assertSee('Dimas')
            ->assertDontSee('Dimas Pratama');
        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertDontSee('08222222222')
            ->assertSee('Sari')
            ->assertDontSee('Sari Utami')
            ->assertSee('Alamat jemput uji')
            ->assertSee('Depan stasiun')
            ->assertSee('106.8')
            ->assertSee('Nomor telepon tampil setelah Anda menerima pesanan')
            ->assertSee('Lihat rute di Google Maps')
            ->assertSee('destination=-6.2%2C106.8&amp;travelmode=driving', false)
            ->assertDontSee('router.project-osrm.org');
        $pending->update(['status' => 'accepted']);
        $this->actingAs($passenger)
            ->get(route('bookings.index'))
            ->assertSee('08123456789')
            ->assertSee($profile->user->name)
            ->assertSee('Rute ke titik jemput')
            ->assertSee('bukan posisi GPS terkini');
        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertSee('08222222222')
            ->assertSee($passenger->name)
            ->assertSee('Alamat jemput uji')
            ->assertSee('Kontak penumpang')
            ->assertSee('Hubungi penumpang saat Anda sudah tiba di titik jemput')
            ->assertDontSee('tel:')
            ->assertSee('https://wa.me/62822222222', false)
            ->assertSee('Buka rute langsung di Google Maps')
            ->assertDontSee('router.project-osrm.org');
        $this->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertDontSee('106.8');
        $pending->update(['status' => 'pending']);
        $this->get(route('driver.dashboard'))
            ->assertSee('Alamat jemput uji')
            ->assertSee('106.8')
            ->assertDontSee('08222222222');
        $this->get(route('trips.show', $trip))
            ->assertOk()
            ->assertDontSee('106.8')
            ->assertDontSee('Alamat jemput uji');
    }

    public function test_driver_pickup_distance_uses_trip_driver_coordinates(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $origin = $trip->originCity;
        $trip->update([
            'driver_lat' => (float) $origin->latitude + 0.01,
            'driver_lng' => (float) $origin->longitude,
        ]);
        $booking = $this->booking($trip, $this->passenger('Penumpang Jarak'), 'pending');

        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('± 1,1 km dari lokasi Anda')
            ->assertSee('Perkiraan 2 menit dengan kecepatan rata-rata 30 km/jam')
            ->assertSee('Jarak garis lurus, rute sebenarnya bisa lebih jauh.')
            ->assertSee('dari titik jemput ke tujuan akhir');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_another_driver_cannot_see_passenger_contact_or_pickup_details(): void
    {
        $owner = $this->approvedDriver();
        $trip = $this->trip($owner->user);
        $passenger = $this->passenger('Penumpang Rahasia', ['phone' => '08222222222']);
        $this->booking($trip, $passenger, 'accepted');
        $otherDriver = $this->approvedDriver();

        $this->actingAs($otherDriver->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertDontSee('08222222222')
            ->assertDontSee('Alamat jemput uji')
            ->assertDontSee('Penumpang Rahasia');
    }

    public function test_accepted_booking_shows_missing_phone_message_when_passenger_has_no_number(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $passenger = $this->passenger('Tanpa Nomor', ['phone' => null]);
        $this->booking($trip, $passenger, 'accepted');

        $this->actingAs($profile->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Kontak penumpang')
            ->assertSee('Penumpang belum mengisi nomor telepon.')
            ->assertDontSee('tel:')
            ->assertDontSee('https://wa.me/');
    }

    public function test_admin_booking_page_filters_status_and_displays_routing_and_departure(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user);
        $pending = $this->booking($trip, $this->passenger(), 'pending');
        $this->booking($trip, $this->passenger('Siti Rahma'), 'rejected');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->passenger->first_name)
            ->assertSee($trip->originCity->name)
            ->assertSee('Menunggu')
            ->assertDontSee('Siti Rahma');
    }

    public function test_booking_requires_a_valid_pickup_pin_and_stores_its_address_and_coordinates(): void
    {
        $profile = $this->approvedDriver();
        $passenger = $this->passenger();
        $trip = $this->trip($profile->user);
        $validData = $this->bookingData(1, $trip);

        $this->actingAs($passenger)
            ->post(route('trips.bookings.store', $trip), $validData)
            ->assertRedirect(route('bookings.index'));

        $booking = Booking::query()->firstOrFail();
        $this->assertSame((float) $trip->originCity->latitude, $booking->pickup_lat);
        $this->assertSame((float) $trip->originCity->longitude, $booking->pickup_lng);
        $this->assertSame('Alamat jemput uji', $booking->pickup_address);

        $withoutPoint = $this->bookingData(1, $trip);
        unset($withoutPoint['pickup_lat'], $withoutPoint['pickup_lng'], $withoutPoint['pickup_address']);
        $anotherTrip = $this->trip($profile->user);
        $this->post(route('trips.bookings.store', $anotherTrip), $withoutPoint)
            ->assertSessionHasErrors(['pickup_lat', 'pickup_lng', 'pickup_address']);

        $outsideIndonesia = $this->bookingData(1, $anotherTrip);
        $outsideIndonesia['pickup_lng'] = 150;
        $this->post(route('trips.bookings.store', $anotherTrip), $outsideIndonesia)
            ->assertSessionHasErrors('pickup_lng');

        $tooFar = $this->bookingData(1, $anotherTrip);
        $tooFar['pickup_lat'] = -6.2;
        $tooFar['pickup_lng'] = 140;
        $this->post(route('trips.bookings.store', $anotherTrip), $tooFar)
            ->assertSessionHasErrors('pickup_lat', 'Titik jemput terlalu jauh dari kota asal perjalanan ini');
    }

    private function approvedDriver(array $profileAttributes = []): DriverProfile
    {
        return DriverProfile::factory()->create(array_merge([
            'status' => 'approved',
            'passenger_seats' => 4,
        ], $profileAttributes));
    }

    private function passenger(string $name = 'Budi Santoso', array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => $name,
            'role' => 'passenger',
            'phone' => fake()->numerify('08##########'),
        ], $attributes));
    }

    private function trip(User $driver, array $overrides = []): Trip
    {
        $origin = City::factory()->create(['latitude' => -6.2, 'longitude' => 106.8]);
        $destination = City::factory()->create();

        return $driver->trips()->create(array_merge([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'driver_lat' => (float) $origin->latitude,
            'driver_lng' => (float) $origin->longitude,
            'driver_address' => $origin->name,
            'departure_date' => today()->toDateString(),
            'open_at' => now()->subHour(),
            'price_per_seat' => 20000,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => 'open',
        ], $overrides));
    }

    private function booking(Trip $trip, User $passenger, string $status, array $overrides = []): Booking
    {
        return $trip->bookings()->create(array_merge([
            'passenger_id' => $passenger->id,
            'seats' => 1,
            'pickup_note' => 'Depan stasiun',
            'pickup_lat' => $trip->originCity->latitude,
            'pickup_lng' => $trip->originCity->longitude,
            'pickup_address' => 'Alamat jemput uji',
            'total_price' => $trip->price_per_seat,
            'status' => $status,
        ], $overrides));
    }

    private function bookingData(int $seats = 1, ?Trip $trip = null): array
    {
        return [
            'seats' => $seats,
            'pickup_note' => 'Depan stasiun',
            'pickup_lat' => $trip?->originCity->latitude ?? -6.2,
            'pickup_lng' => $trip?->originCity->longitude ?? 106.8,
            'pickup_address' => 'Alamat jemput uji',
        ];
    }
}
