<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Fonepay = 'fonepay';
    case Esewa = 'esewa';
    case Khalti = 'khalti';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Fonepay => 'Fonepay QR',
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
            self::Card => 'Card (POS)',
        };
    }

    public function requiresReference(): bool
    {
        return $this !== self::Cash;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $p) => $p->value, self::cases()),
            array_map(fn (self $p) => $p->label(), self::cases()),
        );
    }
}
