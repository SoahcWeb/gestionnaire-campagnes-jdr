<?php

namespace App\Enums;

enum GameSessionStatus: string
{
    case Planned = 'planned';
    case Tentative = 'tentative';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Postponed = 'postponed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planifiée',
            self::Tentative => 'À confirmer',
            self::Confirmed => 'Confirmée',
            self::Completed => 'Terminée',
            self::Cancelled => 'Annulée',
            self::Postponed => 'Reportée',
        };
    }
}
