<?php

declare(strict_types=1);

namespace Xmf\Test\Crud;

use PHPUnit\Framework\TestCase;
use Xmf\Crud\ResourceDefinition;
use Xmf\Crud\ResourceQuery;

/**
 * @covers \Xmf\Crud\ResourceQuery
 */
final class ResourceQueryTest extends TestCase
{
    public function testDirectConstruction(): void
    {
        $query = new ResourceQuery(
            page: 3,
            perPage: 15,
            sortField: 'title',
            sortDirection: 'ASC',
            filters: ['status' => 'published'],
        );

        self::assertSame(3, $query->page);
        self::assertSame(15, $query->perPage);
        self::assertSame('title', $query->sortField);
        self::assertSame('ASC', $query->sortDirection);
        self::assertSame(['status' => 'published'], $query->filters);
    }

    public function testDefaultValues(): void
    {
        $query = new ResourceQuery();

        self::assertSame(1, $query->page);
        self::assertSame(25, $query->perPage);
        self::assertSame('id', $query->sortField);
        self::assertSame('DESC', $query->sortDirection);
        self::assertSame([], $query->filters);
    }

    public function testOffsetCalculation(): void
    {
        self::assertSame(0, (new ResourceQuery(page: 1, perPage: 10))->offset());
        self::assertSame(10, (new ResourceQuery(page: 2, perPage: 10))->offset());
        self::assertSame(40, (new ResourceQuery(page: 3, perPage: 20))->offset());
    }

    // ---------------------------------------------------------------
    // fromRequest
    // ---------------------------------------------------------------

    public function testFromRequestWithAllParams(): void
    {
        $def = new ResourceDefinition(
            resourceName: 'post',
            tableName: 'posts',
            allowedSortFields: ['id', 'title'],
            defaultSortField: 'id',
        );

        $query = ResourceQuery::fromRequest([
            'page' => '2',
            'per_page' => '10',
            'sort' => 'title',
            'direction' => 'asc',
            'filters' => ['status' => 'active'],
        ], $def);

        self::assertSame(2, $query->page);
        self::assertSame(10, $query->perPage);
        self::assertSame('title', $query->sortField);
        self::assertSame('ASC', $query->sortDirection);
        self::assertSame(['status' => 'active'], $query->filters);
    }

    public function testFromRequestWithDefaults(): void
    {
        $def = new ResourceDefinition(
            resourceName: 'post',
            tableName: 'posts',
            defaultSortField: 'created_at',
            defaultSortDirection: 'DESC',
            defaultPerPage: 15,
        );

        $query = ResourceQuery::fromRequest([], $def);

        self::assertSame(1, $query->page);
        self::assertSame(15, $query->perPage);
        self::assertSame('created_at', $query->sortField);
        self::assertSame('DESC', $query->sortDirection);
        self::assertSame([], $query->filters);
    }

    public function testFromRequestFiltersNonScalarValues(): void
    {
        $def = new ResourceDefinition(resourceName: 'x', tableName: 'x');

        $query = ResourceQuery::fromRequest([
            'filters' => [
                'good' => 'value',
                'number' => 42,
                'null_ok' => null,
                'bad_array' => [1, 2],
                'bad_object' => new \stdClass(),
            ],
        ], $def);

        self::assertSame([
            'good' => 'value',
            'number' => 42,
            'null_ok' => null,
        ], $query->filters);
    }
}
