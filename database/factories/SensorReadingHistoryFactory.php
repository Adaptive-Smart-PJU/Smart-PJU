<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SensorHistoryEventSource;
use App\Models\Lamp;
use App\Models\SensorReading;
use App\Models\SensorReadingHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensorReadingHistory>
 */
class SensorReadingHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lamp_id' => Lamp::factory(),
            'sensor_reading_id' => SensorReading::factory(),
            'lamp_code' => function (array $attributes): string {
                return (string) (Lamp::query()->whereKey($attributes['lamp_id'])->value('lamp_code') ?? 'PJU-HIST-001');
            },
            'controller_device_id' => function (array $attributes): string {
                return (string) (Lamp::query()->whereKey($attributes['lamp_id'])->value('controller_device_id') ?? 'CTRL-HIST-001');
            },
            'gateway_id' => 'GW-TELU-01',
            'event_source' => SensorHistoryEventSource::GatewayTelemetry,
            'lux_value' => 14.5,
            'activity_detected' => true,
            'voltage_volt' => 220.5,
            'current_ampere' => 0.45,
            'power_watt' => 99.23,
            'power_status' => 'ON',
            'intensity_percent' => 100,
            'connectivity_status' => 'ONLINE',
            'recorded_at' => now(),
        ];
    }

    public function fromPowerStatusEvaluation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sensor_reading_id' => null,
            'event_source' => SensorHistoryEventSource::PowerStatusUpdate,
        ]);
    }

    public function fromAdaptiveIntensityEvaluation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sensor_reading_id' => null,
            'event_source' => SensorHistoryEventSource::AdaptiveIntensityUpdate,
        ]);
    }
}
