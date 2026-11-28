<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_converts_rupees_to_paisa_without_float_drift(): void
    {
        $this->assertSame(1999, Money::toPaisa('19.99'));
        $this->assertSame(10, Money::toPaisa(0.1));
        $this->assertSame(100000, Money::toPaisa(1000));
    }

    public function test_splits_inclusive_vat(): void
    {
        [$taxable, $vat] = Money::splitInclusiveVat(113000, 13);
        $this->assertSame(100000, $taxable);
        $this->assertSame(13000, $vat);
        $this->assertSame(113000, $taxable + $vat);
    }

    public function test_zero_vat_rate(): void
    {
        $this->assertSame([5000, 0], Money::splitInclusiveVat(5000, 0));
    }
}
