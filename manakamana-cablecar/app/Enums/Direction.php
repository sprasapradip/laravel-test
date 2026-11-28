<?php

declare(strict_types=1);

namespace App\Enums;

enum Direction: string
{
    case Up = 'up';
    case Down = 'down';

    public function label(): string
    {
        return $this === self::Up ? 'Uphill' : 'Downhill';
    }
}
