<?php

namespace Tests\Feature\Auth;

use App\Models\DriverProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use App\Services\RegistrationService;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered_in_indonesian_with_role_choices(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Saya Penumpang')
            ->assertSee('Saya Driver');
    }

    public function test_passenger_can_register(): void
    {
        $response = $this->post('/register/passenger', $this->passengerData());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'passenger@example.test',
            'phone' => '081234567890',
            'role' => 'passenger',
            'is_suspended' => false,
        ]);
    }

    public function test_driver_registration_creates_pending_profile_and_keeps_documents_private(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $response = $this->post('/register/driver', $this->driverData());

        $response->assertRedirect(route('driver.status'));
        $this->assertAuthenticated();

        $driver = User::where('email', 'driver@example.test')->firstOrFail();
        $profile = $driver->driverProfile;

        $this->assertSame('driver', $driver->role);
        $this->assertSame('pending', $profile->status);
        $this->assertSame('BE 1234 AB', $profile->license_plate);
        $this->assertCount(1, $profile->car_photos);
        Storage::disk('public')->assertExists($profile->car_photos[0]);
        Storage::disk('public')->assertExists($profile->driver_photo);
        Storage::disk('local')->assertExists($profile->license_photo);
        Storage::disk('local')->assertExists($profile->national_id_photo);
        Storage::disk('public')->assertMissing($profile->license_photo);

        $this->get(route('driver.status'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin');
    }

    public function test_duplicate_normalized_license_plate_is_rejected(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        DriverProfile::factory()->create(['license_plate' => 'BE 1234 AB']);

        $data = $this->driverData();
        $data['license_plate'] = ' be   1234 ab ';

        $response = $this->post('/register/driver', $data);

        $response->assertSessionHasErrors('license_plate');
        $this->assertDatabaseMissing('users', ['email' => 'driver@example.test']);
        $this->assertDatabaseCount('driver_profiles', 1);
    }

    public function test_role_guard_forbids_passenger_from_admin_area(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_pending_driver_is_redirected_to_status_page_from_driver_area(): void
    {
        $profile = DriverProfile::factory()->create(['status' => 'pending']);

        $this->actingAs($profile->user)
            ->get('/driver')
            ->assertRedirect(route('driver.status'));

        $this->get(route('driver.status'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin');
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'suspended@example.test',
            'password' => 'password',
            'is_suspended' => true,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_redirects_each_role_to_its_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-login@example.test',
        ]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $approvedProfile = DriverProfile::factory()->create(['status' => 'approved']);
        $driver = $approvedProfile->user;

        $this->post('/login', ['email' => $driver->email, 'password' => 'password'])
            ->assertRedirect(route('driver.dashboard'));
        $this->post('/logout');

        $passenger = User::factory()->create([
            'email' => 'passenger-login@example.test',
            'role' => 'passenger',
        ]);

        $this->post('/login', ['email' => $passenger->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_sim_file_cannot_be_accessed_by_another_user(): void
    {
        $profile = DriverProfile::factory()->create();
        $otherUser = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($otherUser)
            ->get(route('files.sim', $profile))
            ->assertForbidden();
    }

    public function test_driver_documents_are_removed_if_profile_creation_fails(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        DriverProfile::factory()->create(['license_plate' => 'BE 1234 AB']);

        try {
            app(RegistrationService::class)->registerDriver($this->driverData());
            $this->fail('Pendaftaran seharusnya gagal karena plat nomor sudah digunakan.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('users', ['email' => 'driver@example.test']);
            $this->assertSame([], Storage::disk('public')->allFiles());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_profile_owner_can_access_private_sim_file(): void
    {
        Storage::fake('local');
        $profile = DriverProfile::factory()->create(['license_photo' => 'documents/sim/owned.jpg']);
        Storage::disk('local')->put($profile->license_photo, 'private sim document');

        $this->actingAs($profile->user)
            ->get(route('files.sim', $profile))
            ->assertOk();
    }

    private function passengerData(): array
    {
        return [
            'name' => 'Penumpang Test',
            'email' => 'passenger@example.test',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];
    }

    private function driverData(): array
    {
        return [
            'name' => 'Driver Test',
            'email' => 'driver@example.test',
            'phone' => '081234567891',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'vehicle_type' => 'Toyota',
            'vehicle_model' => 'Avanza',
            'vehicle_year' => 2022,
            'vehicle_color' => 'Putih',
            'license_plate' => 'BE 1234 AB',
            'passenger_seats' => 4,
            'car_photos' => [UploadedFile::fake()->image('mobil.jpg')],
            'driver_photo' => UploadedFile::fake()->image('driver.jpg'),
            'license_number' => 'SIM-TEST-12345',
            'license_photo' => UploadedFile::fake()->image('sim.jpg'),
            'national_id' => '1234567890123456',
            'national_id_photo' => UploadedFile::fake()->image('ktp.jpg'),
            'emergency_contact_name' => 'Kontak Test',
            'emergency_contact_phone' => '081234567892',
        ];
    }
}
