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

    public function test_pengelola_can_view_energy_recap_dashboard_page_and_navigation_link(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        Lamp::factory()->create([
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

    public function test_pengelola_can_delete_invalid_or_duplicate_energy_recap_via_json_and_web(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $recapJson = EnergyRecap::factory()->create();
        $recapWeb = EnergyRecap::factory()->create();

        $this->actingAs($pengelola)
            ->deleteJson(route('energy-recaps.destroy', $recapJson))
            ->assertOk()
            ->assertJsonPath('deleted_id', $recapJson->id);

        $this->assertDatabaseMissing('energy_recaps', ['id' => $recapJson->id]);

        $this->actingAs($pengelola)
            ->delete(route('energy-recaps.destroy', $recapWeb))
            ->assertRedirect(route('energy-recaps.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('energy_recaps', ['id' => $recapWeb->id]);
    }

    public function test_teknisi_and_guest_cannot_delete_energy_recap(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $recap = EnergyRecap::factory()->create();

        $this->actingAs($teknisi)
            ->deleteJson(route('energy-recaps.destroy', $recap))
            ->assertForbidden();

        $this->deleteJson(route('energy-recaps.destroy', $recap))
            ->assertUnauthorized();

        $this->assertDatabaseHas('energy_recaps', ['id' => $recap->id]);
    }

    public function test_pengelola_views_energy_recaps_table_with_delete_confirmation_button(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $recap = EnergyRecap::factory()->create();

        $this->actingAs($pengelola)
            ->get(route('energy-recaps.index'))
            ->assertOk()
            ->assertSee('KAN-87')
            ->assertSee(route('energy-recaps.destroy', $recap))
            ->assertSee('return confirm(');
    }
}
