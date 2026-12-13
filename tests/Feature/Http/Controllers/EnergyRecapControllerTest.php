<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\RecapPeriodType;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Models\SensorReadingHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnergyRecapControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengelola_generates_and_stores_daily_and_monthly_energy_recaps_via_endpoint(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-REC-01',
            'nominal_power_watt' => 100.0,
        ]);

        SensorReadingHistory::factory()->create([
            'lamp_id' => $lamp->id,
            'sensor_reading_id' => null,
            'lamp_code' => $lamp->lamp_code,
            'power_status' => 'ON',
            'power_watt' => 30.0,
            'recorded_at' => '2026-12-07 18:00:00',
        ]);
        SensorReadingHistory::factory()->create([
            'lamp_id' => $lamp->id,
            'sensor_reading_id' => null,
            'lamp_code' => $lamp->lamp_code,
            'power_status' => 'OFF',
            'power_watt' => 0.0,
            'recorded_at' => '2026-12-07 20:00:00',
        ]);

        $response = $this->actingAs($pengelola)->postJson(route('energy-recaps.store'), [
            'period_type' => RecapPeriodType::Daily->value,
            'period_date' => '2026-12-07',
            'tariff_per_kwh' => 1500,
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.period_type', RecapPeriodType::Daily->value)
            ->assertJsonPath('meta.stored_count', 2)
            ->assertJsonPath('data.0.actual_energy_wh', 60)
            ->assertJsonPath('data.0.baseline_energy_wh', 200)
            ->assertJsonPath('data.0.saved_energy_wh', 140)
            ->assertJsonPath('data.0.saving_percentage', 70);

        $this->assertDatabaseHas('energy_recaps', [
            'lamp_id' => $lamp->id,
            'scope_key' => 'LAMP-'.$lamp->id,
            'period_type' => RecapPeriodType::Daily->value,
            'actual_energy_kwh' => 0.06,
            'baseline_energy_kwh' => 0.2,
            'saved_energy_kwh' => 0.14,
            'saving_percentage' => 70.0,
        ]);

        $this->assertDatabaseHas('energy_recaps', [
            'lamp_id' => null,
            'scope_key' => 'ALL',
            'period_type' => RecapPeriodType::Daily->value,
        ]);
    }

    public function test_pengelola_lists_stored_energy_recaps_with_period_and_scope_filters(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        EnergyRecap::factory()->create([
            'lamp_id' => $lamp->id,
            'scope_key' => 'LAMP-'.$lamp->id,
            'period_type' => RecapPeriodType::Daily,
        ]);
        EnergyRecap::factory()->aggregate()->monthly()->create([
            'saving_percentage' => 42.5,
        ]);

        $response = $this->actingAs($pengelola)->getJson(route('energy-recaps.index', [
            'period_type' => RecapPeriodType::Monthly->value,
            'scope' => 'ALL',
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.period_type', RecapPeriodType::Monthly->value)
            ->assertJsonPath('data.0.scope_key', 'ALL')
            ->assertJsonPath('data.0.saving_percentage', 42.5)
            ->assertJsonPath('meta.total_records', 1);
    }

    public function test_teknisi_is_forbidden_from_generating_or_listing_energy_recaps(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $this->actingAs($teknisi)->getJson(route('energy-recaps.index'))->assertForbidden();
        $this->actingAs($teknisi)->postJson(route('energy-recaps.store'), [
            'period_type' => RecapPeriodType::Daily->value,
            'period_date' => '2026-12-07',
        ])->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_energy_recaps(): void
    {
        $this->getJson(route('energy-recaps.index'))->assertUnauthorized();
        $this->postJson(route('energy-recaps.store'), [
            'period_type' => RecapPeriodType::Daily->value,
            'period_date' => '2026-12-07',
        ])->assertUnauthorized();
    }

    public function test_validation_rejects_invalid_energy_recap_payload(): void
    {
        $pengelola = User::factory()->pengelola()->create();

        $response = $this->actingAs($pengelola)->postJson(route('energy-recaps.store'), [
            'period_type' => 'YEARLY',
            'period_date' => 'not-a-date',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['period_type', 'period_date']);
    }

    public function test_database_seeder_populates_daily_and_monthly_energy_recaps(): void
    {
        $this->seed();

        $this->assertDatabaseHas('energy_recaps', [
            'period_type' => RecapPeriodType::Daily->value,
            'scope_key' => 'ALL',
        ]);
        $this->assertDatabaseHas('energy_recaps', [
            'period_type' => RecapPeriodType::Monthly->value,
            'scope_key' => 'ALL',
        ]);
    }

    public function test_api_energy_recap_returns_daily_summary_and_chart_data_comparison(): void
    {
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-API-01',
            'nominal_power_watt' => 100.0,
        ]);

        // Day 1 (2026-12-06): 2h @ 100W + 2h @ 30W => Baseline 0.4 kWh, Adaptive 0.26 kWh
        $this->recordSensorHistory($lamp, 'ON', 100, 100.0, '2026-12-06 18:00:00');
        $this->recordSensorHistory($lamp, 'ON', 30, 30.0, '2026-12-06 20:00:00');
        $this->recordSensorHistory($lamp, 'OFF', 0, 0.0, '2026-12-06 22:00:00');

        // Day 2 (2026-12-07): 2h @ 40W => Baseline 0.2 kWh, Adaptive 0.08 kWh
        $this->recordSensorHistory($lamp, 'ON', 40, 40.0, '2026-12-07 18:00:00');
        $this->recordSensorHistory($lamp, 'OFF', 0, 0.0, '2026-12-07 20:00:00');

        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'daily',
            'start_date' => '2026-12-06',
            'end_date' => '2026-12-07',
        ]));

        $response->assertOk()
            ->assertJsonPath('filters.period', 'daily')
            ->assertJsonPath('filters.start_date', '2026-12-06')
            ->assertJsonPath('filters.end_date', '2026-12-07')
            ->assertJsonPath('summary.total_baseline_kwh', 0.6)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.34)
            ->assertJsonPath('summary.energy_saved_kwh', 0.26)
            ->assertJsonPath('summary.efficiency_percentage', 43.33)
            ->assertJsonCount(2, 'chart_data')
            ->assertJsonPath('chart_data.0.label', '2026-12-06')
            ->assertJsonPath('chart_data.0.baseline_kwh', 0.4)
            ->assertJsonPath('chart_data.0.adaptive_kwh', 0.26)
            ->assertJsonPath('chart_data.1.label', '2026-12-07')
            ->assertJsonPath('chart_data.1.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.1.adaptive_kwh', 0.08);
    }

    public function test_api_energy_recap_supports_weekly_and_monthly_periods(): void
    {
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-API-02',
            'nominal_power_watt' => 100.0,
        ]);

        $this->recordSensorHistory($lamp, 'ON', 50, 50.0, '2026-11-30 18:00:00');
        $this->recordSensorHistory($lamp, 'OFF', 0, 0.0, '2026-11-30 20:00:00');

        $this->recordSensorHistory($lamp, 'ON', 30, 30.0, '2026-12-07 18:00:00');
        $this->recordSensorHistory($lamp, 'OFF', 0, 0.0, '2026-12-07 20:00:00');

        $weeklyResponse = $this->getJson(route('api.energy-recap', [
            'period' => 'weekly',
            'start_date' => '2026-11-30',
            'end_date' => '2026-12-13',
        ]));

        $weeklyResponse->assertOk()
            ->assertJsonPath('filters.period', 'weekly')
            ->assertJsonCount(2, 'chart_data')
            ->assertJsonPath('chart_data.0.label', '2026-11-30 - 2026-12-06')
            ->assertJsonPath('chart_data.0.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.0.adaptive_kwh', 0.1)
            ->assertJsonPath('chart_data.1.label', '2026-12-07 - 2026-12-13')
            ->assertJsonPath('chart_data.1.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.1.adaptive_kwh', 0.06);

        $monthlyResponse = $this->getJson(route('api.energy-recap', [
            'period' => 'monthly',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
        ]));

        $monthlyResponse->assertOk()
            ->assertJsonPath('filters.period', 'monthly')
            ->assertJsonCount(2, 'chart_data')
            ->assertJsonPath('chart_data.0.label', '2026-11')
            ->assertJsonPath('chart_data.0.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.0.adaptive_kwh', 0.1)
            ->assertJsonPath('chart_data.1.label', '2026-12')
            ->assertJsonPath('chart_data.1.baseline_kwh', 0.2)
            ->assertJsonPath('chart_data.1.adaptive_kwh', 0.06)
            ->assertJsonPath('summary.total_baseline_kwh', 0.4)
            ->assertJsonPath('summary.total_adaptive_kwh', 0.16)
            ->assertJsonPath('summary.energy_saved_kwh', 0.24)
            ->assertJsonPath('summary.efficiency_percentage', 60);
    }

    public function test_api_energy_recap_handles_empty_data_safely_without_division_by_zero(): void
    {
        $this->travelTo('2026-12-13 10:00:00');

        $response = $this->getJson(route('api.energy-recap'));

        $response->assertOk()
            ->assertJsonPath('filters.period', 'daily')
            ->assertJsonPath('filters.start_date', '2026-12-07')
            ->assertJsonPath('filters.end_date', '2026-12-13')
            ->assertJsonPath('summary.total_baseline_kwh', 0)
            ->assertJsonPath('summary.total_adaptive_kwh', 0)
            ->assertJsonPath('summary.energy_saved_kwh', 0)
            ->assertJsonPath('summary.efficiency_percentage', 0)
            ->assertJsonCount(7, 'chart_data');
    }

    public function test_api_energy_recap_rejects_invalid_period_and_date_range_with_422(): void
    {
        $response = $this->getJson(route('api.energy-recap', [
            'period' => 'yearly',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['period', 'end_date']);
    }

    public function test_pengelola_can_view_energy_recap_dashboard_page_and_navigation_link(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-VIEW-01',
            'name' => 'Tiang Uji Energi',
        ]);

        $dashboardResponse = $this->actingAs($pengelola)->get(route('dashboard'));
        $dashboardResponse->assertOk()
            ->assertSee('Rekapitulasi Energi')
            ->assertSee(route('energy-recaps.index'), false);

        $pageResponse = $this->actingAs($pengelola)->get(route('energy-recaps.index'));
        $pageResponse->assertOk()
            ->assertSee('Laporan Rekapitulasi &amp; Penghematan Energi', false)
            ->assertSee('Mode Selalu Terang')
            ->assertSee('Mode Adaptif (Aktual)')
            ->assertSee('Estimasi Penghematan')
            ->assertSee('Efisiensi Energi')
            ->assertSee('energy-recap-chart')
            ->assertSee('PJU-VIEW-01')
            ->assertSee('/api/energy-recap');
    }

    public function test_teknisi_cannot_view_energy_recap_page_and_guest_redirects_to_login(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $this->get(route('energy-recaps.index'))->assertRedirect(route('login'));
        $this->actingAs($teknisi)->get(route('energy-recaps.index'))->assertForbidden();
    }

    private function recordSensorHistory(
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
