<?php

declare(strict_types=1);

namespace App\Enums;

enum TripType: string
{
    case RoundTrip = 'round_trip';
    case UpOnly = 'up_only';
    case DownOnly = 'down_only';

    public function label(): string
    {
        return match ($this) {
            self::RoundTrip => 'Round Trip',
            self::UpOnly => 'One Way (Up)',
            self::DownOnly => 'One Way (Down)',
        };
    }

    /** @return list<Direction> */
    public function directions(): array
    {
        return match ($this) {
            self::RoundTrip => [Direction::Up, Direction::Down],
            self::UpOnly => [Direction::Up],
            self::DownOnly => [Direction::Down],
        };
    }

    public function allows(Direction $direction): bool
    {
        return in_array($direction, $this->directions(), true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $t) => $t->value, self::cases()),
            array_map(fn (self $t) => $t->label(), self::cases()),
        );
    }
}
