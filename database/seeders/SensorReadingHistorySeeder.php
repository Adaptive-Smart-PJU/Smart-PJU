<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SensorHistoryEventSource;
use App\Models\Lamp;
use App\Models\SensorReadingHistory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SensorReadingHistorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lamps = Lamp::query()->orderBy('id')->take(2)->get();

        if ($lamps->isEmpty()) {
            $lamps = Lamp::factory()->count(2)->create();
        }

        $baseTime = now()->startOfHour();

        foreach ($lamps as $index => $lamp) {
            $entries = [
                [
                    'recorded_at' => $baseTime->copy()->subHours(6 - $index),
                    'event_source' => SensorHistoryEventSource::GatewayTelemetry,
                    'lux_value' => 18.40,
                    'activity_detected' => true,
                    'voltage_volt' => 221.00,
                    'current_ampere' => 0.450,
                    'power_watt' => 99.45,
                    'power_status' => 'ON',
                    'intensity_percent' => 100,
                ],
                [
                    'recorded_at' => $baseTime->copy()->subHours(4 - $index),
                    'event_source' => SensorHistoryEventSource::AdaptiveIntensityUpdate,
                    'lux_value' => 14.20,
                    'activity_detected' => false,
                    'voltage_volt' => 220.50,
                    'current_ampere' => 0.135,
                    'power_watt' => 29.77,
                    'power_status' => 'ON',
                    'intensity_percent' => 30,
                ],
                [
                    'recorded_at' => $baseTime->copy()->subHours(2 - $index),
                    'event_source' => SensorHistoryEventSource::PowerStatusUpdate,
                    'lux_value' => 58.00,
                    'activity_detected' => false,
                    'voltage_volt' => 221.80,
                    'current_ampere' => 0.000,
                    'power_watt' => 0.00,
                    'power_status' => 'OFF',
                    'intensity_percent' => 0,
                ],
            ];

            foreach ($entries as $entry) {
                SensorReadingHistory::firstOrCreate(
                    [
                        'lamp_id' => $lamp->id,
                        'event_source' => $entry['event_source']->value,
                        'recorded_at' => $entry['recorded_at'],
                    ],
                    [
                        'sensor_reading_id' => null,
                        'lamp_code' => $lamp->lamp_code,
                        'controller_device_id' => $lamp->controller_device_id,
                        'gateway_id' => 'GW-TELU-01',
                        'lux_value' => $entry['lux_value'],
                        'activity_detected' => $entry['activity_detected'],
                        'voltage_volt' => $entry['voltage_volt'],
                        'current_ampere' => $entry['current_ampere'],
                        'power_watt' => $entry['power_watt'],
                        'power_status' => $entry['power_status'],
                        'intensity_percent' => $entry['intensity_percent'],
                        'connectivity_status' => 'ONLINE',
                    ],
                );
            }
        }
    }
}
