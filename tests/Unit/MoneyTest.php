<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_idr_without_decimals(): void
    {
        $this->assertSame('Rp 1.500.000', Money::format('1500000.00'));
        $this->assertSame('Rp 0', Money::format('0.00'));
        $this->assertSame('Rp 49.500', Money::format(49500));
    }

    public function test_exact_decimal_arithmetic_helpers(): void
    {
        $this->assertSame('100000.00', Money::normalize('100000'));
        $this->assertSame('15000.50', Money::normalize('15000.5'));
        $this->assertSame('-250.25', Money::normalize('-250.25'));

        $this->assertSame('150000.00', Money::add('100000.00', '50000.00'));
        $this->assertSame('100.05', Money::add('99.99', '0.06'));
        $this->assertSame('80000.00', Money::sub('100000.00', '20000.00'));
        $this->assertSame('-10.25', Money::sub('10.00', '20.25'));

        $this->assertSame(0, Money::compare('0.00', 0));
        $this->assertSame(1, Money::compare('75000.00', '52500.00'));
        $this->assertSame(-1, Money::compare('50000.00', '75000.00'));

        $this->assertSame('20000.00', Money::percent('100000.00', '20.00'));
        $this->assertSame('11625.00', Money::percent('75000.00', '15.50'));
        $this->assertSame('33.33', Money::percent('100.01', '33.33'));
        $this->assertSame('52500.00', Money::percent('75000.00', 70));

        $this->assertSame('150000.00', Money::sum(['100000.00', '49999.50', '0.50']));
        $this->assertSame('0.00', Money::sum([]));
    }
}
