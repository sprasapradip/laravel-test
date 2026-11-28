<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Cable car terminals. Boarding at the base station means travelling UP,
 * boarding at the top station means travelling DOWN.
 */
enum Station: string
{
    case Base = 'base';
    case Top = 'top';

    public function label(): string
    {
        return match ($this) {
            self::Base => config('cablecar.stations.base', 'Kurintar (Base Station)'),
            self::Top => config('cablecar.stations.top', 'Manakamana (Top Station)'),
        };
    }

    public function boardingDirection(): Direction
    {
        return $this === self::Base ? Direction::Up : Direction::Down;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return [self::Base->value => self::Base->label(), self::Top->value => self::Top->label()];
    }
}
