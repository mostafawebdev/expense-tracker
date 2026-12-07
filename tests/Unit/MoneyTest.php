<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /** @return array<string, array{0:string, 1:int}> */
    public static function amounts(): array
    {
        return [
            'plain' => ['250', 25_000],
            'two decimals' => ['250.75', 25_075],
            'one decimal' => ['250.5', 25_050],
            'thousands separator' => ['1,250.75', 125_075],
            'space separator' => ['1 250.75', 125_075],
            'leading zero' => ['0.09', 9],
            'zero' => ['0', 0],
            'negative' => ['-30.50', -3_050],
            'surrounding space' => ['  42.00  ', 4_200],
        ];
    }

    #[DataProvider('amounts')]
    public function test_it_reads_what_a_person_types(string $typed, int $expected): void
    {
        $this->assertSame($expected, Money::toCents($typed));
    }

    public function test_it_refuses_more_than_two_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents('10.005');
    }

    public function test_it_refuses_letters(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents('about 40');
    }

    public function test_it_refuses_an_empty_string(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents('');
    }

    public function test_null_is_zero(): void
    {
        $this->assertSame(0, Money::toCents(null));
    }

    public function test_it_writes_a_plain_decimal_for_csv(): void
    {
        $this->assertSame('1250.75', Money::toDecimal(125_075));
        $this->assertSame('0.09', Money::toDecimal(9));
        $this->assertSame('-30.50', Money::toDecimal(-3_050));
    }

    public function test_it_groups_thousands_for_the_screen(): void
    {
        $this->assertSame('1,250.75', Money::format(125_075));
        $this->assertSame('12,345,678.90', Money::format(1_234_567_890));
        $this->assertSame('0.05', Money::format(5));
        $this->assertSame('-1,000.00', Money::format(-100_000));
    }
}
