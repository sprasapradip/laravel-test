<?php

declare(strict_types=1);

namespace App\Enums;

enum ScanResult: string
{
    case Accepted = 'accepted';
    case InvalidSignature = 'invalid_signature';
    case NotFound = 'not_found';
    case Cancelled = 'cancelled';
    case WrongDate = 'wrong_date';
    case WrongDirection = 'wrong_direction';
    case AlreadyUsed = 'already_used';

    public function isAccepted(): bool
    {
        return $this === self::Accepted;
    }

    public function message(): string
    {
        return match ($this) {
            self::Accepted => 'Valid ticket. Allow boarding.',
            self::InvalidSignature => 'Invalid or forged QR code.',
            self::NotFound => 'Ticket not found.',
            self::Cancelled => 'Ticket has been cancelled.',
            self::WrongDate => 'Ticket is not valid for today.',
            self::WrongDirection => 'Ticket does not cover this direction.',
            self::AlreadyUsed => 'Ticket already used for this direction.',
        };
    }
}
