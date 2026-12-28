<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\SortOrder;
use Xmf\Presentation\TableStateManager;

final class TableStateManagerTest extends TestCase
{
    public function testConstructor(): void
    {
        $state = new TableStateManager('name', SortOrder::Asc, 1, 20, []);
        $this->assertSame('name', $state->sortField);
        $this->assertSame(SortOrder::Asc, $state->sortOrder);
        $this->assertSame(1, $state->currentPage);
        $this->assertSame(20, $state->perPage);
    }

    public function testToCriteria(): void
    {
        $state = new TableStateManager('name', SortOrder::Desc, 2, 10, []);
        $criteria = $state->toCriteria();
        $this->assertInstanceOf(\CriteriaCompo::class, $criteria);
        $this->assertSame('name', $criteria->getSort());
        $this->assertSame('DESC', $criteria->getOrder());
        $this->assertSame(10, $criteria->getLimit());
        $this->assertSame(10, $criteria->getStart()); // page 2, 10 per page
    }

    public function testFromRequestDefaults(): void
    {
        $state = TableStateManager::fromRequest(['sort' => 'title', 'per_page' => 25]);
        $this->assertSame('title', $state->sortField);
        $this->assertSame(25, $state->perPage);
    }

    public function testTheSortFieldFromTheAddressIsTheNameOfAColumn(): void
    {
        $before = $_GET;
        try {
            foreach (['title' => 'title', 'a.title' => 'a.title', 'title, uid' => 'created', '(SELECT 1)' => 'created', '1' => 'created'] as $asked => $used) {
                $_GET = ['sort' => (string) $asked];
                self::assertSame($used, TableStateManager::fromRequest(['sort' => 'created'])->sortField, (string) $asked);
            }
        } finally {
            $_GET = $before;
        }
    }
}
