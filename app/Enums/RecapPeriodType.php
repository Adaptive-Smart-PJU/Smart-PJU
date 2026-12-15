<?php

declare(strict_types=1);

namespace App\Enums;

enum RecapPeriodType: string
{
    case Daily = 'DAILY';
    case Monthly = 'MONTHLY';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Harian',
            self::Monthly => 'Bulanan',
        };
    }
}
