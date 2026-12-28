<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lamp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WsGatewayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_power_status_and_intensity_updates_push_command_to_ws_gateway(): void
    {
        config([
            'services.ws_gateway.enabled' => true,
            'services.ws_gateway.push_url' => 'http://127.0.0.1:8081/push',
            'services.ws_gateway.secret' => 'test-secret',
        ]);

        Http::fake([
            'http://127.0.0.1:8081/push' => Http::response(['ok' => true, 'delivered' => true], 200),
        ]);

        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-WS-01',
            'power_status' => 'OFF',
            'intensity_percent' => 0,
        ]);

        $this->patchJson(route('api.lamps.power-status', $lamp), [
            'lux_value' => 10.0,
        ])->assertOk();

        $this->patchJson(route('api.lamps.intensity', $lamp), [
            'activity_detected' => true,
        ])->assertOk();

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            return $request->url() === 'http://127.0.0.1:8081/push'
                && $request->header('X-WS-Secret')[0] === 'test-secret'
                && $request['controller_device_id'] === 'CTRL-WS-01';
        });
    }

    public function test_deactivate_lamp_pushes_off_command_to_ws_gateway(): void
    {
        config([
            'services.ws_gateway.enabled' => true,
            'services.ws_gateway.push_url' => 'http://127.0.0.1:8081/push',
        ]);

        Http::fake([
            'http://127.0.0.1:8081/push' => Http::response(['ok' => true, 'delivered' => true], 200),
        ]);

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-WS-02',
            'is_active' => true,
            'power_status' => 'ON',
            'intensity_percent' => 100,
        ]);

        $this->actingAs($pengelola)
            ->patchJson(route('lamps.deactivate', $lamp))
            ->assertOk();

        Http::assertSent(function ($request) {
            return $request['controller_device_id'] === 'CTRL-WS-02'
                && $request['power_status'] === 'OFF'
                && $request['intensity_percent'] === 0
                && $request['is_active'] === false
                && $request['source'] === 'deactivate';
        });
    }

    public function test_devices_offline_endpoint_marks_lamp_offline_immediately(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-WS-03',
            'connectivity_status' => 'ONLINE',
        ]);

        $this->postJson(route('api.devices.offline'), [
            'controller_device_id' => 'CTRL-WS-03',
        ])->assertOk()
            ->assertJson([
                'ok' => true,
                'controller_device_id' => 'CTRL-WS-03',
                'connectivity_status' => 'OFFLINE',
            ]);

        $this->assertSame('OFFLINE', $lamp->fresh()->connectivity_status);
    }

    public function test_devices_offline_endpoint_enforces_secret_header_when_configured(): void
    {
        config(['services.ws_gateway.secret' => 'rahasia-ws']);

        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-WS-04',
            'connectivity_status' => 'ONLINE',
        ]);

        $this->postJson(route('api.devices.offline'), [
            'controller_device_id' => 'CTRL-WS-04',
        ])->assertForbidden();

        $this->assertSame('ONLINE', $lamp->fresh()->connectivity_status);

        $this->withHeaders(['X-WS-Secret' => 'rahasia-ws'])
            ->postJson(route('api.devices.offline'), [
                'controller_device_id' => 'CTRL-WS-04',
            ])->assertOk();

        $this->assertSame('OFFLINE', $lamp->fresh()->connectivity_status);
    }
}
