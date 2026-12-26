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

    public function test_telemetry_prioritizes_bh1750_lamp_lux_value_over_noisy_ldr_for_kan44(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-DUAL-001',
            'power_status' => 'OFF',
            'intensity_percent' => 0,
            'is_active' => true,
        ]);

        // Noisy analog LDR (100.0 lx) + dark digital BH1750 (4.5 lx) + normal current (0.13 A)
        $response = $this->postJson('/api/telemetry', [
            'controller_device_id' => 'CTRL-DUAL-001',
            'gateway_id' => 'GW-ESP32-01',
            'lux_value' => 100.0,
            'lamp_lux_value' => 4.5,
            'activity_detected' => false,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.13,
            'power_watt' => 28.6,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.lux_value', 4.5)
            ->assertJsonPath('data.lamp_lux_value', 4.5)
            ->assertJsonPath('data.power_status', 'ON')
            ->assertJsonPath('data.intensity_percent', 30)
            ->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseHas('lamps', [
            'id' => $lamp->id,
            'lux_value' => 4.50,
            'lamp_lux_value' => 4.50,
            'power_status' => 'ON',
            'intensity_percent' => 30,
        ]);

        $this->assertDatabaseHas('sensor_readings', [
            'lamp_id' => $lamp->id,
            'lux_value' => 4.50,
            'lamp_lux_value' => 4.50,
        ]);
    }

    public function test_dark_bh1750_with_zero_current_triggers_lamp_outage_fault_ticket(): void
    {
        $lamp = Lamp::factory()->create([
            'controller_device_id' => 'CTRL-DUAL-002',
            'power_status' => 'ON',
            'intensity_percent' => 100,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/telemetry', [
            'controller_device_id' => 'CTRL-DUAL-002',
            'gateway_id' => 'GW-ESP32-01',
            'lux_value' => 8.0,
            'lamp_lux_value' => 4.5,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
            'power_watt' => 0.0,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.power_status', 'ON')
            ->assertJsonPath('meta.fault_detected', true)
            ->assertJsonPath('meta.fault_ticket.fault_type', FaultType::LampOutage->value)
            ->assertJsonPath('meta.fault_ticket.severity', 'HIGH');

        $this->assertSame(1, FaultTicket::where('lamp_id', $lamp->id)->count());
    }
}
