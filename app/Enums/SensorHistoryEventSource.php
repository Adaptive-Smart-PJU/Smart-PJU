<?php

declare(strict_types=1);

namespace App\Enums;

enum SensorHistoryEventSource: string
{
    case GatewayTelemetry = 'GATEWAY_TELEMETRY';
    case PowerStatusUpdate = 'POWER_STATUS_UPDATE';
    case AdaptiveIntensityUpdate = 'ADAPTIVE_INTENSITY_UPDATE';

    public function label(): string
    {
        return match ($this) {
            self::GatewayTelemetry => 'Telemetri Gateway',
            self::PowerStatusUpdate => 'Evaluasi Ambang Cahaya',
            self::AdaptiveIntensityUpdate => 'Penyesuaian Intensitas Adaptif',
        };
    }
}
