<?php

namespace Tests\Feature;

use App\Models\DriverProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_save_current_location(): void
    {
        $driver = $this->approvedDriver();

        $this->actingAs($driver)
            ->get(route('driver.location'))
            ->assertOk()
            ->assertSee('Lokasi Saya')
            ->assertSee('Simpan lokasi')
            ->assertSee('Gunakan lokasi saya sekarang');

        $this->actingAs($driver)
            ->post(route('driver.location.update'), [
                'last_lat' => -5.4292,
                'last_lng' => 105.261,
                'last_address' => 'Bandar Lampung, Lampung',
            ])
            ->assertRedirect(route('driver.location'))
            ->assertSessionHas('status', 'Lokasi Anda berhasil disimpan.');

        $driver->refresh();
        $this->assertSame(-5.4292, $driver->last_lat);
        $this->assertSame(105.261, $driver->last_lng);
        $this->assertSame('Bandar Lampung, Lampung', $driver->last_address);
        $this->assertNotNull($driver->location_updated_at);

        $this->get(route('driver.trips.create'))
            ->assertOk()
            ->assertSee('Gunakan lokasi tersimpan')
            ->assertSee('Kelola lokasi tersimpan')
            ->assertSee('Bandar Lampung, Lampung');
    }

    public function test_driver_location_rejects_latitude_outside_valid_range(): void
    {
        $driver = $this->approvedDriver();

        $this->actingAs($driver)
            ->post(route('driver.location.update'), [
                'last_lat' => 91,
                'last_lng' => 105.261,
                'last_address' => 'Bandar Lampung',
            ])
            ->assertSessionHasErrors('last_lat');

        $this->assertNull($driver->fresh()->last_lat);
    }

    public function test_passenger_cannot_access_driver_location_routes(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get(route('driver.location'))
            ->assertForbidden();

        $this->post(route('driver.location.update'), [
            'last_lat' => -5.4292,
            'last_lng' => 105.261,
        ])->assertForbidden();
    }

    private function approvedDriver(): User
    {
        $driver = User::factory()->create(['role' => 'driver']);
        DriverProfile::factory()->create([
            'user_id' => $driver->id,
            'status' => 'approved',
        ]);

        return $driver;
    }
}
