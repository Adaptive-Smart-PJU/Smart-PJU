<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RecapPeriodType;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Models\SensorReading;
use App\Models\SensorReadingHistory;
use App\Services\EnergyCalculationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnergyCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_adaptive_vs_always_bright_energy_consumption_in_wh_and_kwh(): void
    {
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-ENG-001',
            'nominal_power_watt' => 100.0,
        ]);

        $this->recordHistory($lamp, 'ON', 100, 100.0, '2026-12-06 18:00:00');
        $this->recordHistory($lamp, 'ON', 30, 30.0, '2026-12-06 20:00:00');
        $this->recordHistory($lamp, 'OFF', 0, 0.0, '2026-12-06 22:00:00');

        $service = app(EnergyCalculationService::class);
        $metrics = $service->calculateLampPeriodEnergy(
            $lamp,
            Carbon::parse('2026-12-06 00:00:00'),
            Carbon::parse('2026-12-06 23:59:59'),
            1500.0,
        );

        $this->assertSame(240, $metrics['operating_minutes']);
        $this->assertSame(4.0, $metrics['operating_hours']);
        $this->assertSame(3, $metrics['reading_count']);
        $this->assertSame(260.0, $metrics['actual_energy_wh']);
        $this->assertSame(0.26, $metrics['actual_energy_kwh']);
        $this->assertSame(400.0, $metrics['baseline_energy_wh']);
        $this->assertSame(0.4, $metrics['baseline_energy_kwh']);
        $this->assertSame(140.0, $metrics['saved_energy_wh']);
        $this->assertSame(0.14, $metrics['saved_energy_kwh']);
        $this->assertSame(35.0, $metrics['saving_percentage']);
        $this->assertSame(210.0, $metrics['estimated_cost_savings_idr']);
    }

    public function test_returns_zero_energy_metrics_when_no_readings_exist_in_period(): void
    {
        $lamp = Lamp::factory()->create([
            'nominal_power_watt' => 100.0,
        ]);

        $service = app(EnergyCalculationService::class);
        $metrics = $service->calculateLampPeriodEnergy(
            $lamp,
            Carbon::parse('2026-12-06 00:00:00'),
            Carbon::parse('2026-12-06 23:59:59'),
        );

        $this->assertSame(0, $metrics['operating_minutes']);
        $this->assertSame(0.0, $metrics['actual_energy_wh']);
        $this->assertSame(0.0, $metrics['baseline_energy_wh']);
        $this->assertSame(0.0, $metrics['saved_energy_kwh']);
        $this->assertSame(0.0, $metrics['saving_percentage']);
    }

    public function test_persists_daily_and_monthly_energy_recaps_idempotently_with_aggregate_scope(): void
    {
        $lampA = Lamp::factory()->create([
            'lamp_code' => 'PJU-ENG-A',
            'nominal_power_watt' => 100.0,
        ]);
        $lampB = Lamp::factory()->create([
            'lamp_code' => 'PJU-ENG-B',
            'nominal_power_watt' => 100.0,
        ]);

        // Day 1: Lamp A operates 2h at 50W (100 Wh actual vs 200 Wh baseline)
        $this->recordHistory($lampA, 'ON', 50, 50.0, '2026-12-05 18:00:00');
        $this->recordHistory($lampA, 'OFF', 0, 0.0, '2026-12-05 20:00:00');

        // Day 2: Lamp B operates 2h at 30W (60 Wh actual vs 200 Wh baseline)
        $this->recordHistory($lampB, 'ON', 30, 30.0, '2026-12-06 18:00:00');
        $this->recordHistory($lampB, 'OFF', 0, 0.0, '2026-12-06 20:00:00');

        $service = app(EnergyCalculationService::class);
        $service->recalculateAndStore(RecapPeriodType::Daily, Carbon::parse('2026-12-05'));
        $service->recalculateAndStore(RecapPeriodType::Daily, Carbon::parse('2026-12-05'));
        $service->recalculateAndStore(RecapPeriodType::Monthly, Carbon::parse('2026-12-06'));

        // Day 1 has 3 rows (lamp A, lamp B, ALL); Monthly has 3 rows (lamp A, lamp B, ALL) -> 6 total, no duplicates
        $this->assertSame(6, EnergyRecap::query()->count());

        $monthlyAggregate = EnergyRecap::query()
            ->monthly()
            ->aggregate()
            ->firstOrFail();

        $this->assertSame('ALL', $monthlyAggregate->scope_key);
        $this->assertSame(240, $monthlyAggregate->operating_minutes);
        $this->assertSame(160.0, $monthlyAggregate->actual_energy_wh);
        $this->assertSame(0.16, $monthlyAggregate->actual_energy_kwh);
        $this->assertSame(400.0, $monthlyAggregate->baseline_energy_wh);
        $this->assertSame(0.4, $monthlyAggregate->baseline_energy_kwh);
        $this->assertSame(240.0, $monthlyAggregate->saved_energy_wh);
        $this->assertSame(0.24, $monthlyAggregate->saved_energy_kwh);
        $this->assertSame(60.0, $monthlyAggregate->saving_percentage);
        $this->assertSame(360.0, $monthlyAggregate->estimated_cost_savings_idr);
    }

    public function test_falls_back_to_sensor_readings_when_history_records_are_absent(): void
    {
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-FALLBACK-01',
            'nominal_power_watt' => 100.0,
        ]);

        // Insert into sensor_readings directly without triggering SensorReadingObserver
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
                'recorded_at' => '2026-12-06 19:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'lamp_id' => $lamp->id,
                'gateway_id' => 'GW-TELU-01',
                'lux_value' => 60.0,
                'activity_detected' => false,
                'voltage_volt' => 220.0,
                'current_ampere' => 0.0,
                'power_watt' => 0.0,
                'power_status' => 'OFF',
                'intensity_percent' => 0,
                'recorded_at' => '2026-12-06 20:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertSame(0, SensorReadingHistory::query()->count());
        $this->assertSame(2, SensorReading::query()->count());

        $service = app(EnergyCalculationService::class);
        $metrics = $service->calculateLampPeriodEnergy(
            $lamp,
            Carbon::parse('2026-12-06 00:00:00'),
            Carbon::parse('2026-12-06 23:59:59'),
        );

        $this->assertSame(60, $metrics['operating_minutes']);
        $this->assertSame(30.0, $metrics['actual_energy_wh']);
        $this->assertSame(100.0, $metrics['baseline_energy_wh']);
        $this->assertSame(70.0, $metrics['saving_percentage']);
    }

    public function test_artisan_command_generates_daily_and_monthly_recaps_and_rejects_invalid_period(): void
    {
        $lamp = Lamp::factory()->create(['nominal_power_watt' => 100.0]);

        $this->recordHistory($lamp, 'ON', 40, 40.0, '2026-12-07 18:00:00');
        $this->recordHistory($lamp, 'OFF', 0, 0.0, '2026-12-07 19:00:00');

        $this->artisan('energy:recap', [
            '--period' => 'daily',
            '--date' => '2026-12-07',
        ])->assertExitCode(0);

        $this->artisan('energy:recap', [
            '--period' => 'monthly',
            '--date' => '2026-12-07',
        ])->assertExitCode(0);

        $this->artisan('energy:recap', [
            '--period' => 'weekly',
        ])->assertExitCode(1);

        $this->assertDatabaseHas('energy_recaps', [
            'period_type' => RecapPeriodType::Daily->value,
            'scope_key' => 'ALL',
            'actual_energy_wh' => 40.0,
            'baseline_energy_wh' => 100.0,
        ]);

        $this->assertDatabaseHas('energy_recaps', [
            'period_type' => RecapPeriodType::Monthly->value,
            'scope_key' => 'ALL',
            'saved_energy_wh' => 60.0,
        ]);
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
