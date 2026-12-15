<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecapPeriodType;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnergyRecap>
 */
class EnergyRecapFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = now()->startOfDay();
        $periodEnd = $periodStart->copy()->endOfDay();

        return [
            'lamp_id' => Lamp::factory(),
            'scope_key' => static fn (array $attributes): string => $attributes['lamp_id'] !== null
                ? 'LAMP-'.$attributes['lamp_id']
                : 'ALL',
            'period_type' => RecapPeriodType::Daily,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'operating_minutes' => 360,
            'operating_hours' => 6.0,
            'reading_count' => 12,
            'nominal_power_watt' => 100.0,
            'actual_energy_wh' => 420.0,
            'actual_energy_kwh' => 0.42,
            'baseline_energy_wh' => 600.0,
            'baseline_energy_kwh' => 0.60,
            'saved_energy_wh' => 180.0,
            'saved_energy_kwh' => 0.18,
            'saving_percentage' => 30.0,
            'tariff_per_kwh' => 1500.0,
            'estimated_cost_actual_idr' => 630.0,
            'estimated_cost_baseline_idr' => 900.0,
            'estimated_cost_savings_idr' => 270.0,
            'calculation_notes' => 'Integrasi step-interval data sensor (tarif Rp1.500/kWh).',
            'calculated_at' => now(),
        ];
    }

    public function aggregate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'lamp_id' => null,
            'scope_key' => 'ALL',
        ]);
    }

    public function monthly(): static
    {
        $start = now()->startOfMonth();

        return $this->state(fn (array $attributes): array => [
            'period_type' => RecapPeriodType::Monthly,
            'period_start' => $start,
            'period_end' => $start->copy()->endOfMonth(),
        ]);
    }
}
