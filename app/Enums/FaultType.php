<?php

declare(strict_types=1);

namespace App\Enums;

enum FaultType: string
{
    case LampOutage = 'LAMP_OUTAGE';
    case LowCurrent = 'LOW_CURRENT';
    case Offline = 'OFFLINE';
    case LampFault = 'LAMP_FAULT';
    case ManualReport = 'MANUAL_REPORT';

    public function label(): string
    {
        return match ($this) {
            self::LampOutage => 'Lampu Padam / Putus',
            self::LowCurrent => 'Arus di Bawah Ambang Normal',
            self::Offline => 'Perangkat Offline (Lost Communication)',
            self::LampFault => 'Kerusakan Lampu',
            self::ManualReport => 'Laporan Manual',
        };
    }
}
