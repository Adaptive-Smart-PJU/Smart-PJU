<?php

declare(strict_types=1);

namespace App\Enums;

enum ConfigurationChangeAction: string
{
    case Created = 'CREATED';
    case Updated = 'UPDATED';
    case ResetToDefault = 'RESET_TO_DEFAULT';
    case Deleted = 'DELETED';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Profil Dibuat',
            self::Updated => 'Parameter Diperbarui',
            self::ResetToDefault => 'Reset ke Bawaan Aman',
            self::Deleted => 'Profil Dihapus',
        };
    }
}
