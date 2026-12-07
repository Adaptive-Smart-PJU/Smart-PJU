<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FaultType;
use App\Enums\TicketStatus;
use App\Events\LampFaultDetected;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\SensorReading;

class FaultDetectionService
{
    public const DEFAULT_MIN_NORMAL_CURRENT_AMPERE = 0.05;

    /**
     * Minimum normal current threshold (in Amperes) when a lamp is commanded ON.
     */
    public function minNormalCurrentThreshold(): float
    {
        return (float) config('services.fault_detection.min_normal_current_ampere', self::DEFAULT_MIN_NORMAL_CURRENT_AMPERE);
    }

    /**
     * Determine whether the electrical current reading is abnormally low for an active ON lamp.
     */
    public function isAbnormalCurrentWhenOn(Lamp $lamp, string $powerStatus, float $currentAmpere): bool
    {
        return $lamp->is_active
            && $powerStatus === 'ON'
            && $currentAmpere < $this->minNormalCurrentThreshold();
    }

    /**
     * Automatically detect electrical faults from telemetry and open a fault ticket (KAN-46 / KF-08).
     */
    public function detectAndRecordFromTelemetry(Lamp $lamp, SensorReading $reading): ?FaultTicket
    {
        $powerStatus = (string) $reading->power_status;
        $currentAmpere = (float) $reading->current_ampere;

        if (! $this->isAbnormalCurrentWhenOn($lamp, $powerStatus, $currentAmpere)) {
            return null;
        }

        $hasUnresolvedElectricalFault = $lamp->faultTickets()
            ->unresolved()
            ->whereIn('fault_type', [
                FaultType::LampOutage->value,
                FaultType::LowCurrent->value,
            ])
            ->exists();

        if ($hasUnresolvedElectricalFault) {
            return null;
        }

        $threshold = $this->minNormalCurrentThreshold();

        if ($currentAmpere <= 0.0) {
            $faultType = FaultType::LampOutage;
            $severity = 'HIGH';
            $title = sprintf('Indikasi lampu putus: arus %.3f A saat perintah ON', $currentAmpere);
        } else {
            $faultType = FaultType::LowCurrent;
            $severity = 'MEDIUM';
            $title = sprintf('Indikasi arus rendah: arus %.3f A di bawah ambang normal (%.2f A)', $currentAmpere, $threshold);
        }

        $description = sprintf(
            'Deteksi otomatis oleh sistem melalui Gateway %s pada lampu %s (%s). Arus terukur %.3f A (tegangan %.2f V, cahaya %.2f Lux, intensitas %d%%) berada di bawah ambang normal %.2f A saat lampu diperintahkan ON.',
            (string) ($reading->gateway_id ?? 'GW-TELU-01'),
            $lamp->lamp_code,
            $lamp->controller_device_id,
            $currentAmpere,
            (float) $reading->voltage_volt,
            (float) $reading->lux_value,
            (int) $reading->intensity_percent,
            $threshold,
        );

        $ticket = FaultTicket::create([
            'ticket_code' => FaultTicket::generateTicketCode(),
            'lamp_id' => $lamp->id,
            'reported_by' => null,
            'assigned_to' => null,
            'fault_type' => $faultType->value,
            'title' => $title,
            'description' => $description,
            'status' => TicketStatus::Open,
            'severity' => $severity,
            'detected_at' => $reading->recorded_at ?? now(),
        ]);

        LampFaultDetected::dispatch($ticket);

        return $ticket;
    }
}
