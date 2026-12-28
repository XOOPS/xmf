<?php

declare(strict_types=1);

namespace Xmf\Test\Query;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ComparisonOperator;
use Xmf\Query\TypedCriteriaItem;

final class TypedCriteriaItemTest extends TestCase
{
    public function testRenderPreparedEqual(): void
    {
        $item = new TypedCriteriaItem('name', 'test');
        $sql = $item->renderPrepared();
        $this->assertMatchesRegularExpression('/^name = :p_name_\d+$/', $sql);
    }

    public function testRenderPreparedWithPrefix(): void
    {
        $item = new TypedCriteriaItem('id', 5, ComparisonOperator::Equal, 't');
        $sql = $item->renderPrepared();
        $this->assertStringStartsWith('t.id =', $sql);
    }

    public function testRenderPreparedWithFunction(): void
    {
        $item = new TypedCriteriaItem('name', 'test', ComparisonOperator::Equal, null, 'UPPER');
        $sql = $item->renderPrepared();
        $this->assertStringStartsWith('UPPER(name) =', $sql);
    }

    public function testRenderPreparedIsNull(): void
    {
        $item = new TypedCriteriaItem('deleted_at', null, ComparisonOperator::IsNull);
        $this->assertSame('deleted_at IS NULL', $item->renderPrepared());
    }

    public function testRenderPreparedIsNotNull(): void
    {
        $item = new TypedCriteriaItem('email', null, ComparisonOperator::IsNotNull);
        $this->assertSame('email IS NOT NULL', $item->renderPrepared());
    }

    public function testGetBindParamsForEqual(): void
    {
        $item = new TypedCriteriaItem('name', 'test');
        $params = $item->getBindParams();
        $this->assertCount(1, $params);
        $this->assertContains('test', $params);
    }

    public function testGetBindParamsForIsNull(): void
    {
        $item = new TypedCriteriaItem('field', null, ComparisonOperator::IsNull);
        $this->assertSame([], $item->getBindParams());
    }

    public function testRenderPreparedIn(): void
    {
        $item = new TypedCriteriaItem('status', [1, 2, 3], ComparisonOperator::In);
        $sql = $item->renderPrepared();
        $this->assertStringContainsString('IN (', $sql);
    }

    public function testRenderPreparedBetween(): void
    {
        $item = new TypedCriteriaItem('age', [18, 65], ComparisonOperator::Between);
        $sql = $item->renderPrepared();
        $this->assertStringContainsString('BETWEEN', $sql);
        $this->assertStringContainsString('AND', $sql);
    }
}
