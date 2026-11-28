<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * All amounts are stored as integer paisa (1 NPR = 100 paisa) to avoid float rounding errors.
 */
final class Money
{
    public static function toPaisa(string|int|float $rupees): int
    {
        if (! is_numeric($rupees)) {
            throw new InvalidArgumentException('Amount must be numeric.');
        }

        return (int) round(((float) $rupees) * 100);
    }

    public static function toRupees(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    /** Nepali-style grouping is not required on receipts; standard grouping with currency prefix. */
    public static function format(int $paisa): string
    {
        return 'Rs. '.number_format($paisa / 100, 2);
    }

    /**
     * Split a VAT-inclusive total into [taxable, vat].
     *
     * @return array{0:int,1:int}
     */
    public static function splitInclusiveVat(int $total, float $ratePercent): array
    {
        if ($ratePercent <= 0) {
            return [$total, 0];
        }

        $vat = (int) round($total * $ratePercent / (100 + $ratePercent));

        return [$total - $vat, $vat];
    }
}
