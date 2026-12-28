<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\TemporalQueryTrait;

final class TemporalQueryTraitTest extends TestCase
{
    private function createHandler(): object
    {
        return new class {
            use TemporalQueryTrait;
        };
    }

    public function testGetPublishedCriteria(): void
    {
        $handler = $this->createHandler();
        $criteria = $handler->getPublishedCriteria();
        $this->assertInstanceOf(\CriteriaCompo::class, $criteria);
        $sql = $criteria->render();
        $this->assertStringContainsString('date_publish', $sql);
    }

    public function testApplyPublishWindow(): void
    {
        $handler = $this->createHandler();
        $criteria = new \CriteriaCompo();
        $handler->applyPublishWindow($criteria, 'pub_date', 'exp_date');
        $sql = $criteria->render();
        $this->assertStringContainsString('pub_date', $sql);
    }
}
