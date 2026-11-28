<?php

declare(strict_types=1);

namespace App\Enums;

enum BookingStatus: string
{
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
