<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationStatus: string
{
    case Sent = 'SENT';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }
}
