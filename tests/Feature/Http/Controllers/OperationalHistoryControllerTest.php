<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\ConfigurationLog;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OperationalHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get(route('operational-history.index'))
            ->assertRedirect(route('login'));
    }

    public function test_teknisi_is_forbidden_from_viewing_operational_history(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $this->actingAs($teknisi)
            ->get(route('operational-history.index'))
            ->assertForbidden();
    }

    public function test_pengelola_views_combined_sensor_readings_and_configuration_logs_latest_first(): void
    {
        $pengelola = User::factory()->pengelola()->create(['name' => 'Budi Pengelola']);
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-TEST-01', 'name' => 'Lampu Gerbang']);

        SensorReading::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_value' => 14.5,
            'power_status' => 'ON',
            'intensity_percent' => 100,
            'recorded_at' => Carbon::parse('2026-12-10 08:00:00'),
        ]);

        ConfigurationLog::create([
            'lamp_id' => $lamp->id,
            'user_id' => $pengelola->id,
            'action' => 'updated',
            'profile_name' => 'Profil Malam Kampus',
            'summary' => 'Ambang Lux: 22 lx',
            'recorded_at' => Carbon::parse('2026-12-11 09:30:00'),
        ]);

        $response = $this->actingAs($pengelola)->get(route('operational-history.index'));

        $response->assertOk()
            ->assertSee('PJU-TEST-01')
            ->assertSee('Pembacaan Sensor')
            ->assertSee('Perubahan Konfigurasi')
            ->assertSee('Profil Malam Kampus')
            ->assertSee('Budi Pengelola')
            ->assertSeeInOrder(['11/12/2026 09:30:00', '10/12/2026 08:00:00']);
    }

    public function test_date_range_filter_supports_both_single_and_empty_state(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-FILT-01']);

        SensorReading::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_value' => 11.11,
            'recorded_at' => Carbon::parse('2026-12-01 10:00:00'),
        ]);
        SensorReading::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_value' => 22.22,
            'recorded_at' => Carbon::parse('2026-12-05 23:59:59'),
        ]);
        SensorReading::factory()->create([
            'lamp_id' => $lamp->id,
            'lux_value' => 33.33,
            'recorded_at' => Carbon::parse('2026-12-10 12:00:00'),
        ]);

        // Both start_date and end_date (inclusive)
        $this->actingAs($pengelola)
            ->get(route('operational-history.index', [
                'start_date' => '2026-12-02',
                'end_date' => '2026-12-05',
            ]))
            ->assertOk()
            ->assertSee('22.22 lx')
            ->assertDontSee('11.11 lx')
            ->assertDontSee('33.33 lx');

        // Only start_date
        $this->actingAs($pengelola)
            ->get(route('operational-history.index', ['start_date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('22.22 lx')
            ->assertSee('33.33 lx')
            ->assertDontSee('11.11 lx');

        // Only end_date
        $this->actingAs($pengelola)
            ->get(route('operational-history.index', ['end_date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('11.11 lx')
            ->assertSee('22.22 lx')
            ->assertDontSee('33.33 lx');

        // Empty state
        $this->actingAs($pengelola)
            ->get(route('operational-history.index', [
                'start_date' => '2026-01-01',
                'end_date' => '2026-01-02',
            ]))
            ->assertOk()
            ->assertSee('Tidak ada data riwayat operasional pada rentang waktu yang dipilih.');
    }

    public function test_pagination_preserves_date_filter_query_string(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        for ($i = 1; $i <= 18; $i++) {
            SensorReading::factory()->create([
                'lamp_id' => $lamp->id,
                'recorded_at' => Carbon::parse('2026-12-10 08:00:00')->addMinutes($i),
            ]);
        }

        $response = $this->actingAs($pengelola)->get(route('operational-history.index', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
        ]));

        $response->assertOk()
            ->assertSee('start_date=2026-12-10')
            ->assertSee('end_date=2026-12-10')
            ->assertSee('page=2');
    }

    public function test_operation_parameter_changes_record_configuration_logs(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($pengelola)->post(route('operation-parameters.store'), [
            'lamp_id' => $lamp->id,
            'profile_name' => 'Profil Uji Log',
            'lux_threshold' => 24.0,
            'hysteresis_lux' => 10.0,
            'dim_intensity_percent' => 35,
            'bright_intensity_percent' => 100,
            'energy_saving_start_time' => '22:00',
            'energy_saving_end_time' => '05:00',
        ])->assertRedirect(route('dashboard'));

        $parameter = OperationParameter::where('lamp_id', $lamp->id)->firstOrFail();

        $this->assertDatabaseHas('configuration_logs', [
            'lamp_id' => $lamp->id,
            'operation_parameter_id' => $parameter->id,
            'user_id' => $pengelola->id,
            'action' => 'created',
            'profile_name' => 'Profil Uji Log',
        ]);
    }
}
