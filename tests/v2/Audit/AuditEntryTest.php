<?php

declare(strict_types=1);

namespace Xmf\Test\Audit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Audit\AuditEntry;

#[CoversClass(AuditEntry::class)]
final class AuditEntryTest extends TestCase
{
    #[Test]
    public function constructionStoresAllProperties(): void
    {
        $entry = new AuditEntry(
            id: 1,
            actorId: 42,
            actorIp: '192.168.1.1',
            entityType: 'article',
            entityId: 100,
            action: 'update',
            oldValues: '{"title":"Old"}',
            newValues: '{"title":"New"}',
            module: 'publisher',
            createdAt: 1700000000,
        );

        self::assertSame(1, $entry->id);
        self::assertSame(42, $entry->actorId);
        self::assertSame('192.168.1.1', $entry->actorIp);
        self::assertSame('article', $entry->entityType);
        self::assertSame(100, $entry->entityId);
        self::assertSame('update', $entry->action);
        self::assertSame('{"title":"Old"}', $entry->oldValues);
        self::assertSame('{"title":"New"}', $entry->newValues);
        self::assertSame('publisher', $entry->module);
        self::assertSame(1700000000, $entry->createdAt);
    }

    #[Test]
    public function jsonSerializeReturnsAllFields(): void
    {
        $entry = new AuditEntry(
            id: 5,
            actorId: 10,
            actorIp: '10.0.0.1',
            entityType: 'category',
            entityId: 3,
            action: 'create',
            oldValues: '{}',
            newValues: '{"name":"Test"}',
            module: 'blog',
            createdAt: 1700000100,
        );

        $json = $entry->jsonSerialize();

        self::assertSame([
            'id' => 5,
            'actorId' => 10,
            'actorIp' => '10.0.0.1',
            'entityType' => 'category',
            'entityId' => 3,
            'action' => 'create',
            'oldValues' => '{}',
            'newValues' => '{"name":"Test"}',
            'module' => 'blog',
            'createdAt' => 1700000100,
        ], $json);
    }

    #[Test]
    public function jsonEncodeProducesValidJson(): void
    {
        $entry = new AuditEntry(
            id: 1,
            actorId: 1,
            actorIp: '127.0.0.1',
            entityType: 'item',
            entityId: 1,
            action: 'delete',
            oldValues: '{"k":"v"}',
            newValues: '{}',
            module: 'test',
            createdAt: 1700000000,
        );

        $encoded = json_encode($entry);
        self::assertIsString($encoded);
        self::assertTrue(json_validate($encoded));

        $decoded = json_decode($encoded, true);
        self::assertSame(1, $decoded['id']);
        self::assertSame('delete', $decoded['action']);
    }

    #[Test]
    public function classIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(AuditEntry::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function implementsJsonSerializable(): void
    {
        $ref = new \ReflectionClass(AuditEntry::class);
        self::assertTrue($ref->implementsInterface(\JsonSerializable::class));
    }

    #[Test]
    public function emptyStringValues(): void
    {
        $entry = new AuditEntry(
            id: 0,
            actorId: 0,
            actorIp: '',
            entityType: '',
            entityId: 0,
            action: '',
            oldValues: '',
            newValues: '',
            module: '',
            createdAt: 0,
        );

        self::assertSame(0, $entry->id);
        self::assertSame('', $entry->actorIp);
        self::assertSame('', $entry->module);
    }

    #[Test]
    public function specialCharactersInStringFields(): void
    {
        $entry = new AuditEntry(
            id: 1,
            actorId: 1,
            actorIp: '::1',
            entityType: "entity'type",
            entityId: 1,
            action: 'update',
            oldValues: '{"msg":"Hello \"World\""}',
            newValues: '{"msg":"<script>alert(1)</script>"}',
            module: 'mod-test',
            createdAt: 1700000000,
        );

        self::assertSame("entity'type", $entry->entityType);
        self::assertSame('{"msg":"Hello \"World\""}', $entry->oldValues);
        self::assertSame('{"msg":"<script>alert(1)</script>"}', $entry->newValues);
    }
}
