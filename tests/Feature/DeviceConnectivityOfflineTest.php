<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lamp;
use App\Models\User;
use App\Services\DeviceConnectivityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceConnectivityOfflineTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_stale_active_lamps_offline_and_keeps_fresh_lamps_online(): void
    {
        $staleLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-STALE-01',
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => now()->subMinutes(10),
        ]);

        $neverSeenLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-NEVER-01',
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => null,
        ]);

        $freshLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-FRESH-01',
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => now()->subMinutes(1),
        ]);

        $service = app(DeviceConnectivityService::class);
        $marked = $service->markStaleLampsOffline(5);

        $this->assertCount(2, $marked);
        $this->assertSame('OFFLINE', $staleLamp->fresh()->connectivity_status);
        $this->assertSame('OFFLINE', $neverSeenLamp->fresh()->connectivity_status);
        $this->assertSame('ONLINE', $freshLamp->fresh()->connectivity_status);
    }

    public function test_check_offline_lamps_artisan_command_marks_stale_lamps_offline(): void
    {
        $staleLamp = Lamp::factory()->create([
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => now()->subMinutes(15),
        ]);

        $this->artisan('lamps:check-offline', ['--timeout' => 5])
            ->assertSuccessful();

        $this->assertSame('OFFLINE', $staleLamp->fresh()->connectivity_status);
    }

    public function test_telemetry_restores_offline_lamp_to_online(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-RECOVER-01',
            'is_active' => true,
            'connectivity_status' => 'OFFLINE',
            'last_seen_at' => now()->subMinutes(30),
        ]);

        $response = $this->postJson('/api/telemetry', [
            'controller_device_id' => 'CTRL-RECOVER-01',
            'gateway_id' => 'GW-TEST-01',
            'lux_value' => 10.0,
            'lamp_lux_value' => 8.0,
            'activity_detected' => false,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.45,
        ]);

        $response->assertCreated();
        $this->assertSame('ONLINE', $lamp->fresh()->connectivity_status);
    }

    public function test_dashboard_and_monitoring_api_surface_offline_status(): void
    {
        $user = User::factory()->pengelola()->create();

        $staleLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-OFF-01',
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => now()->subMinutes(12),
        ]);

        $freshLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-ON-01',
            'is_active' => true,
            'connectivity_status' => 'ONLINE',
            'last_seen_at' => now()->subSeconds(30),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PJU-OFF-01')
            ->assertSee('OFFLINE')
            ->assertSee('1 offline');

        $this->assertSame('OFFLINE', $staleLamp->fresh()->connectivity_status);
        $this->assertSame('ONLINE', $freshLamp->fresh()->connectivity_status);

        $this->getJson(route('api.monitoring.status'))
            ->assertOk()
            ->assertJsonPath('meta.lamps_online', 1)
            ->assertJsonPath('meta.lamps_offline', 1);
    }
}
