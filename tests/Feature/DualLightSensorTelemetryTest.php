<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FaultType;
use App\Models\FaultTicket;
use App\Models\Lamp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DualLightSensorTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_stores_both_ldr_ambient_and_bh1750_lamp_lux_and_keeps_lamp_on(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-DUAL-001',
            'power_status' => 'OFF',
            'intensity_percent' => 0,
            'is_active' => true,
        ]);

        // Ambient LDR dark (10 lx -> KAN-44 ON), BH1750 lamp output bright (450 lx)
        $response = $this->postJson('/api/telemetry', [
            'controller_device_id' => 'CTRL-DUAL-001',
            'gateway_id' => 'GW-ESP32-01',
            'lux_value' => 10.0,
            'lamp_lux_value' => 450.5,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.23,
            'power_watt' => 50.6,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.lux_value', 10)
            ->assertJsonPath('data.lamp_lux_value', 450.5)
            ->assertJsonPath('data.power_status', 'ON')
            ->assertJsonPath('data.intensity_percent', 100)
            ->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseHas('lamps', [
            'id' => $lamp->id,
            'lux_value' => 10.00,
            'lamp_lux_value' => 450.50,
            'power_status' => 'ON',
            'intensity_percent' => 100,
        ]);

        $this->assertDatabaseHas('sensor_readings', [
            'lamp_id' => $lamp->id,
            'lux_value' => 10.00,
            'lamp_lux_value' => 450.50,
        ]);
    }

    public function test_dark_bh1750_lamp_lux_when_commanded_on_triggers_lamp_outage_fault_ticket(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-DUAL-002',
            'power_status' => 'ON',
            'intensity_percent' => 100,
            'is_active' => true,
        ]);

        // Current is normal (0.22 A), but BH1750 shows lamp is completely dark (1.2 lx)
        $response = $this->postJson('/api/telemetry', [
            'controller_device_id' => 'CTRL-DUAL-002',
            'gateway_id' => 'GW-ESP32-01',
            'lux_value' => 8.0,
            'lamp_lux_value' => 1.2,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.22,
            'power_watt' => 48.4,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.power_status', 'ON')
            ->assertJsonPath('meta.fault_detected', true)
            ->assertJsonPath('meta.fault_ticket.fault_type', FaultType::LampOutage->value)
            ->assertJsonPath('meta.fault_ticket.severity', 'HIGH');

        $this->assertSame(1, FaultTicket::where('lamp_id', $lamp->id)->count());
    }
}
