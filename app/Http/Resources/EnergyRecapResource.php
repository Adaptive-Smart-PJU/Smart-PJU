<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\EnergyRecap;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EnergyRecap
 */
class EnergyRecapResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lamp_id' => $this->lamp_id,
            'scope_key' => $this->scope_key,
            'period_type' => $this->period_type->value,
            'period_type_label' => $this->period_type->label(),
            'period_start' => $this->period_start?->toIso8601String(),
            'period_end' => $this->period_end?->toIso8601String(),
            'operating_minutes' => $this->operating_minutes,
            'operating_hours' => $this->operating_hours,
            'reading_count' => $this->reading_count,
            'nominal_power_watt' => $this->nominal_power_watt,
            'actual_energy_wh' => $this->actual_energy_wh,
            'actual_energy_kwh' => $this->actual_energy_kwh,
            'baseline_energy_wh' => $this->baseline_energy_wh,
            'baseline_energy_kwh' => $this->baseline_energy_kwh,
            'saved_energy_wh' => $this->saved_energy_wh,
            'saved_energy_kwh' => $this->saved_energy_kwh,
            'saving_percentage' => $this->saving_percentage,
            'tariff_per_kwh' => $this->tariff_per_kwh,
            'estimated_cost_actual_idr' => $this->estimated_cost_actual_idr,
            'estimated_cost_baseline_idr' => $this->estimated_cost_baseline_idr,
            'estimated_cost_savings_idr' => $this->estimated_cost_savings_idr,
            'calculation_notes' => $this->calculation_notes,
            'calculated_at' => $this->calculated_at?->toIso8601String(),
            'lamp' => $this->whenLoaded('lamp', fn () => $this->lamp !== null ? [
                'id' => $this->lamp->id,
                'lamp_code' => $this->lamp->lamp_code,
                'name' => $this->lamp->name,
                'location' => $this->lamp->location,
                'nominal_power_watt' => $this->lamp->nominal_power_watt,
            ] : null),
        ];
    }
}
