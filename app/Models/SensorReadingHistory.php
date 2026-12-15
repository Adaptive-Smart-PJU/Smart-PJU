<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SensorHistoryEventSource;
use Database\Factories\SensorReadingHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'lamp_id',
    'sensor_reading_id',
    'lamp_code',
    'controller_device_id',
    'gateway_id',
    'event_source',
    'lux_value',
    'activity_detected',
    'voltage_volt',
    'current_ampere',
    'power_watt',
    'power_status',
    'intensity_percent',
    'connectivity_status',
    'recorded_at',
])]
class SensorReadingHistory extends Model
{
    /** @use HasFactory<SensorReadingHistoryFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gateway_id' => 'GW-TELU-01',
        'event_source' => 'GATEWAY_TELEMETRY',
        'lux_value' => 0.00,
        'activity_detected' => false,
        'voltage_volt' => 220.00,
        'current_ampere' => 0.000,
        'power_watt' => 0.00,
        'power_status' => 'OFF',
        'intensity_percent' => 0,
        'connectivity_status' => 'ONLINE',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_source' => SensorHistoryEventSource::class,
            'lux_value' => 'float',
            'activity_detected' => 'boolean',
            'voltage_volt' => 'float',
            'current_ampere' => 'float',
            'power_watt' => 'float',
            'intensity_percent' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lamp, $this>
     */
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    /**
     * @return BelongsTo<SensorReading, $this>
     */
    public function sensorReading(): BelongsTo
    {
        return $this->belongsTo(SensorReading::class);
    }

    #[Scope]
    protected function chronological(Builder $query): Builder
    {
        return $query->orderBy('recorded_at')->orderBy('id');
    }
}
