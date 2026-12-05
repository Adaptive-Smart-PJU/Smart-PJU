<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationChannel: string
{
    case Telegram = 'telegram';
    case WhatsApp = 'whatsapp';
    case Webhook = 'webhook';
    case Log = 'log';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::WhatsApp => 'WhatsApp',
            self::Webhook => 'Webhook',
            self::Log => 'Log Aplikasi',
        };
    }
}
