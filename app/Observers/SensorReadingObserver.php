<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\SensorHistoryEventSource;
use App\Models\SensorReading;
use App\Services\OperationalHistoryService;

class SensorReadingObserver
{
    public function __construct(
        public readonly OperationalHistoryService $historyService,
    ) {}

    /**
     * Handle the SensorReading "created" event.
     */
    public function created(SensorReading $sensorReading): void
    {
        $this->historyService->recordSensorReading(
            $sensorReading,
            SensorHistoryEventSource::GatewayTelemetry,
        );
    }
}
