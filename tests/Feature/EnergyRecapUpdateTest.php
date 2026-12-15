<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RecapPeriodType;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Models\SensorReadingHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnergyRecapUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengelola_can_recalculate_existing_energy_recap_after_sensor_data_correction(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-UPD-01',
            'nominal_power_watt' => 100.0,
        ]);

        $reading = SensorReadingHistory::factory()->create([
            'lamp_id' => $lamp->id,
            'sensor_reading_id' => null,
            'lamp_code' => $lamp->lamp_code,
            'power_status' => 'ON',
            'power_watt' => 40.0,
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

        $this->actingAs($pengelola)->postJson(route('energy-recaps.store'), [
            'period_type' => RecapPeriodType::Daily->value,
            'period_date' => '2026-12-07',
            'lamp_id' => $lamp->id,
            'tariff_per_kwh' => 1500,
        ])->assertCreated();

        $recap = EnergyRecap::query()->where('lamp_id', $lamp->id)->firstOrFail();
        $this->assertEquals(80.0, $recap->actual_energy_wh);
        $this->assertEquals(200.0, $recap->baseline_energy_wh);

        // Koreksi pembacaan daya sensor dari 40W menjadi 30W (2 jam -> 60 Wh aktual, 200 Wh baseline, hemat 70%)
        $reading->update(['power_watt' => 30.0]);

        $response = $this->actingAs($pengelola)->put(route('energy-recaps.update', $recap), [
            'recalculate_from_sensors' => '1',
            'tariff_per_kwh' => 1500,
            'calculation_notes' => 'Hitung ulang setelah koreksi sensor daya.',
        ]);

        $response->assertRedirect(route('energy-recaps.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseCount('energy_recaps', 1);

        $recap->refresh();
        $this->assertEquals(60.0, $recap->actual_energy_wh);
        $this->assertEquals(0.06, $recap->actual_energy_kwh);
        $this->assertEquals(200.0, $recap->baseline_energy_wh);
        $this->assertEquals(140.0, $recap->saved_energy_wh);
        $this->assertEquals(70.0, $recap->saving_percentage);
        $this->assertSame('Hitung ulang setelah koreksi sensor daya.', $recap->calculation_notes);
    }

    public function test_pengelola_can_update_baseline_always_bright_without_creating_duplicate_row(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-BSL-01',
            'nominal_power_watt' => 100.0,
        ]);

        $recap = EnergyRecap::factory()->create([
            'lamp_id' => $lamp->id,
            'scope_key' => 'LAMP-'.$lamp->id,
            'period_type' => RecapPeriodType::Daily,
            'operating_minutes' => 120,
            'operating_hours' => 2.0,
            'reading_count' => 2,
            'nominal_power_watt' => 100.0,
            'actual_energy_wh' => 100.0,
            'actual_energy_kwh' => 0.1,
            'baseline_energy_wh' => 200.0,
            'baseline_energy_kwh' => 0.2,
            'saved_energy_wh' => 100.0,
            'saved_energy_kwh' => 0.1,
            'saving_percentage' => 50.0,
            'tariff_per_kwh' => 1500.0,
        ]);

        // Penyesuaian baseline mode selalu terang menjadi 0.4 kWh (400 Wh) tanpa membaca ulang sensor
        $response = $this->actingAs($pengelola)->patchJson(route('energy-recaps.update', $recap), [
            'recalculate_from_sensors' => false,
            'baseline_energy_kwh' => 0.4,
            'tariff_per_kwh' => 2000,
            'calculation_notes' => 'Penyesuaian baseline menjadi 0.4 kWh.',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.baseline_energy_kwh', 0.4)
            ->assertJsonPath('data.saved_energy_kwh', 0.3)
            ->assertJsonPath('data.saving_percentage', 75)
            ->assertJsonPath('data.estimated_cost_savings_idr', 600);

        $this->assertDatabaseCount('energy_recaps', 1);
        $this->assertDatabaseHas('energy_recaps', [
            'id' => $recap->id,
            'baseline_energy_kwh' => 0.4,
            'saved_energy_kwh' => 0.3,
            'saving_percentage' => 75.0,
            'estimated_cost_savings_idr' => 600.0,
        ]);
    }

    public function test_validation_rejects_negative_or_non_numeric_baseline_and_tariff(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $recap = EnergyRecap::factory()->create();

        $jsonResponse = $this->actingAs($pengelola)->putJson(route('energy-recaps.update', $recap), [
            'baseline_energy_kwh' => -5,
            'nominal_power_watt' => 'bukan-angka',
            'tariff_per_kwh' => -100,
        ]);

        $jsonResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['baseline_energy_kwh', 'nominal_power_watt', 'tariff_per_kwh']);

        $webResponse = $this->actingAs($pengelola)
            ->from(route('energy-recaps.index'))
            ->put(route('energy-recaps.update', $recap), [
                'baseline_energy_kwh' => -1,
            ]);

        $webResponse->assertRedirect(route('energy-recaps.index'));
        $webResponse->assertSessionHasErrors(['baseline_energy_kwh']);
    }

    public function test_rbac_forbids_non_pengelola_and_redirects_guests(): void
    {
        $recap = EnergyRecap::factory()->create();

        // Guest (web & JSON)
        $this->put(route('energy-recaps.update', $recap), [
            'baseline_energy_kwh' => 0.5,
        ])->assertRedirect(route('login'));

        $this->putJson(route('energy-recaps.update', $recap), [
            'baseline_energy_kwh' => 0.5,
        ])->assertUnauthorized();

        // Teknisi ditolak 403
        $teknisi = User::factory()->teknisi()->create();

        $this->actingAs($teknisi)->put(route('energy-recaps.update', $recap), [
            'baseline_energy_kwh' => 0.5,
        ])->assertForbidden();

        $this->actingAs($teknisi)->patchJson(route('energy-recaps.update', $recap), [
            'baseline_energy_kwh' => 0.5,
        ])->assertForbidden();
    }

    public function test_returns_404_when_energy_recap_not_found(): void
    {
        $pengelola = User::factory()->pengelola()->create();

        $this->actingAs($pengelola)->putJson(route('energy-recaps.update', 999999), [
            'baseline_energy_kwh' => 0.5,
        ])->assertNotFound();
    }

    public function test_pengelola_can_view_energy_recaps_report_page_with_recalculate_button(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $recap = EnergyRecap::factory()->create([
            'scope_key' => 'LAMP-UI-01',
        ]);

        $response = $this->actingAs($pengelola)->get(route('energy-recaps.index'));

        $response->assertOk()
            ->assertSee('Laporan &amp; Pembaruan Rekapitulasi Energi', false)
            ->assertSee('LAMP-UI-01')
            ->assertSee('Hitung Ulang / Perbarui');
    }
}
