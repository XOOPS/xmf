<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Pagination\PaginatedResult;
use Xmf\Presentation\Action;
use Xmf\Presentation\Cell;
use Xmf\Presentation\Column;
use Xmf\Presentation\DataTable;

final class DataTableTest extends TestCase
{
    public function testBuildsEscapingNeutralTypedViewModel(): void
    {
        $result = PaginatedResult::fromArray([
            ['quote_id' => 7, 'title' => '<script>alert(1)</script>', 'online' => 1],
        ], 21, 2, 10);

        $table = DataTable::create('quote_id')
            ->columns([
                Column::text('title', 'Title')->sortable('title'),
                Column::boolean('online', 'Online', 'Yes', 'No'),
                Column::custom('summary', 'Summary', static fn(): Cell => Cell::link('Read', 'view.php?id=7')),
            ])
            ->actions([Action::edit('quote.php?op=edit&id={id}', 'Edit')])
            ->data($result)
            ->baseUrl('quote.php?op=list')
            ->sort('title', 'desc');

        $view = $table->toArray();

        self::assertSame('<script>alert(1)</script>', $view['rows'][0]['cells']['title']['text']);
        self::assertSame('text', $view['rows'][0]['cells']['title']['type']);
        self::assertSame('status', $view['rows'][0]['cells']['online']['type']);
        self::assertSame('link', $view['rows'][0]['cells']['summary']['type']);
        self::assertSame('quote.php?op=edit&id=7', $view['rows'][0]['actions'][0]['url']);
        self::assertSame(3, $view['pagination']['totalPages']);
        self::assertSame(['column' => 'title', 'direction' => 'DESC'], $view['sort']);
        self::assertSame('quote.php?op=list&sort=title&order=asc', $view['columns'][0]['sortUrl']);
        self::assertTrue($view['columns'][0]['active']);
    }

    public function testRejectsSortFieldThatWasNotAllowlistedByColumns(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DataTable::create()
            ->columns([Column::text('title', 'Title')->sortable()])
            ->sort('title DESC; DROP TABLE users');
    }

    public function testLazyPaginationRunsSourceOnlyOnce(): void
    {
        $calls = 0;
        $result = PaginatedResult::lazy(static function () use (&$calls): array {
            ++$calls;

            return [['id' => 1]];
        }, 1, 1, 20);

        self::assertSame(0, $calls);
        self::assertSame([['id' => 1]], $result->items());
        self::assertSame([['id' => 1]], $result->items());
        self::assertSame(1, $calls);
    }
}
