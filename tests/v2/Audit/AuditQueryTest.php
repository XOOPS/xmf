<?php

declare(strict_types=1);

namespace Xmf\Test\Audit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Audit\AuditQuery;

#[CoversClass(AuditQuery::class)]
final class AuditQueryTest extends TestCase
{
    #[Test]
    public function defaultsAreAllNullExceptLimit(): void
    {
        $query = new AuditQuery();

        self::assertNull($query->actorId);
        self::assertNull($query->entityType);
        self::assertNull($query->entityId);
        self::assertNull($query->action);
        self::assertNull($query->module);
        self::assertNull($query->since);
        self::assertNull($query->until);
        self::assertSame(100, $query->limit);
    }

    #[Test]
    public function namedParametersWork(): void
    {
        $query = new AuditQuery(
            actorId: 42,
            entityType: 'article',
            limit: 25,
        );

        self::assertSame(42, $query->actorId);
        self::assertSame('article', $query->entityType);
        self::assertNull($query->entityId);
        self::assertNull($query->action);
        self::assertNull($query->module);
        self::assertNull($query->since);
        self::assertNull($query->until);
        self::assertSame(25, $query->limit);
    }

    #[Test]
    public function allFiltersSet(): void
    {
        $query = new AuditQuery(
            actorId: 1,
            entityType: 'category',
            entityId: 10,
            action: 'delete',
            module: 'publisher',
            since: 1700000000,
            until: 1700099999,
            limit: 50,
        );

        self::assertSame(1, $query->actorId);
        self::assertSame('category', $query->entityType);
        self::assertSame(10, $query->entityId);
        self::assertSame('delete', $query->action);
        self::assertSame('publisher', $query->module);
        self::assertSame(1700000000, $query->since);
        self::assertSame(1700099999, $query->until);
        self::assertSame(50, $query->limit);
    }

    #[Test]
    public function classIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(AuditQuery::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function doesNotImplementJsonSerializable(): void
    {
        $ref = new \ReflectionClass(AuditQuery::class);
        self::assertFalse($ref->implementsInterface(\JsonSerializable::class));
    }
}
