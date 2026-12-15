<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ConfigurationChangeAction;
use App\Models\ConfigurationHistory;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConfigurationHistory>
 */
class ConfigurationHistoryFactory extends Factory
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
            'operation_parameter_id' => OperationParameter::factory(),
            'changed_by' => User::factory()->pengelola(),
            'lamp_code' => function (array $attributes): string {
                return (string) (Lamp::query()->whereKey($attributes['lamp_id'])->value('lamp_code') ?? 'PJU-HIST-001');
            },
            'profile_name' => 'Profil Hemat Kampus',
            'action' => ConfigurationChangeAction::Updated,
            'changed_fields' => ['lux_threshold', 'dim_intensity_percent'],
            'previous_values' => [
                'lux_threshold' => 25.0,
                'dim_intensity_percent' => 30,
            ],
            'new_values' => [
                'lux_threshold' => 20.0,
                'dim_intensity_percent' => 40,
            ],
            'recorded_at' => now(),
        ];
    }

    public function createdAction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'action' => ConfigurationChangeAction::Created,
            'previous_values' => null,
        ]);
    }

    public function resetToDefaultAction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'profile_name' => 'Profil Bawaan Aman (Default)',
            'action' => ConfigurationChangeAction::ResetToDefault,
            'changed_fields' => ['profile_name', 'lux_threshold', 'is_custom'],
            'previous_values' => [
                'profile_name' => 'Profil Kustom',
                'lux_threshold' => 35.0,
                'is_custom' => true,
            ],
            'new_values' => [
                'profile_name' => 'Profil Bawaan Aman (Default)',
                'lux_threshold' => 25.0,
                'is_custom' => false,
            ],
        ]);
    }
}
