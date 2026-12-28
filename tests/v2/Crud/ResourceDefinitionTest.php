<?php

declare(strict_types=1);

namespace Xmf\Test\Crud;

use PHPUnit\Framework\TestCase;
use Xmf\Crud\ResourceDefinition;

/**
 * @covers \Xmf\Crud\ResourceDefinition
 */
final class ResourceDefinitionTest extends TestCase
{
    private ResourceDefinition $def;

    protected function setUp(): void
    {
        $this->def = new ResourceDefinition(
            resourceName: 'post',
            tableName: 'xmfblog_posts',
            idField: 'post_id',
            allowedSortFields: ['post_id', 'title', 'date_created'],
            defaultSortField: 'date_created',
            defaultSortDirection: 'DESC',
            defaultPerPage: 20,
            maxPerPage: 50,
        );
    }

    // ---------------------------------------------------------------
    // Construction
    // ---------------------------------------------------------------

    public function testConstructionWithDefaults(): void
    {
        $def = new ResourceDefinition(resourceName: 'item', tableName: 'items');

        self::assertSame('item', $def->resourceName);
        self::assertSame('items', $def->tableName);
        self::assertSame('id', $def->idField);
        self::assertSame([], $def->allowedSortFields);
        self::assertSame('id', $def->defaultSortField);
        self::assertSame('DESC', $def->defaultSortDirection);
        self::assertSame(25, $def->defaultPerPage);
        self::assertSame(100, $def->maxPerPage);
    }

    public function testConstructionWithCustomValues(): void
    {
        self::assertSame('post', $this->def->resourceName);
        self::assertSame('xmfblog_posts', $this->def->tableName);
        self::assertSame('post_id', $this->def->idField);
        self::assertSame(['post_id', 'title', 'date_created'], $this->def->allowedSortFields);
        self::assertSame('date_created', $this->def->defaultSortField);
        self::assertSame('DESC', $this->def->defaultSortDirection);
        self::assertSame(20, $this->def->defaultPerPage);
        self::assertSame(50, $this->def->maxPerPage);
    }

    // ---------------------------------------------------------------
    // normalizeSortField
    // ---------------------------------------------------------------

    public function testNormalizeSortFieldWithValidField(): void
    {
        self::assertSame('title', $this->def->normalizeSortField('title'));
        self::assertSame('post_id', $this->def->normalizeSortField('post_id'));
    }

    public function testNormalizeSortFieldFallsBackOnInvalid(): void
    {
        self::assertSame('date_created', $this->def->normalizeSortField('nonexistent'));
        self::assertSame('date_created', $this->def->normalizeSortField(''));
        self::assertSame('date_created', $this->def->normalizeSortField(null));
    }

    // ---------------------------------------------------------------
    // normalizeSortDirection
    // ---------------------------------------------------------------

    public function testNormalizeSortDirectionValid(): void
    {
        self::assertSame('ASC', $this->def->normalizeSortDirection('ASC'));
        self::assertSame('DESC', $this->def->normalizeSortDirection('DESC'));
        self::assertSame('ASC', $this->def->normalizeSortDirection('asc'));
        self::assertSame('DESC', $this->def->normalizeSortDirection('desc'));
    }

    public function testNormalizeSortDirectionFallsBack(): void
    {
        self::assertSame('DESC', $this->def->normalizeSortDirection('invalid'));
        self::assertSame('DESC', $this->def->normalizeSortDirection(null));
    }

    // ---------------------------------------------------------------
    // normalizePerPage
    // ---------------------------------------------------------------

    public function testNormalizePerPageValid(): void
    {
        self::assertSame(10, $this->def->normalizePerPage(10));
        self::assertSame(1, $this->def->normalizePerPage(1));
        self::assertSame(50, $this->def->normalizePerPage(50));
    }

    public function testNormalizePerPageClamps(): void
    {
        self::assertSame(50, $this->def->normalizePerPage(100)); // clamped to max
        self::assertSame(20, $this->def->normalizePerPage(0)); // below 1 → default
        self::assertSame(20, $this->def->normalizePerPage(-5)); // negative → default
        self::assertSame(20, $this->def->normalizePerPage(null)); // null → default
    }

    // ---------------------------------------------------------------
    // normalizePage
    // ---------------------------------------------------------------

    public function testNormalizePageValid(): void
    {
        self::assertSame(1, $this->def->normalizePage(1));
        self::assertSame(5, $this->def->normalizePage(5));
    }

    public function testNormalizePageMinimumIsOne(): void
    {
        self::assertSame(1, $this->def->normalizePage(0));
        self::assertSame(1, $this->def->normalizePage(-3));
        self::assertSame(1, $this->def->normalizePage(null));
    }
}
