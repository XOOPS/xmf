<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\AggregateFunction;
use Xmf\Report\ReportColumn;
use Xmf\Report\ReportDefinition;

final class ReportDefinitionTest extends TestCase
{
    public function testBasicConstruction(): void
    {
        $def = new ReportDefinition('Sales Report', 'orders');

        self::assertSame('Sales Report', $def->getTitle());
        self::assertSame('orders', $def->getTable());
        self::assertSame([], $def->getColumns());
    }

    public function testAddColumn(): void
    {
        $def = new ReportDefinition('Test', 'items');
        $def->addColumn(new ReportColumn('name', 'Name'));
        $def->addColumn(new ReportColumn('price', 'Price'));

        self::assertCount(2, $def->getColumns());
        self::assertSame('name', $def->getColumns()[0]->name);
    }

    public function testToQueryBuilderSimple(): void
    {
        $def = new ReportDefinition('Test', 'products');
        $def->addColumn(new ReportColumn('name', 'Name'));
        $def->addColumn(new ReportColumn('price', 'Price'));

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('products', $sql);
        self::assertStringContainsString('name', $sql);
        self::assertStringContainsString('price', $sql);
    }

    public function testToQueryBuilderWithAggregate(): void
    {
        $def = new ReportDefinition('Summary', 'orders');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Total', AggregateFunction::Sum));
        $def->groupBy('category');

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('SUM(amount)', $sql);
        self::assertStringContainsString('GROUP BY', $sql);
        self::assertStringContainsString('category', $sql);
    }

    public function testToQueryBuilderWithFilter(): void
    {
        $def = new ReportDefinition('Filtered', 'items');
        $def->addColumn(new ReportColumn('name', 'Name'));
        $def->filter('status', '=', 'active');

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('status', $sql);
    }

    public function testToQueryBuilderWithOrderBy(): void
    {
        $def = new ReportDefinition('Sorted', 'items');
        $def->addColumn(new ReportColumn('name', 'Name'));
        $def->orderBy('name', 'DESC');

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('ORDER BY', $sql);
        self::assertStringContainsString('DESC', $sql);
    }

    public function testToQueryBuilderWithLimit(): void
    {
        $def = new ReportDefinition('Limited', 'items');
        $def->addColumn(new ReportColumn('id', 'ID'));
        $def->limit(50, 10);

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('LIMIT', $sql);
    }

    public function testToQueryBuilderWithHaving(): void
    {
        $def = new ReportDefinition('Having Test', 'orders');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Total', AggregateFunction::Sum));
        $def->groupBy('category');
        $def->having('SUM(amount) > 100');

        $query = $def->toQueryBuilder();
        $sql = $query->toSql();

        self::assertStringContainsString('HAVING', $sql);
        self::assertStringContainsString('SUM(amount) > 100', $sql);
    }

    public function testJsonSerialize(): void
    {
        $def = new ReportDefinition('Test', 'items');
        $def->addColumn(new ReportColumn('name', 'Name'));
        $def->filter('active', '=', 1);
        $def->limit(10);

        $json = json_encode($def, JSON_THROW_ON_ERROR);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('Test', $data['title']);
        self::assertSame('items', $data['table']);
        self::assertCount(1, $data['columns']);
        self::assertCount(1, $data['filters']);
        self::assertSame(10, $data['limit']);
    }

    public function testFluentChaining(): void
    {
        $def = new ReportDefinition('Chain', 'data');

        $result = $def
            ->addColumn(new ReportColumn('a', 'A'))
            ->groupBy('a')
            ->having('COUNT(*) > 1')
            ->filter('x', '>', 0)
            ->orderBy('a')
            ->limit(100);

        self::assertSame($def, $result);
    }
}
