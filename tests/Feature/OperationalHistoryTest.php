<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ConfigurationChangeAction;
use App\Enums\SensorHistoryEventSource;
use App\Models\ConfigurationHistory;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\SensorReading;
use App\Models\SensorReadingHistory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingesting_gateway_telemetry_automatically_records_sensor_reading_history(): void
    {
        $this->travelTo('2026-12-01 18:30:00');

        $lamp = Lamp::factory()->turnedOff()->create([
            'lamp_code' => 'PJU-HIST-001',
            'controller_device_id' => 'CTRL-HIST-001',
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
        ]);

        $response = $this->postJson(route('api.telemetry.store'), [
            'controller_device_id' => 'CTRL-HIST-001',
            'gateway_id' => 'GW-TELU-02',
            'lux_value' => 10.5,
            'activity_detected' => true,
            'voltage_volt' => 221.0,
            'current_ampere' => 0.450,
        ]);

        $response->assertCreated();

        $reading = SensorReading::query()->firstOrFail();
        $history = SensorReadingHistory::query()->firstOrFail();

        $this->assertTrue($history->lamp->is($lamp));
        $this->assertTrue($history->sensorReading->is($reading));
        $this->assertSame('PJU-HIST-001', $history->lamp_code);
        $this->assertSame('CTRL-HIST-001', $history->controller_device_id);
        $this->assertSame('GW-TELU-02', $history->gateway_id);
        $this->assertSame(SensorHistoryEventSource::GatewayTelemetry, $history->event_source);
        $this->assertSame(10.5, $history->lux_value);
        $this->assertTrue($history->activity_detected);
        $this->assertSame('ON', $history->power_status);
        $this->assertSame(100, $history->intensity_percent);
        $this->assertSame('2026-12-01 18:30:00', $history->recorded_at->format('Y-m-d H:i:s'));
    }

    public function test_power_status_and_adaptive_intensity_updates_record_chronological_sensor_histories(): void
    {
        $lamp = Lamp::factory()->turnedOff()->create([
            'lamp_code' => 'PJU-CHRON-001',
            'activity_detected' => true,
        ]);
        OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
        ]);

        $this->travelTo('2026-12-01 18:00:00');
        $powerResponse = $this->patchJson(route('api.lamps.power-status', $lamp), [
            'lux_value' => 12.0,
        ]);

        $this->travelTo('2026-12-01 18:15:00');
        $intensityResponse = $this->patchJson(route('api.lamps.intensity', $lamp), [
            'activity_detected' => false,
        ]);

        $powerResponse->assertOk();
        $intensityResponse->assertOk();

        $histories = $lamp->sensorReadingHistories()->chronological()->get();

        $this->assertCount(2, $histories);
        $this->assertSame(SensorHistoryEventSource::PowerStatusUpdate, $histories[0]->event_source);
        $this->assertSame('ON', $histories[0]->power_status);
        $this->assertSame(100, $histories[0]->intensity_percent);
        $this->assertSame(12.0, $histories[0]->lux_value);
        $this->assertSame('2026-12-01 18:00:00', $histories[0]->recorded_at->format('Y-m-d H:i:s'));

        $this->assertSame(SensorHistoryEventSource::AdaptiveIntensityUpdate, $histories[1]->event_source);
        $this->assertSame('ON', $histories[1]->power_status);
        $this->assertSame(30, $histories[1]->intensity_percent);
        $this->assertFalse($histories[1]->activity_detected);
        $this->assertSame('2026-12-01 18:15:00', $histories[1]->recorded_at->format('Y-m-d H:i:s'));
    }

    public function test_creating_operation_parameter_automatically_records_created_configuration_history(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-CFG-001']);

        $response = $this->actingAs($pengelola)->post(route('operation-parameters.store'), [
            'lamp_id' => $lamp->id,
            'profile_name' => 'Profil Hemat Malam',
            'lux_threshold' => 22.5,
            'hysteresis_lux' => 12.0,
            'dim_intensity_percent' => 25,
            'bright_intensity_percent' => 95,
            'energy_saving_start_time' => '21:30',
            'energy_saving_end_time' => '05:00',
        ]);

        $response->assertRedirect(route('dashboard'));

        $history = ConfigurationHistory::query()->firstOrFail();

        $this->assertTrue($history->lamp->is($lamp));
        $this->assertTrue($history->changedByUser->is($pengelola));
        $this->assertSame('PJU-CFG-001', $history->lamp_code);
        $this->assertSame('Profil Hemat Malam', $history->profile_name);
        $this->assertSame(ConfigurationChangeAction::Created, $history->action);
        $this->assertNull($history->previous_values);
        $this->assertSame(22.5, (float) $history->new_values['lux_threshold']);
        $this->assertSame(25, (int) $history->new_values['dim_intensity_percent']);
        $this->assertContains('lux_threshold', $history->changed_fields);
    }

    public function test_updating_and_resetting_operation_parameter_records_audit_trail_with_previous_and_new_values(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-CFG-002']);

        $this->travelTo('2026-12-01 09:00:00');
        $parameter = OperationParameter::factory()->create([
            'lamp_id' => $lamp->id,
            'profile_name' => 'Profil Awal',
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
            'energy_saving_start_time' => '22:00',
            'energy_saving_end_time' => '05:00',
            'is_custom' => true,
        ]);

        $this->travelTo('2026-12-01 10:00:00');
        $updateResponse = $this->actingAs($pengelola)->put(route('operation-parameters.update', $parameter), [
            'profile_name' => 'Profil Lapangan Diperbarui',
            'lux_threshold' => 35.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 45,
            'bright_intensity_percent' => 100,
            'energy_saving_start_time' => '22:00',
            'energy_saving_end_time' => '05:00',
        ]);

        $this->travelTo('2026-12-01 11:00:00');
        $resetResponse = $this->actingAs($pengelola)->delete(route('operation-parameters.destroy', $parameter));

        $updateResponse->assertRedirect(route('dashboard'));
        $resetResponse->assertRedirect(route('dashboard'));

        $histories = $parameter->configurationHistories()->chronological()->get();

        $this->assertCount(3, $histories);
        $this->assertSame(ConfigurationChangeAction::Created, $histories[0]->action);

        $updatedLog = $histories[1];
        $this->assertSame(ConfigurationChangeAction::Updated, $updatedLog->action);
        $this->assertTrue($updatedLog->changedByUser->is($pengelola));
        $this->assertSame(['profile_name', 'lux_threshold', 'dim_intensity_percent'], $updatedLog->changed_fields);
        $this->assertSame(25, $updatedLog->previous_values['lux_threshold']);
        $this->assertSame(35, $updatedLog->new_values['lux_threshold']);
        $this->assertSame(30, $updatedLog->previous_values['dim_intensity_percent']);
        $this->assertSame(45, $updatedLog->new_values['dim_intensity_percent']);

        $resetLog = $histories[2];
        $this->assertSame(ConfigurationChangeAction::ResetToDefault, $resetLog->action);
        $this->assertTrue($resetLog->changedByUser->is($pengelola));
        $this->assertTrue($resetLog->previous_values['is_custom']);
        $this->assertFalse($resetLog->new_values['is_custom']);
        $this->assertSame('Profil Bawaan Aman (Default)', $resetLog->new_values['profile_name']);
    }

    public function test_updating_operation_parameter_without_tracked_changes_does_not_create_duplicate_history(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $parameter = OperationParameter::factory()->create([
            'profile_name' => 'Profil Stabil',
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
            'energy_saving_start_time' => '22:00',
            'energy_saving_end_time' => '05:00',
            'is_custom' => true,
        ]);

        $response = $this->actingAs($pengelola)->put(route('operation-parameters.update', $parameter), [
            'profile_name' => 'Profil Stabil',
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
            'energy_saving_start_time' => '22:00',
            'energy_saving_end_time' => '05:00',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertCount(1, $parameter->configurationHistories()->get());
    }

    public function test_deleting_lamp_preserves_sensor_and_configuration_history_snapshots(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-AUDIT-99']);
        OperationParameter::factory()->create(['lamp_id' => $lamp->id]);
        SensorReading::factory()->create(['lamp_id' => $lamp->id]);

        $response = $this->actingAs($pengelola)->delete(route('lamps.destroy', $lamp));

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('lamps', ['id' => $lamp->id]);
        $this->assertDatabaseHas('sensor_reading_histories', [
            'lamp_id' => null,
            'lamp_code' => 'PJU-AUDIT-99',
        ]);
        $this->assertDatabaseHas('configuration_histories', [
            'lamp_id' => null,
            'lamp_code' => 'PJU-AUDIT-99',
        ]);
    }

    public function test_database_seeder_populates_sensor_and_configuration_histories(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, SensorReadingHistory::query()->count());
        $this->assertGreaterThan(0, ConfigurationHistory::query()->count());
    }
}
