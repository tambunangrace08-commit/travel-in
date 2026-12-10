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
use App\Notifications\DriverStatusNotification;
use App\Notifications\TripCancelledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_requires_authentication_and_only_returns_the_current_users_notifications(): void
    {
        $this->get(route('notifications.summary'))->assertRedirect(route('login'));

        $user = User::factory()->create(['phone' => '081234567890']);
        $other = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $user->notify(new BookingCreatedNotification($i + 1, $i + 10, 'Nama', 1, false));
        }
        $other->notify(new BookingCreatedNotification(99, 99, 'Rahasia', 1, false));

        $response = $this->actingAs($user)->getJson(route('notifications.summary'))->assertOk();
        $response->assertJsonPath('unread_count', 6);
        $this->assertCount(5, $response->json('notifications'));
        $this->assertStringNotContainsString($other->email, $response->getContent());
        $this->assertStringNotContainsString($user->email, $response->getContent());
        $this->assertStringNotContainsString($user->phone, $response->getContent());
        $response->assertJsonStructure([
            'unread_count',
            'notifications' => [['id', 'title', 'message', 'url', 'read', 'time']],
        ]);
    }

    public function test_summary_redacts_email_and_phone_numbers_from_legacy_notification_text(): void
    {
        $user = User::factory()->create();
        $user->notify(new BookingCreatedNotification(1, 10, 'rahasia@example.com 081234567890', 1, false));

        $content = $this->actingAs($user)->getJson(route('notifications.summary'))->assertOk()->getContent();

        $this->assertStringNotContainsString('rahasia@example.com', $content);
        $this->assertStringNotContainsString('081234567890', $content);
    }

    public function test_user_can_mark_one_and_all_notifications_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->notify(new BookingCreatedNotification(1, 1, 'Budi', 1, false));
        $user->notify(new BookingCreatedNotification(2, 1, 'Sari', 1, false));
        $other->notify(new BookingCreatedNotification(3, 1, 'Dewi', 1, false));
        $firstNotification = $user->notifications()->latest()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', $firstNotification->id))
            ->assertRedirect();
        $this->assertNotNull($user->notifications()->findOrFail($firstNotification->id)->read_at);

        $this->patch(route('notifications.mark-all-read'))->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_user_cannot_mark_or_open_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new BookingCreatedNotification(1, 1, 'Budi', 1, false));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($other)
            ->patch(route('notifications.mark-read', $notification->id))
            ->assertNotFound();
        $this->get(route('notifications.open', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_external_notification_url_is_rejected_without_marking_it_read(): void
    {
        $user = User::factory()->create();
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'legacy',
            'data' => ['message' => 'Notifikasi lama', 'url' => 'https://example.com'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.open', $notification->id))
            ->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_open_marks_its_own_notification_read_and_redirects_to_internal_path(): void
    {
        $user = User::factory()->create();
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'legacy',
            'data' => ['message' => 'Notifikasi lama', 'url' => '/pesanan'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.open', $notification->id))
            ->assertRedirect('/pesanan');
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_legacy_payload_is_displayed_with_safe_fallbacks(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'old.notification',
            'data' => ['message' => 'Pesan sebelumnya <script>alert(1)</script>'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('notifications.0.title', 'Notifikasi')
            ->assertJsonPath('notifications.0.message', 'Pesan sebelumnya <script>alert(1)</script>')
            ->assertJsonPath('notifications.0.url', '/notifikasi');
        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pesan sebelumnya')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_all_existing_notification_events_persist_the_standard_payload(): void
    {
        $user = User::factory()->create();
        $notifications = [
            new BookingCreatedNotification(1, 10, 'Budi', 1, false),
            new BookingAcceptedNotification(1, 10),
            new BookingRejectedNotification(2, 10, 'Jadwal tidak cocok.'),
            new BookingCancelledByPassengerNotification(3, 10, 'Sari'),
            new TripCancelledNotification(10),
            new DriverStatusNotification('approved', 20),
            new DriverStatusNotification('rejected', 21, 'Dokumen kurang jelas.'),
        ];

        foreach ($notifications as $notification) {
            $user->notify($notification);
        }

        $types = $user->notifications()->get()->map(
            fn ($notification): string => $notification->data['type'],
        )->sort()->values()->all();
        $expectedTypes = [
            'booking_new',
            'booking_accepted',
            'booking_rejected',
            'booking_cancelled',
            'trip_cancelled',
            'driver_approved',
            'driver_rejected',
        ];
        sort($expectedTypes);
        $this->assertSame($expectedTypes, $types);

        foreach ($user->notifications as $notification) {
            $this->assertArrayHasKey('type', $notification->data);
            $this->assertArrayHasKey('title', $notification->data);
            $this->assertArrayHasKey('message', $notification->data);
            $this->assertArrayHasKey('url', $notification->data);
            $this->assertStringStartsWith('/', $notification->data['url']);
        }
    }

    public function test_booking_notification_actions_follow_current_booking_status_and_are_safe_when_repeated(): void
    {
        $profile = DriverProfile::factory()->create(['status' => 'approved']);
        $origin = City::factory()->create();
        $destination = City::factory()->create();
        $trip = $profile->user->trips()->create([
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'departure_date' => today()->toDateString(),
            'open_at' => now()->subHour(),
            'price_per_seat' => 20000,
            'total_seats' => 4,
            'available_seats' => 3,
            'status' => 'open',
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $booking = $trip->bookings()->create([
            'passenger_id' => $passenger->id,
            'seats' => 1,
            'pickup_note' => 'Terminal',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.8,
            'pickup_address' => 'Alamat jemput uji',
            'total_price' => 20000,
            'status' => 'pending',
        ]);
        $profile->user->notify(new BookingCreatedNotification($booking->id, $trip->id, 'Penumpang', 1, false));

        $this->actingAs($profile->user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(route('driver.bookings.accept', $booking))
            ->assertSee(route('driver.bookings.reject', $booking))
            ->assertDontSee('Alamat jemput uji')
            ->assertDontSee('106.8');

        $this->patch(route('driver.bookings.accept', $booking))
            ->assertRedirect(route('driver.dashboard'));
        $this->patch(route('driver.bookings.accept', $booking))
            ->assertSessionHasErrors('booking', 'Pesanan sudah diproses.');

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee(route('driver.bookings.accept', $booking))
            ->assertDontSee(route('driver.bookings.reject', $booking))
            ->assertSee('Diterima')
            ->assertSee('Alamat jemput uji')
            ->assertSee('106.8')
            ->assertDontSee('Google Maps');
    }
}
