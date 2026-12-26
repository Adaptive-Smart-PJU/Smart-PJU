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

    public const DEFAULT_MIN_NORMAL_LAMP_LUX = 5.0;

    /**
     * Minimum normal current threshold (in Amperes) when a lamp is commanded ON.
     */
    public function minNormalCurrentThreshold(): float
    {
        return (float) config('services.fault_detection.min_normal_current_ampere', self::DEFAULT_MIN_NORMAL_CURRENT_AMPERE);
    }

    /**
     * Minimum normal lamp output lux (BH1750) when a lamp is commanded ON with intensity > 0.
     */
    public function minNormalLampLuxThreshold(): float
    {
        return (float) config('services.fault_detection.min_normal_lamp_lux', self::DEFAULT_MIN_NORMAL_LAMP_LUX);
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
     * Determine whether the lamp output lux (BH1750) is abnormally dark while commanded ON.
     */
    public function isAbnormalLampLuxWhenOn(
        Lamp $lamp,
        string $powerStatus,
        int $intensityPercent,
        ?float $lampLuxValue,
    ): bool {
        return $lamp->is_active
            && $powerStatus === 'ON'
            && $intensityPercent > 0
            && $lampLuxValue !== null
            && $lampLuxValue < $this->minNormalLampLuxThreshold();
    }

    /**
     * Automatically detect electrical or optical faults from telemetry and open a fault ticket (KAN-46 / KF-08).
     */
    public function detectAndRecordFromTelemetry(Lamp $lamp, SensorReading $reading): ?FaultTicket
    {
        $powerStatus = (string) $reading->power_status;
        $currentAmpere = (float) $reading->current_ampere;
        $intensityPercent = (int) $reading->intensity_percent;
        $lampLuxValue = $reading->lamp_lux_value !== null ? (float) $reading->lamp_lux_value : null;

        $abnormalCurrent = $this->isAbnormalCurrentWhenOn($lamp, $powerStatus, $currentAmpere);
        $abnormalLampLux = $this->isAbnormalLampLuxWhenOn($lamp, $powerStatus, $intensityPercent, $lampLuxValue);

        if (! $abnormalCurrent && ! $abnormalLampLux) {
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
        $lampLuxThreshold = $this->minNormalLampLuxThreshold();

        if ($abnormalLampLux && ! $abnormalCurrent) {
            $faultType = FaultType::LampOutage;
            $severity = 'HIGH';
            $title = sprintf(
                'Indikasi lampu tidak menyala: cahaya lampu %.1f Lux (arus %.3f A) saat perintah ON',
                $lampLuxValue,
                $currentAmpere,
            );
            $description = sprintf(
                'Deteksi otomatis oleh sistem melalui Gateway %s pada lampu %s (%s). Sensor cahaya lampu (BH1750) terukur %.2f Lux di bawah ambang normal %.2f Lux saat diperintahkan ON %d%% (arus %.3f A, tegangan %.2f V, cahaya sekitar LDR %.2f Lux).',
                (string) ($reading->gateway_id ?? 'GW-TELU-01'),
                $lamp->lamp_code,
                $lamp->controller_device_id,
                $lampLuxValue,
                $lampLuxThreshold,
                $intensityPercent,
                $currentAmpere,
                (float) $reading->voltage_volt,
                (float) $reading->lux_value,
            );
        } else {
            if ($currentAmpere <= 0.0) {
                $faultType = FaultType::LampOutage;
                $severity = 'HIGH';
                $title = sprintf('Indikasi lampu putus: arus %.3f A saat perintah ON', $currentAmpere);
            } else {
                $faultType = FaultType::LowCurrent;
                $severity = 'MEDIUM';
                $title = sprintf('Indikasi arus rendah: arus %.3f A di bawah ambang normal (%.2f A)', $currentAmpere, $threshold);
            }

            $lampLuxInfo = $lampLuxValue !== null
                ? sprintf(', cahaya lampu BH1750 %.2f Lux', $lampLuxValue)
                : '';

            $description = sprintf(
                'Deteksi otomatis oleh sistem melalui Gateway %s pada lampu %s (%s). Arus terukur %.3f A (tegangan %.2f V, cahaya sekitar %.2f Lux%s, intensitas %d%%) berada di bawah ambang normal %.2f A saat lampu diperintahkan ON.',
                (string) ($reading->gateway_id ?? 'GW-TELU-01'),
                $lamp->lamp_code,
                $lamp->controller_device_id,
                $currentAmpere,
                (float) $reading->voltage_volt,
                (float) $reading->lux_value,
                $lampLuxInfo,
                $intensityPercent,
                $threshold,
            );
        }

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
