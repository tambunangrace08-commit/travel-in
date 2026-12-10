<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\DriverProfile;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripCompletedNotification;
use App\Notifications\TripStartedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripLifecycleReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_trip_rejects_pending_bookings_restores_seats_and_notifies_passengers(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['available_seats' => 1]);
        $pending = $this->booking($trip, 'pending', ['seats' => 2]);
        $accepted = $this->booking($trip, 'accepted');

        $this->actingAs($profile->user)
            ->patch(route('driver.trips.start', $trip))
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('ongoing', $trip->fresh()->status);
        $this->assertSame(3, $trip->fresh()->available_seats);
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertSame('Perjalanan sudah dimulai', $pending->fresh()->rejection_reason);
        $this->assertSame('accepted', $accepted->fresh()->status);

        $rejection = $pending->passenger->notifications()->firstOrFail();
        $this->assertSame('booking_rejected', $rejection->data['type']);
        $this->assertStringContainsString('Perjalanan sudah dimulai', $rejection->data['message']);
        $this->assertSame($pending->id, $rejection->data['booking_id']);
        $this->assertUniformNotificationPayload($rejection->data);
        $started = $accepted->passenger->notifications()->firstOrFail();
        $this->assertSame(TripStartedNotification::class, $started->type);
        $this->assertSame('trip_started', $started->data['type']);
        $this->assertSame('/trip/'.$trip->id, $started->data['url']);
        $this->assertUniformNotificationPayload($started->data);
    }

    public function test_trip_cannot_start_before_open_at_and_requires_an_accepted_booking(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['open_at' => now()->addDay()]);

        $this->actingAs($profile->user)
            ->patch(route('driver.trips.start', $trip))
            ->assertSessionHasErrors('trip');

        $this->assertSame('open', $trip->fresh()->status);

        $trip->update(['open_at' => now()->subMinute()]);
        $this->actingAs($profile->user)
            ->patch(route('driver.trips.start', $trip))
            ->assertSessionHasErrors('trip', 'Belum ada penumpang yang diterima.');
        $this->assertSame('open', $trip->fresh()->status);
    }

    public function test_another_driver_cannot_start_or_complete_the_trip(): void
    {
        $owner = $this->approvedDriver();
        $other = $this->approvedDriver();
        $openTrip = $this->trip($owner->user);
        $ongoingTrip = $this->trip($owner->user, ['status' => 'ongoing']);

        $this->actingAs($other->user)
            ->patch(route('driver.trips.start', $openTrip))
            ->assertForbidden();
        $this->patch(route('driver.trips.complete', $ongoingTrip), ['confirm' => '1'])
            ->assertForbidden();

        $this->assertSame('open', $openTrip->fresh()->status);
        $this->assertSame('ongoing', $ongoingTrip->fresh()->status);
    }

    public function test_completing_trip_completes_only_accepted_bookings_and_notifies_once(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing']);
        $accepted = $this->booking($trip, 'accepted');
        $accepted->update([
            'journey_status' => 'sudah_diantar',
            'dijemput_at' => now()->subMinutes(20),
            'diantar_at' => now()->subMinutes(5),
        ]);
        $rejected = $this->booking($trip, 'rejected');
        $cancelled = $this->booking($trip, 'cancelled');

        $this->actingAs($profile->user)
            ->patch(route('driver.trips.complete', $trip))
            ->assertSessionHasErrors('confirm');
        $this->assertSame('ongoing', $trip->fresh()->status);

        $this->patch(route('driver.trips.complete', $trip), ['confirm' => '1'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('completed', $trip->fresh()->status);
        $this->assertSame('completed', $accepted->fresh()->status);
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);

        $notification = $accepted->passenger->notifications()->firstOrFail();
        $this->assertSame('trip_completed', $notification->data['type']);
        $this->assertSame($accepted->id, $notification->data['booking_id']);
        $this->assertSame('/pesanan/'.$accepted->id.'/ulasan', $notification->data['url']);
        $this->assertUniformNotificationPayload($notification->data);

        $this->patch(route('driver.trips.complete', $trip), ['confirm' => '1'])->assertForbidden();
        $this->assertSame(1, $accepted->passenger->notifications()->count());
        $this->assertSame('completed', $accepted->fresh()->status);
    }

    public function test_review_requires_completed_booking_owner_and_can_only_be_submitted_once(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'completed']);
        $completed = $this->booking($trip, 'completed');
        $otherPassenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($otherPassenger)
            ->post(route('bookings.reviews.store', $completed), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($profile->user)
            ->post(route('bookings.reviews.store', $completed), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($completed->passenger)
            ->post(route('bookings.reviews.store', $completed), ['rating' => 5])
            ->assertRedirect(route('bookings.index'));
        $this->post(route('bookings.reviews.store', $completed), ['rating' => 4])
            ->assertSessionHasErrors('review');
        $this->assertSame(1, Review::query()->where('booking_id', $completed->id)->count());

        foreach (['pending', 'cancelled', 'rejected'] as $status) {
            $booking = $this->booking($trip, $status);
            $this->actingAs($booking->passenger)
                ->post(route('bookings.reviews.store', $booking), ['rating' => 5])
                ->assertSessionHasErrors('review');
        }
    }

    public function test_review_rating_must_be_an_integer_between_one_and_five(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'completed']);
        $booking = $this->booking($trip, 'completed');

        foreach ([0, 6, 3.5, 'buruk'] as $rating) {
            $this->actingAs($booking->passenger)
                ->post(route('bookings.reviews.store', $booking), ['rating' => $rating])
                ->assertSessionHasErrors('rating');
        }

        $this->assertSame(0, Review::query()->count());
    }

    public function test_driver_rating_is_recalculated_and_hidden_reviews_are_excluded_from_public_views(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'completed']);
        $reviews = [];

        foreach ([4, 5, 2] as $index => $rating) {
            $booking = $this->booking($trip, 'completed');
            $comment = 'Ulasan-'.($index + 1);
            $this->actingAs($booking->passenger)
                ->post(route('bookings.reviews.store', $booking), [
                    'rating' => $rating,
                    'comment' => $comment,
                ])
                ->assertRedirect(route('bookings.index'));
            $driverNotification = $profile->user->notifications()->latest()->firstOrFail();
            $this->assertSame('review_received', $driverNotification->data['type']);
            $this->assertSame('Anda mendapat ulasan baru.', $driverNotification->data['message']);
            $this->assertUniformNotificationPayload($driverNotification->data);
            $reviews[$rating] = Review::query()->where('booking_id', $booking->id)->firstOrFail();
        }

        $this->assertSame(3.7, (float) $profile->fresh()->avg_rating);
        $this->assertSame(3, $profile->fresh()->total_reviews);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('admin.reviews.hide', $reviews[5]))
            ->assertRedirect(route('admin.drivers.show', $profile));

        $this->assertSame(3.0, (float) $profile->fresh()->avg_rating);
        $this->assertSame(2, $profile->fresh()->total_reviews);
        $this->get(route('admin.drivers.show', $profile))
            ->assertOk()
            ->assertSee('Ulasan-2')
            ->assertSee('Tampilkan');
        $this->get(route('trips.show', $trip))
            ->assertOk()
            ->assertDontSee('Ulasan-2')
            ->assertSee('Ulasan-1');

        $this->patch(route('admin.reviews.show', $reviews[5]))
            ->assertRedirect(route('admin.drivers.show', $profile));
        $this->assertSame(3.7, (float) $profile->fresh()->avg_rating);
        $this->assertSame(3, $profile->fresh()->total_reviews);
        $this->get(route('trips.show', $trip))->assertSee('Ulasan-2');
    }

    public function test_review_comment_is_escaped_and_passenger_booking_shows_submitted_rating(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'completed']);
        $booking = $this->booking($trip, 'completed');

        $this->actingAs($booking->passenger)
            ->get(route('bookings.index'))
            ->assertSee('Beri Rating');
        $this->post(route('bookings.reviews.store', $booking), [
            'rating' => 5,
            'comment' => '<script>alert(1)</script>',
        ])->assertRedirect(route('bookings.index'));

        $this->get(route('trips.show', $trip))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('bookings.index'))
            ->assertSee('5,0')
            ->assertDontSee('Beri Rating');
    }

    public function test_ongoing_trip_rejects_new_booking_and_passenger_cancellation(): void
    {
        $profile = $this->approvedDriver();
        $trip = $this->trip($profile->user, ['status' => 'ongoing', 'available_seats' => 3]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $existingBooking = $this->booking($trip, 'accepted', ['passenger_id' => $passenger->id]);

        $this->actingAs(User::factory()->create(['role' => 'passenger']))
            ->post(route('trips.bookings.store', $trip), [
                'seats' => 1,
                'pickup_note' => 'Terminal',
                'pickup_lat' => $trip->originCity->latitude,
                'pickup_lng' => $trip->originCity->longitude,
                'pickup_address' => 'Alamat sekitar kota asal',
            ])
            ->assertSessionHasErrors('seats');
        $this->assertSame(1, Booking::query()->count());

        $this->actingAs($passenger)
            ->patch(route('bookings.cancel', $existingBooking))
            ->assertSessionHasErrors('booking');
        $this->assertSame('accepted', $existingBooking->fresh()->status);
    }

    private function approvedDriver(): DriverProfile
    {
        return DriverProfile::factory()->create([
            'status' => 'approved',
            'passenger_seats' => 4,
        ]);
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
            'available_seats' => 4,
            'status' => 'open',
        ], $overrides));
    }

    private function booking(Trip $trip, string $status, array $overrides = []): Booking
    {
        return $trip->bookings()->create(array_merge([
            'passenger_id' => User::factory()->create(['role' => 'passenger'])->id,
            'seats' => 1,
            'pickup_note' => 'Terminal',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.8,
            'pickup_address' => 'Alamat jemput uji',
            'total_price' => 20000,
            'status' => $status,
        ], $overrides));
    }

    private function assertUniformNotificationPayload(array $data): void
    {
        foreach (['type', 'title', 'message', 'url'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }

        $this->assertStringStartsWith('/', $data['url']);
    }
}
