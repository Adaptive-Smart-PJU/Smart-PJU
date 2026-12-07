<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ConfigurationChangeAction;
use App\Enums\SensorHistoryEventSource;
use App\Models\ConfigurationHistory;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\SensorReading;
use App\Models\SensorReadingHistory;

class OperationalHistoryService
{
    /**
     * Record a chronological sensor history entry from an ingested SensorReading.
     */
    public function recordSensorReading(
        SensorReading $reading,
        SensorHistoryEventSource $eventSource = SensorHistoryEventSource::GatewayTelemetry,
    ): SensorReadingHistory {
        $lamp = $reading->relationLoaded('lamp')
            ? $reading->lamp
            : Lamp::query()->find($reading->lamp_id);

        return SensorReadingHistory::create([
            'lamp_id' => $reading->lamp_id,
            'sensor_reading_id' => $reading->id,
            'lamp_code' => $lamp?->lamp_code ?? 'UNKNOWN',
            'controller_device_id' => $lamp?->controller_device_id,
            'gateway_id' => $reading->gateway_id,
            'event_source' => $eventSource,
            'lux_value' => (float) $reading->lux_value,
            'activity_detected' => (bool) $reading->activity_detected,
            'voltage_volt' => (float) $reading->voltage_volt,
            'current_ampere' => (float) $reading->current_ampere,
            'power_watt' => (float) $reading->power_watt,
            'power_status' => (string) $reading->power_status,
            'intensity_percent' => (int) $reading->intensity_percent,
            'connectivity_status' => $lamp?->connectivity_status ?? 'ONLINE',
            'recorded_at' => $reading->recorded_at ?? now(),
        ]);
    }

    /**
     * Record a chronological sensor history entry from a direct lamp telemetry update.
     */
    public function recordLampTelemetryEvent(
        Lamp $lamp,
        SensorHistoryEventSource $eventSource,
        string $gatewayId = 'GW-TELU-01',
    ): SensorReadingHistory {
        return SensorReadingHistory::create([
            'lamp_id' => $lamp->id,
            'sensor_reading_id' => null,
            'lamp_code' => $lamp->lamp_code,
            'controller_device_id' => $lamp->controller_device_id,
            'gateway_id' => $gatewayId,
            'event_source' => $eventSource,
            'lux_value' => (float) $lamp->lux_value,
            'activity_detected' => (bool) $lamp->activity_detected,
            'voltage_volt' => (float) $lamp->voltage_volt,
            'current_ampere' => (float) $lamp->current_ampere,
            'power_watt' => (float) $lamp->power_watt,
            'power_status' => (string) $lamp->power_status,
            'intensity_percent' => (int) $lamp->intensity_percent,
            'connectivity_status' => (string) $lamp->connectivity_status,
            'recorded_at' => $lamp->last_seen_at ?? now(),
        ]);
    }

    /**
     * Record an audit trail entry for an operation parameter configuration change.
     *
     * @param  array<int, string>|null  $changedFields
     * @param  array<string, mixed>|null  $previousValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function recordConfigurationChange(
        OperationParameter $parameter,
        ConfigurationChangeAction $action,
        ?array $previousValues,
        ?array $newValues,
        ?array $changedFields = null,
        ?int $changedBy = null,
    ): ConfigurationHistory {
        $lamp = $parameter->relationLoaded('lamp')
            ? $parameter->lamp
            : ($parameter->lamp_id !== null ? Lamp::query()->find($parameter->lamp_id) : null);

        $actorId = $changedBy;
        if ($actorId === null && auth()->check()) {
            $id = auth()->id();
            $actorId = is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
        }

        return ConfigurationHistory::create([
            'lamp_id' => $parameter->lamp_id,
            'operation_parameter_id' => $action === ConfigurationChangeAction::Deleted ? null : $parameter->id,
            'changed_by' => $actorId,
            'lamp_code' => $lamp?->lamp_code,
            'profile_name' => (string) $parameter->profile_name,
            'action' => $action,
            'changed_fields' => $changedFields,
            'previous_values' => $previousValues,
            'new_values' => $newValues,
            'recorded_at' => now(),
        ]);
    }
}
