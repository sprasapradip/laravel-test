<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Counter = 'counter';
    case Gatekeeper = 'gatekeeper';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager',
            self::Counter => 'Counter Staff',
            self::Gatekeeper => 'Gatekeeper',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $r) => $r->value, self::cases()),
            array_map(fn (self $r) => $r->label(), self::cases()),
        );
    }
}
