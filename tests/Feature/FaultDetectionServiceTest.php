<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FaultType;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultDetectionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_with_zero_current_while_on_creates_lamp_outage_ticket_and_dispatches_notification(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'lamp_code' => 'PJU-DET-001',
            'controller_device_id' => 'CTRL-DET-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $response = $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-DET-001',
            'gateway_id' => 'GW-TELU-01',
            'lux_value' => 8.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.power_status', 'ON')
            ->assertJsonPath('meta.fault_detected', true)
            ->assertJsonPath('meta.fault_ticket.fault_type', FaultType::LampOutage->value)
            ->assertJsonPath('meta.fault_ticket.severity', 'HIGH')
            ->assertJsonPath('meta.fault_ticket.status', TicketStatus::Open->value);

        $ticket = FaultTicket::query()->sole();
        $this->assertSame($lamp->id, $ticket->lamp_id);
        $this->assertNull($ticket->reported_by);
        $this->assertSame(FaultType::LampOutage->value, $ticket->fault_type);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertStringContainsString('0.000 A', $ticket->title);

        $log = FaultNotificationLog::query()->sole();
        $this->assertSame($ticket->id, $log->fault_ticket_id);
        $this->assertSame(NotificationStatus::Sent, $log->status);
    }

    public function test_telemetry_with_low_nonzero_current_while_on_creates_low_current_ticket(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-LOW-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $response = $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-LOW-001',
            'lux_value' => 10.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.02,
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.fault_detected', true)
            ->assertJsonPath('meta.fault_ticket.fault_type', FaultType::LowCurrent->value)
            ->assertJsonPath('meta.fault_ticket.severity', 'MEDIUM');

        $this->assertDatabaseHas('fault_tickets', [
            'lamp_id' => $lamp->id,
            'fault_type' => FaultType::LowCurrent->value,
            'severity' => 'MEDIUM',
            'status' => TicketStatus::Open->value,
        ]);
    }

    public function test_telemetry_with_normal_or_dimmed_current_while_on_does_not_create_fault_ticket(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-OK-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-OK-001',
            'lux_value' => 10.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.45,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', false);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-OK-001',
            'lux_value' => 10.0,
            'activity_detected' => false,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.135,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseCount('fault_tickets', 0);
    }

    public function test_telemetry_with_zero_current_while_off_does_not_create_fault_ticket(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-DAY-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $response = $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-DAY-001',
            'lux_value' => 80.0,
            'activity_detected' => false,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.power_status', 'OFF')
            ->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseCount('fault_tickets', 0);
    }

    public function test_inactive_lamp_does_not_create_fault_ticket(): void
    {
        $lamp = Lamp::factory()->inactive()->create([
            'controller_device_id' => 'CTRL-INACT-001',
        ]);

        $response = $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-INACT-001',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseCount('fault_tickets', 0);
    }

    public function test_consecutive_abnormal_telemetry_does_not_duplicate_unresolved_electrical_ticket(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-DUP-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-DUP-001',
            'lux_value' => 8.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', true);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-DUP-001',
            'lux_value' => 8.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', false);

        $this->assertDatabaseCount('fault_tickets', 1);
    }

    public function test_new_fault_ticket_is_created_after_previous_electrical_ticket_is_resolved(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-RES-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        FaultTicket::factory()->resolved()->create([
            'lamp_id' => $lamp->id,
            'fault_type' => FaultType::LampOutage->value,
        ]);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-RES-001',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', true);

        $this->assertDatabaseCount('fault_tickets', 2);
    }

    public function test_web_gateway_simulator_creates_fault_ticket_and_flashes_ticket_code(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->turnedOff()->create([
            'lamp_code' => 'PJU-SIM-46',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $response = $this->actingAs($pengelola)->post(route('telemetry.simulate'), [
            'lamp_id' => $lamp->id,
            'gateway_id' => 'GW-TELU-01',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ]);

        $ticket = FaultTicket::query()->sole();

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status', fn (string $status): bool => str_contains($status, $ticket->ticket_code));
    }

    public function test_auto_detected_electrical_fault_ticket_auto_resolves_when_lamp_recovers_normal_current(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-AUTO-RES-01',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-AUTO-RES-01',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.0,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', true);

        $ticket = FaultTicket::query()->sole();
        $this->assertSame(TicketStatus::Open, $ticket->status);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-AUTO-RES-01',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.221,
        ])->assertCreated()->assertJsonPath('meta.fault_detected', false);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertDatabaseHas('ticket_follow_ups', [
            'fault_ticket_id' => $ticket->id,
            'technician_id' => null,
            'status_after' => TicketStatus::Resolved->value,
        ]);
    }

    public function test_manual_fault_ticket_is_not_auto_resolved_by_normal_telemetry(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->turnedOff()->create([
            'controller_device_id' => 'CTRL-MANUAL-01',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);

        $manualTicket = FaultTicket::factory()->open()->create([
            'lamp_id' => $lamp->id,
            'reported_by' => $pengelola->id,
            'fault_type' => FaultType::LampOutage->value,
        ]);

        $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-MANUAL-01',
            'lux_value' => 5.0,
            'activity_detected' => true,
            'voltage_volt' => 220.0,
            'current_ampere' => 0.45,
        ])->assertCreated();

        $this->assertSame(TicketStatus::Open, $manualTicket->fresh()->status);
    }
}
