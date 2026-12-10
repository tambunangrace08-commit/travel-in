<?php

namespace Tests\Feature;

use App\Models\DriverProfile;
use App\Models\User;
use App\Notifications\DriverStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_pending_driver_and_notifies_driver(): void
    {
        $profile = DriverProfile::factory()->create(['status' => 'pending']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.drivers.approve', $profile))
            ->assertRedirect(route('admin.drivers.show', $profile));

        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'status' => 'approved',
            'rejection_reason' => null,
        ]);

        $notification = $profile->user->notifications()->firstOrFail();
        $this->assertSame(DriverStatusNotification::class, $notification->type);
        $this->assertSame('driver_approved', $notification->data['type']);
        $this->assertSame('Driver disetujui', $notification->data['title']);
        $this->assertSame('Akun driver Anda disetujui.', $notification->data['message']);
        $this->assertSame('/driver', $notification->data['url']);
    }

    public function test_rejecting_driver_without_reason_fails_validation(): void
    {
        $profile = DriverProfile::factory()->create(['status' => 'pending']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.drivers.reject', $profile))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_reject_pending_driver_with_reason_and_notifies_driver(): void
    {
        Notification::fake();
        $profile = DriverProfile::factory()->create(['status' => 'pending']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.drivers.reject', $profile), [
                'reason' => 'Foto SIM tidak terlihat dengan jelas.',
            ])
            ->assertRedirect(route('admin.drivers.show', $profile));

        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'status' => 'rejected',
            'rejection_reason' => 'Foto SIM tidak terlihat dengan jelas.',
        ]);
        Notification::assertSentTo($profile->user, DriverStatusNotification::class, function ($notification) use ($profile): bool {
            $data = $notification->toArray($profile->user);

            return $data['type'] === 'driver_rejected'
                && $data['title'] === 'Driver ditolak'
                && $data['url'] === '/driver/status'
                && $data['message'] === 'Akun driver Anda ditolak: Foto SIM tidak terlihat dengan jelas.';
        });
    }

    public function test_approved_driver_cannot_be_rejected(): void
    {
        Notification::fake();
        $profile = DriverProfile::factory()->create(['status' => 'approved']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.drivers.reject', $profile), [
                'reason' => 'Alasan penolakan yang cukup panjang.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('driver_profiles', [
            'id' => $profile->id,
            'status' => 'approved',
        ]);
        Notification::assertNothingSent();
    }

    public function test_non_admin_is_forbidden_from_every_admin_route(): void
    {
        $profile = DriverProfile::factory()->create(['status' => 'pending']);
        $user = User::factory()->create(['role' => 'passenger']);

        $responses = $this->actingAs($user)->get(route('admin.dashboard'));
        $responses->assertForbidden();

        $this->get(route('admin.drivers.index'))->assertForbidden();
        $this->get(route('admin.drivers.show', $profile))->assertForbidden();
        $this->patch(route('admin.drivers.approve', $profile))->assertForbidden();
        $this->patch(route('admin.drivers.reject', $profile), ['reason' => 'Alasan yang valid untuk tes.'])->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->patch(route('admin.users.suspend', $profile->user))->assertForbidden();
        $this->patch(route('admin.users.activate', $profile->user))->assertForbidden();
        $this->get(route('admin.bookings.index'))->assertForbidden();
    }

    public function test_admin_cannot_suspend_themselves_or_another_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $anotherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $admin))
            ->assertForbidden();
        $this->patch(route('admin.users.suspend', $anotherAdmin))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_suspended' => false]);
        $this->assertDatabaseHas('users', ['id' => $anotherAdmin->id, 'is_suspended' => false]);
    }

    public function test_user_suspended_during_session_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->update(['is_suspended' => true]);

        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda ditangguhkan.']);

        $this->assertGuest();
    }

    public function test_rejected_driver_can_update_profile_and_resubmit(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $profile = DriverProfile::factory()->create([
            'status' => 'rejected',
            'rejection_reason' => 'Foto kendaraan kurang jelas.',
            'car_photos' => ['cars/old-car.jpg'],
            'driver_photo' => 'drivers/old-driver.jpg',
            'license_photo' => 'documents/sim/old-sim.jpg',
            'national_id_photo' => 'documents/ktp/old-ktp.jpg',
        ]);
        Storage::disk('public')->put('cars/old-car.jpg', 'old car');
        Storage::disk('public')->put('drivers/old-driver.jpg', 'old driver');
        Storage::disk('local')->put('documents/sim/old-sim.jpg', 'old sim');
        Storage::disk('local')->put('documents/ktp/old-ktp.jpg', 'old ktp');

        $this->actingAs($profile->user)
            ->get(route('driver.resubmission.edit'))
            ->assertOk()
            ->assertSee('Foto mobil baru');

        $data = $this->profileUpdateData($profile);
        $data['car_photos'] = [UploadedFile::fake()->image('mobil-baru.jpg')];
        $data['driver_photo'] = UploadedFile::fake()->image('driver-baru.jpg');
        $data['license_photo'] = UploadedFile::fake()->image('sim-baru.jpg');

        $response = $this->patch(route('driver.resubmission.update'), $data);

        $response->assertRedirect(route('driver.status'));
        $profile->refresh();
        $this->assertSame('pending', $profile->status);
        $this->assertNull($profile->rejection_reason);
        $this->assertNotSame('cars/old-car.jpg', $profile->car_photos[0]);
        $this->assertNotSame('documents/sim/old-sim.jpg', $profile->license_photo);
        $this->assertSame('documents/ktp/old-ktp.jpg', $profile->national_id_photo);
        Storage::disk('public')->assertMissing('cars/old-car.jpg');
        Storage::disk('public')->assertMissing('drivers/old-driver.jpg');
        Storage::disk('local')->assertMissing('documents/sim/old-sim.jpg');
        Storage::disk('local')->assertExists('documents/ktp/old-ktp.jpg');
        Storage::disk('public')->assertExists($profile->car_photos[0]);
        Storage::disk('local')->assertExists($profile->license_photo);
    }

    public function test_rejected_driver_can_resubmit_without_replacing_photos(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $profile = DriverProfile::factory()->create([
            'status' => 'rejected',
            'car_photos' => ['cars/kept-car.jpg'],
            'driver_photo' => 'drivers/kept-driver.jpg',
            'license_photo' => 'documents/sim/kept-sim.jpg',
            'national_id_photo' => 'documents/ktp/kept-ktp.jpg',
        ]);
        Storage::disk('public')->put('cars/kept-car.jpg', 'car');
        Storage::disk('public')->put('drivers/kept-driver.jpg', 'driver');
        Storage::disk('local')->put('documents/sim/kept-sim.jpg', 'sim');
        Storage::disk('local')->put('documents/ktp/kept-ktp.jpg', 'ktp');

        $this->actingAs($profile->user)
            ->patch(route('driver.resubmission.update'), $this->profileUpdateData($profile))
            ->assertRedirect(route('driver.status'));

        $profile->refresh();
        $this->assertSame(['cars/kept-car.jpg'], $profile->car_photos);
        $this->assertSame('drivers/kept-driver.jpg', $profile->driver_photo);
        $this->assertSame('documents/sim/kept-sim.jpg', $profile->license_photo);
        $this->assertSame('documents/ktp/kept-ktp.jpg', $profile->national_id_photo);
        Storage::disk('public')->assertExists('cars/kept-car.jpg');
        Storage::disk('public')->assertExists('drivers/kept-driver.jpg');
        Storage::disk('local')->assertExists('documents/sim/kept-sim.jpg');
        Storage::disk('local')->assertExists('documents/ktp/kept-ktp.jpg');
    }

    public function test_admin_pages_render_with_empty_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $profile = DriverProfile::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.drivers.index'))->assertOk()->assertSee($profile->user->name);
        $this->get(route('admin.drivers.show', $profile))
            ->assertOk()
            ->assertSee($profile->license_number)
            ->assertSee('Lihat foto SIM privat');
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.bookings.index'))->assertOk()->assertSee('Belum ada pesanan.');
    }

    private function profileUpdateData(DriverProfile $profile): array
    {
        return [
            'name' => $profile->user->name,
            'email' => $profile->user->email,
            'phone' => $profile->user->phone,
            'vehicle_type' => $profile->vehicle_type,
            'vehicle_model' => $profile->vehicle_model,
            'vehicle_year' => $profile->vehicle_year,
            'vehicle_color' => $profile->vehicle_color,
            'license_plate' => $profile->license_plate,
            'passenger_seats' => $profile->passenger_seats,
            'license_number' => $profile->license_number,
            'national_id' => $profile->national_id,
            'emergency_contact_name' => $profile->emergency_contact_name,
            'emergency_contact_phone' => $profile->emergency_contact_phone,
        ];
    }
}
