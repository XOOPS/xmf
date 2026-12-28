<?php

declare(strict_types=1);

namespace Xmf\Test\Pagination;

use PHPUnit\Framework\TestCase;
use Xmf\Pagination\PaginatedResult;

final class PaginatedResultTest extends TestCase
{
    // ----------------------------------------------------------------
    // Computed properties
    // ----------------------------------------------------------------

    public function testTotalPages(): void
    {
        $result = PaginatedResult::fromArray(['a', 'b'], 25, 1, 10);

        $this->assertSame(3, $result->totalPages());
    }

    public function testTotalPagesExactDivision(): void
    {
        $result = PaginatedResult::fromArray([], 20, 1, 10);

        $this->assertSame(2, $result->totalPages());
    }

    public function testTotalPagesWithZeroTotal(): void
    {
        $result = PaginatedResult::fromArray([], 0, 1, 10);

        $this->assertSame(0, $result->totalPages());
    }

    public function testHasNextPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 1, 10);

        $this->assertTrue($result->hasNextPage());
    }

    public function testHasNextPageOnLastPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 3, 10);

        $this->assertFalse($result->hasNextPage());
    }

    public function testHasPreviousPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 2, 10);

        $this->assertTrue($result->hasPreviousPage());
    }

    public function testHasPreviousPageOnFirstPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 1, 10);

        $this->assertFalse($result->hasPreviousPage());
    }

    public function testNextPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 1, 10);

        $this->assertSame(2, $result->nextPage());
    }

    public function testNextPageClampedToTotalPages(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 3, 10);

        $this->assertSame(3, $result->nextPage());
    }

    public function testPreviousPage(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 3, 10);

        $this->assertSame(2, $result->previousPage());
    }

    public function testPreviousPageClampedToOne(): void
    {
        $result = PaginatedResult::fromArray(['a'], 25, 1, 10);

        $this->assertSame(1, $result->previousPage());
    }

    public function testOffset(): void
    {
        $result = PaginatedResult::fromArray([], 25, 3, 10);

        $this->assertSame(20, $result->offset());
    }

    public function testOffsetFirstPage(): void
    {
        $result = PaginatedResult::fromArray([], 25, 1, 10);

        $this->assertSame(0, $result->offset());
    }

    public function testIsEmpty(): void
    {
        $result = PaginatedResult::fromArray([], 0, 1, 10);

        $this->assertTrue($result->isEmpty());
    }

    public function testIsNotEmpty(): void
    {
        $result = PaginatedResult::fromArray(['a'], 1, 1, 10);

        $this->assertFalse($result->isEmpty());
    }

    public function testCount(): void
    {
        $result = PaginatedResult::fromArray(['a', 'b', 'c'], 25, 1, 10);

        $this->assertSame(3, $result->count());
    }

    // ----------------------------------------------------------------
    // Factory methods
    // ----------------------------------------------------------------

    public function testFromArray(): void
    {
        $result = PaginatedResult::fromArray(['x', 'y'], 50, 2, 10);

        $this->assertSame(['x', 'y'], $result->items());
        $this->assertSame(50, $result->total);
        $this->assertSame(2, $result->page);
        $this->assertSame(10, $result->perPage);
    }

    public function testFromArrayClampsPageToMinimumOne(): void
    {
        $result = PaginatedResult::fromArray([], 10, 0, 10);

        $this->assertSame(1, $result->page);
    }

    public function testFromArrayClampsPerPageToMinimumOne(): void
    {
        $result = PaginatedResult::fromArray([], 10, 1, 0);

        $this->assertSame(1, $result->perPage);
    }

    public function testLazy(): void
    {
        $called = false;
        $result = PaginatedResult::lazy(
            function () use (&$called): array {
                $called = true;

                return ['lazy-a', 'lazy-b'];
            },
            20,
            1,
            10,
        );

        // Not called yet
        $this->assertFalse($called);
        $this->assertSame(20, $result->total);

        // Now items are resolved
        $this->assertSame(['lazy-a', 'lazy-b'], $result->items());
        $this->assertTrue($called);
    }

    public function testLazyCalledOnlyOnce(): void
    {
        $callCount = 0;
        $result = PaginatedResult::lazy(
            function () use (&$callCount): array {
                $callCount++;

                return ['a'];
            },
            10,
            1,
            10,
        );

        $result->items();
        $result->items();
        $result->items();

        $this->assertSame(1, $callCount);
    }

    public function testEmpty(): void
    {
        $result = PaginatedResult::empty();

        $this->assertSame([], $result->items());
        $this->assertSame(0, $result->total);
        $this->assertSame(1, $result->page);
        $this->assertTrue($result->isEmpty());
        $this->assertSame(0, $result->totalPages());
    }

    // ----------------------------------------------------------------
    // map()
    // ----------------------------------------------------------------

    public function testMap(): void
    {
        $result = PaginatedResult::fromArray([1, 2, 3], 30, 1, 10);
        $mapped = $result->map(fn(int $n): int => $n * 10);

        $this->assertSame([10, 20, 30], $mapped->items());
        $this->assertSame(30, $mapped->total);
        $this->assertSame(1, $mapped->page);
        $this->assertSame(10, $mapped->perPage);
    }

    public function testMapPreservesPagination(): void
    {
        $result = PaginatedResult::fromArray(['a', 'b'], 50, 3, 10);
        $mapped = $result->map(fn(string $s): string => strtoupper($s));

        $this->assertSame(['A', 'B'], $mapped->items());
        $this->assertSame(50, $mapped->total);
        $this->assertSame(3, $mapped->page);
        $this->assertSame(5, $mapped->totalPages());
    }

    // ----------------------------------------------------------------
    // toArray() / JSON
    // ----------------------------------------------------------------

    public function testToArray(): void
    {
        $result = PaginatedResult::fromArray(['a', 'b'], 25, 2, 10);

        $this->assertSame([
            'items' => ['a', 'b'],
            'total' => 25,
            'page' => 2,
            'perPage' => 10,
            'totalPages' => 3,
        ], $result->toArray());
    }

    public function testJsonSerialize(): void
    {
        $result = PaginatedResult::fromArray(['x'], 5, 1, 5);
        $json = json_encode($result, JSON_THROW_ON_ERROR);
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(['x'], $decoded['items']);
        $this->assertSame(5, $decoded['total']);
        $this->assertSame(1, $decoded['page']);
        $this->assertSame(5, $decoded['perPage']);
        $this->assertSame(1, $decoded['totalPages']);
    }

    // ----------------------------------------------------------------
    // Edge cases
    // ----------------------------------------------------------------

    public function testNextPageOnEmptyResult(): void
    {
        $result = PaginatedResult::empty();

        // totalPages is 0, so nextPage should be clamped to 1 (max of 1+1, max(1,0))
        $this->assertSame(1, $result->nextPage());
    }

    public function testSingleItemSinglePage(): void
    {
        $result = PaginatedResult::fromArray(['only'], 1, 1, 10);

        $this->assertSame(1, $result->totalPages());
        $this->assertFalse($result->hasNextPage());
        $this->assertFalse($result->hasPreviousPage());
        $this->assertSame(1, $result->count());
    }

    public function testReadonlyProperties(): void
    {
        $result = PaginatedResult::fromArray([], 50, 3, 10);

        $this->assertSame(50, $result->total);
        $this->assertSame(3, $result->page);
        $this->assertSame(10, $result->perPage);
    }
}
