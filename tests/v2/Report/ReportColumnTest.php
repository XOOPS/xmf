<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\AggregateFunction;
use Xmf\Report\ReportColumn;

final class ReportColumnTest extends TestCase
{
    public function testSimpleColumn(): void
    {
        $col = new ReportColumn(name: 'category', label: 'Category');

        self::assertSame('category', $col->name);
        self::assertSame('Category', $col->label);
        self::assertNull($col->aggregate);
        self::assertNull($col->format);
    }

    public function testAggregateColumn(): void
    {
        $col = new ReportColumn(
            name: 'amount',
            label: 'Total Amount',
            aggregate: AggregateFunction::Sum,
            format: 'currency',
        );

        self::assertSame(AggregateFunction::Sum, $col->aggregate);
        self::assertSame('currency', $col->format);
    }

    public function testToSqlExpressionSimple(): void
    {
        $col = new ReportColumn(name: 'name', label: 'Name');
        self::assertSame('name', $col->toSqlExpression());
    }

    public function testToSqlExpressionWithAggregate(): void
    {
        $col = new ReportColumn(name: 'amount', label: 'Sum', aggregate: AggregateFunction::Sum);
        self::assertSame('SUM(amount)', $col->toSqlExpression());
    }

    public function testToSqlExpressionAllAggregates(): void
    {
        self::assertSame('COUNT(id)', (new ReportColumn('id', 'Count', AggregateFunction::Count))->toSqlExpression());
        self::assertSame('AVG(score)', (new ReportColumn('score', 'Avg', AggregateFunction::Avg))->toSqlExpression());
        self::assertSame('MIN(price)', (new ReportColumn('price', 'Min', AggregateFunction::Min))->toSqlExpression());
        self::assertSame('MAX(price)', (new ReportColumn('price', 'Max', AggregateFunction::Max))->toSqlExpression());
    }

    public function testJsonSerialize(): void
    {
        $col = new ReportColumn('amount', 'Total', AggregateFunction::Sum, 'currency');
        $json = json_encode($col, JSON_THROW_ON_ERROR);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('amount', $data['name']);
        self::assertSame('Total', $data['label']);
        self::assertSame('SUM', $data['aggregate']);
        self::assertSame('currency', $data['format']);
    }

    public function testJsonSerializeNullAggregate(): void
    {
        $col = new ReportColumn('name', 'Name');
        $data = json_decode(json_encode($col, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        self::assertNull($data['aggregate']);
        self::assertNull($data['format']);
    }
}
