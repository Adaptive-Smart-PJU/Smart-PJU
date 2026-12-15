<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ConfigurationChangeAction;
use App\Enums\UserRole;
use App\Models\ConfigurationHistory;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConfigurationHistorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pengelola = User::query()->where('role', UserRole::Pengelola)->first()
            ?? User::factory()->pengelola()->create();

        $parameter = OperationParameter::query()->with('lamp')->orderBy('id')->first();

        if ($parameter === null) {
            $lamp = Lamp::query()->orderBy('id')->first() ?? Lamp::factory()->create();
            $parameter = OperationParameter::factory()->create(['lamp_id' => $lamp->id]);
            $parameter->load('lamp');
        }

        $baseTime = now()->startOfHour();

        ConfigurationHistory::firstOrCreate(
            [
                'operation_parameter_id' => $parameter->id,
                'action' => ConfigurationChangeAction::Created->value,
                'recorded_at' => $baseTime->copy()->subHours(5),
            ],
            [
                'lamp_id' => $parameter->lamp_id,
                'changed_by' => $pengelola->id,
                'lamp_code' => $parameter->lamp?->lamp_code,
                'profile_name' => $parameter->profile_name,
                'changed_fields' => ['profile_name', 'lux_threshold', 'dim_intensity_percent'],
                'previous_values' => null,
                'new_values' => [
                    'profile_name' => $parameter->profile_name,
                    'lux_threshold' => 25.0,
                    'dim_intensity_percent' => 30,
                ],
            ],
        );

        ConfigurationHistory::firstOrCreate(
            [
                'operation_parameter_id' => $parameter->id,
                'action' => ConfigurationChangeAction::Updated->value,
                'recorded_at' => $baseTime->copy()->subHours(2),
            ],
            [
                'lamp_id' => $parameter->lamp_id,
                'changed_by' => $pengelola->id,
                'lamp_code' => $parameter->lamp?->lamp_code,
                'profile_name' => $parameter->profile_name,
                'changed_fields' => ['lux_threshold', 'dim_intensity_percent'],
                'previous_values' => [
                    'lux_threshold' => 25.0,
                    'dim_intensity_percent' => 30,
                ],
                'new_values' => [
                    'lux_threshold' => (float) $parameter->lux_threshold,
                    'dim_intensity_percent' => (int) $parameter->dim_intensity_percent,
                ],
            ],
        );
    }
}
