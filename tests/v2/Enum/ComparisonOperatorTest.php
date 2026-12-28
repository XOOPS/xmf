<?php

declare(strict_types=1);

namespace Xmf\Test\Enum;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ComparisonOperator;

final class ComparisonOperatorTest extends TestCase
{
    public function testResolveWithEnumInstance(): void
    {
        $op = ComparisonOperator::Equal;
        $this->assertSame($op, ComparisonOperator::resolve($op));
    }

    public function testResolveWithString(): void
    {
        $this->assertSame(ComparisonOperator::Equal, ComparisonOperator::resolve('='));
        $this->assertSame(ComparisonOperator::Like, ComparisonOperator::resolve('LIKE'));
        $this->assertSame(ComparisonOperator::GreaterThan, ComparisonOperator::resolve('>'));
    }

    public function testResolveThrowsOnInvalidString(): void
    {
        $this->expectException(\ValueError::class);
        ComparisonOperator::resolve('INVALID');
    }
}
