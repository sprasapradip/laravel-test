<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Active = 'active';
    case PartiallyUsed = 'partially_used';
    case Used = 'used';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::PartiallyUsed => 'Partially Used',
            self::Used => 'Used',
            self::Cancelled => 'Cancelled',
        };
    }

    public function isBoardable(): bool
    {
        return $this === self::Active || $this === self::PartiallyUsed;
    }
}
