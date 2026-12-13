<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lamp;
use App\Models\SensorReadingHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnergyRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_zeroed_summary_and_no_division_by_zero_when_data_is_empty(): void
    {
        $this->travelTo('2026-12-13 12:00:00');

        $emptyDbResponse = $this->getJson(route('api.energy-recap'));

        $emptyDbResponse->assertOk()
            ->assertJsonPath('filters.period', 'daily')
            ->assertJsonPath('filters.start_date', '2026-12-07')
            ->assertJsonPath('filters.end_date', '2026-12-13')
            ->assertJsonPath('summary.total_baseline_kwh', 0)
            ->assertJsonPath('summary.total_adaptive_kwh', 0)
            ->assertJsonPath('summary.energy_saved_kwh', 0)
            ->assertJsonPath('summary.efficiency_percentage', 0)
            ->assertJsonCount(7, 'chart_data');

        Lamp::factory()->create(['nominal_power_watt' => 100.0]);

        $noReadingsResponse = $this->getJson(route('api.energy-recap', [
            'period' => 'daily',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
        ]));

        $noReadingsResponse->assertOk()
            ->assertJsonPath('summary.total_baseline_kwh', 0)
            ->assertJsonPath('summary.total_adaptive_kwh', 0)
            ->assertJsonPath('summary.energy_saved_kwh', 0)
            ->assertJsonPath('summary.efficiency_percentage', 0)
            ->assertJsonCount(3, 'chart_data');
    }

    /**
     * @return array<string, array{period: string, startDate: string, endDate: string, expectedBuckets: int, firstLabel: string, lastLabel: string}>
     */
    public static function periodProvider(): array
    {
        return [
            'daily' => [
                'period' => 'daily',
                'startDate' => '2026-12-01',
                'endDate' => '2026-12-03',
                'expectedBuckets' => 3,
                'firstLabel' => '2026-12-01',
                'lastLabel' => '2026-12-03',
            ],
            'weekly' => [
                'period' => 'weekly',
                'startDate' => '2026-11-30',
                'endDate' => '2026-12-13',
                'expectedBuckets' => 2,
                'firstLabel' => '2026-11-30 - 2026-12-06',
                'lastLabel' => '2026-12-07 - 2026-12-13',
            ],
            'monthly' => [
                'period' => 'monthly',
                'startDate' => '2026-11-01',
                'endDate' => '2026-12-31',
                'expectedBuckets' => 2,
                'firstLabel' => '2026-11',
                'lastLabel' => '2026-12',
            ],
        ];
    }

    #[DataProvider('periodProvider')]
    public function test_filters_energy_recap_by_period_type(
        string $period,
        string $startDate,
        string $endDate,
        int $expectedBuckets,
        string $firstLabel,
        string $lastLabel,
    ): void {
        $lamp = Lamp::factory()->create(['nominal_power_watt' => 100.0]);
        $this->recordHistory($lamp, 'ON', 30, 30.0, '2026-12-01 18:00:00');
        $this->recordHistory($lamp, 'OFF', 0, 0.0, '2026-12-01 20:00:00');

        $response = $this->getJson(route('api.energy-recap', [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $response->assertOk()
            ->assertJsonPath('filters.period', $period)
            ->assertJsonPath('filters.start_date', $startDate)
            ->assertJsonPath('filters.end_date', $endDate)
            ->assertJsonPath('summary.total_baseline_kwh', 0.2)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.06)
            ->assertJsonPath('summary.energy_saved_kwh', 0.14)
            ->assertJsonPath('summary.efficiency_percentage', 70)
            ->assertJsonCount($expectedBuckets, 'chart_data')
            ->assertJsonPath('chart_data.0.label', $firstLabel)
            ->assertJsonPath('chart_data.'.($expectedBuckets - 1).'.label', $lastLabel);
    }

    public function test_calculates_accurate_always_bright_vs_adaptive_difference_across_lamps_and_midnight(): void
    {
        // Lamp A (100W nominal): 22:00..02:00 (4h) at 40W => 200 Wh/80 Wh on Dec 6 + 200 Wh/80 Wh on Dec 7
        $lampA = Lamp::factory()->create([
            'lamp_code' => 'PJU-ACC-A',
            'nominal_power_watt' => 100.0,
        ]);
        $this->recordHistory($lampA, 'ON', 40, 40.0, '2026-12-06 22:00:00');
        $this->recordHistory($lampA, 'OFF', 0, 0.0, '2026-12-07 02:00:00');

        // Lamp B (150W nominal): 18:00..20:00 (2h) at 150W + 20:00..22:00 (2h) at 45W => 600 Wh baseline, 390 Wh adaptive on Dec 7
        $lampB = Lamp::factory()->create([
            'lamp_code' => 'PJU-ACC-B',
            'nominal_power_watt' => 150.0,
        ]);
        $this->recordHistory($lampB, 'ON', 100, 150.0, '2026-12-07 18:00:00');
        $this->recordHistory($lampB, 'ON', 30, 45.0, '2026-12-07 20:00:00');
        $this->recordHistory($lampB, 'OFF', 0, 0.0, '2026-12-07 22:00:00');

        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'daily',
            'start_date' => '2026-12-06',
            'end_date' => '2026-12-07',
        ]));

        $response->assertOk()
            ->assertJsonPath('summary.total_baseline_kwh', 1)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.55)
            ->assertJsonPath('summary.energy_saved_kwh', 0.45)
            ->assertJsonPath('summary.efficiency_percentage', 45)
            ->assertJsonCount(2, 'chart_data')
            ->assertJsonPath('chart_data.0.label', '2026-12-06')
            ->assertJsonPath('chart_data.0.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.0.adaptive_kwh', 0.08)
            ->assertJsonPath('chart_data.0.saved_kwh', 0.12)
            ->assertJsonPath('chart_data.0.efficiency_percentage', 60)
            ->assertJsonPath('chart_data.1.label', '2026-12-07')
            ->assertJsonPath('chart_data.1.baseline_kwh', 0.8)
            ->assertJsonPath('chart_data.1.adaptive_kwh', 0.47)
            ->assertJsonPath('chart_data.1.saved_kwh', 0.33)
            ->assertJsonPath('chart_data.1.efficiency_percentage', 41.25);
    }

    public function test_filters_energy_recap_by_specific_lamp_id(): void
    {
        $lampA = Lamp::factory()->create(['nominal_power_watt' => 100.0]);
        $lampB = Lamp::factory()->create(['nominal_power_watt' => 100.0]);

        $this->recordHistory($lampA, 'ON', 30, 30.0, '2026-12-07 18:00:00');
        $this->recordHistory($lampA, 'OFF', 0, 0.0, '2026-12-07 20:00:00');

        $this->recordHistory($lampB, 'ON', 80, 80.0, '2026-12-07 18:00:00');
        $this->recordHistory($lampB, 'OFF', 0, 0.0, '2026-12-07 20:00:00');

        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'daily',
            'start_date' => '2026-12-07',
            'end_date' => '2026-12-07',
            'lamp_id' => $lampA->id,
        ]));

        $response->assertOk()
            ->assertJsonPath('filters.lamp_id', $lampA->id)
            ->assertJsonPath('summary.total_baseline_kwh', 0.2)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.06)
            ->assertJsonPath('summary.energy_saved_kwh', 0.14)
            ->assertJsonPath('summary.efficiency_percentage', 70);
    }

    public function test_falls_back_to_sensor_readings_table_when_history_is_empty(): void
    {
        $lamp = Lamp::factory()->create(['nominal_power_watt' => 100.0]);

        DB::table('sensor_readings')->insert([
            [
                'lamp_id' => $lamp->id,
                'gateway_id' => 'GW-TELU-01',
                'lux_value' => 12.0,
                'activity_detected' => false,
                'voltage_volt' => 220.0,
                'current_ampere' => 0.136,
                'power_watt' => 30.0,
                'power_status' => 'ON',
                'intensity_percent' => 30,
                'recorded_at' => '2026-12-08 18:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'lamp_id' => $lamp->id,
                'gateway_id' => 'GW-TELU-01',
                'lux_value' => 65.0,
                'activity_detected' => false,
                'voltage_volt' => 220.0,
                'current_ampere' => 0.0,
                'power_watt' => 0.0,
                'power_status' => 'OFF',
                'intensity_percent' => 0,
                'recorded_at' => '2026-12-08 20:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'daily',
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-08',
        ]));

        $response->assertOk()
            ->assertJsonPath('summary.total_baseline_kwh', 0.2)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.06)
            ->assertJsonPath('summary.energy_saved_kwh', 0.14)
            ->assertJsonPath('summary.efficiency_percentage', 70);
    }

    public function test_rejects_invalid_filter_parameters_with_422(): void
    {
        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'hourly',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-05',
            'lamp_id' => 999999,
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['period', 'end_date', 'lamp_id']);
    }

    private function recordHistory(
        Lamp $lamp,
        string $powerStatus,
        int $intensityPercent,
        float $powerWatt,
        string $recordedAt,
    ): SensorReadingHistory {
        return SensorReadingHistory::factory()->create([
            'lamp_id' => $lamp->id,
            'sensor_reading_id' => null,
            'lamp_code' => $lamp->lamp_code,
            'power_status' => $powerStatus,
            'intensity_percent' => $intensityPercent,
            'power_watt' => $powerWatt,
            'recorded_at' => $recordedAt,
        ]);
    }
}
