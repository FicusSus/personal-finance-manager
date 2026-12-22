<?php

namespace App\Enums;

enum BudgetStatus: string
{
    case OnTrack = 'on_track';
    case Warning = 'warning';
    case Exceeded = 'exceeded';

    public static function for(int $spentCents, int $limitCents, int $alertThreshold): self
    {
        return match (true) {
            $spentCents > $limitCents => self::Exceeded,
            $spentCents * 100 >= $limitCents * $alertThreshold => self::Warning,
            default => self::OnTrack,
        };
    }
}
