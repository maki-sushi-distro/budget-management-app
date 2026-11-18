<?php

namespace Tests\Unit\Domain;

use App\Domain\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_accepts_canonical_two_decimal_strings(): void
    {
        $this->assertSame(15000, Money::parse('150.00'));
        $this->assertSame(1, Money::parse('0.01'));
        $this->assertSame('150.00', Money::format(15000));
        $this->assertSame('-1.23', Money::format(-123));
    }

    #[DataProvider('invalidMoney')]
    public function test_money_rejects_signs_exponents_separators_three_decimals_and_overflow(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::parse($value);
    }

    public static function invalidMoney(): array
    {
        return [
            ['+1.00'],
            ['-1.00'],
            ['1e2'],
            ['1,000.00'],
            ['1.001'],
            ['1.0'],
            ['01.00'],
            ['10000000000.00'],
        ];
    }
}
