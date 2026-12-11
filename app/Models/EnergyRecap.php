<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecapPeriodType;
use Database\Factories\EnergyRecapFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'lamp_id',
    'scope_key',
    'period_type',
    'period_start',
    'period_end',
    'operating_minutes',
    'operating_hours',
    'reading_count',
    'nominal_power_watt',
    'actual_energy_wh',
    'actual_energy_kwh',
    'baseline_energy_wh',
    'baseline_energy_kwh',
    'saved_energy_wh',
    'saved_energy_kwh',
    'saving_percentage',
    'tariff_per_kwh',
    'estimated_cost_actual_idr',
    'estimated_cost_baseline_idr',
    'estimated_cost_savings_idr',
    'calculation_notes',
    'calculated_at',
])]
class EnergyRecap extends Model
{
    /** @use HasFactory<EnergyRecapFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_type' => RecapPeriodType::class,
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'operating_minutes' => 'integer',
            'operating_hours' => 'float',
            'reading_count' => 'integer',
            'nominal_power_watt' => 'float',
            'actual_energy_wh' => 'float',
            'actual_energy_kwh' => 'float',
            'baseline_energy_wh' => 'float',
            'baseline_energy_kwh' => 'float',
            'saved_energy_wh' => 'float',
            'saved_energy_kwh' => 'float',
            'saving_percentage' => 'float',
            'tariff_per_kwh' => 'float',
            'estimated_cost_actual_idr' => 'float',
            'estimated_cost_baseline_idr' => 'float',
            'estimated_cost_savings_idr' => 'float',
            'calculated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lamp, $this>
     */
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    #[Scope]
    protected function aggregate(Builder $query): Builder
    {
        return $query->whereNull('lamp_id');
    }

    #[Scope]
    protected function daily(Builder $query): Builder
    {
        return $query->where('period_type', RecapPeriodType::Daily);
    }

    #[Scope]
    protected function monthly(Builder $query): Builder
    {
        return $query->where('period_type', RecapPeriodType::Monthly);
    }
}
