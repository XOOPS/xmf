<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Money;

final class MoneyTest extends TestCase
{
    public function testConstructorDefaults(): void
    {
        $money = new Money(1000);
        $this->assertSame(1000, $money->amount);
        $this->assertSame('USD', $money->currency);
    }

    public function testFormatted(): void
    {
        $money = new Money(1050, 'USD');
        $this->assertSame('10.50 USD', $money->formatted());
    }

    public function testFormattedLargeAmount(): void
    {
        $money = new Money(123456, 'EUR');
        $this->assertSame('1,234.56 EUR', $money->formatted());
    }

    public function testAdd(): void
    {
        $a = new Money(100, 'USD');
        $b = new Money(200, 'USD');
        $result = $a->add($b);
        $this->assertSame(300, $result->amount);
        $this->assertSame('USD', $result->currency);
    }

    public function testAddDifferentCurrencyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Money(100, 'USD'))->add(new Money(100, 'EUR'));
    }

    public function testSubtract(): void
    {
        $a = new Money(500, 'USD');
        $b = new Money(200, 'USD');
        $result = $a->subtract($b);
        $this->assertSame(300, $result->amount);
    }

    public function testSubtractDifferentCurrencyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Money(100, 'USD'))->subtract(new Money(100, 'EUR'));
    }

    public function testToString(): void
    {
        $money = new Money(1050, 'USD');
        $this->assertSame('10.50 USD', (string) $money);
    }

    public function testJsonSerialize(): void
    {
        $money = new Money(1050, 'USD');
        $json = json_encode($money);
        $this->assertSame('{"amount":1050,"currency":"USD"}', $json);
    }
}
