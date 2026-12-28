<?php

declare(strict_types=1);

namespace Xmf\Test\Audit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Audit\AuditEntry;
use Xmf\Audit\AuditLogger;
use Xmf\Audit\AuditQuery;
use Xmf\Audit\Event\AuditRecorded;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use XoopsSqliteDatabase;

#[CoversClass(AuditLogger::class)]
final class AuditLoggerTest extends TestCase
{
    private XoopsSqliteDatabase $db;
    private AuditLogger $logger;

    protected function setUp(): void
    {
        $this->db = XoopsSqliteDatabase::create();
        $this->db->exec($this->createTableSql());
        $this->logger = new AuditLogger($this->db);
    }

    private function createTableSql(): string
    {
        return "CREATE TABLE IF NOT EXISTS xoops_xmf_audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_id INTEGER NOT NULL DEFAULT 0,
            actor_ip TEXT NOT NULL DEFAULT '',
            entity_type TEXT NOT NULL,
            entity_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            old_values TEXT NOT NULL DEFAULT '',
            new_values TEXT NOT NULL DEFAULT '',
            module TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL
        )";
    }

    #[Test]
    public function logReturnsAuditEntry(): void
    {
        $entry = $this->logger->log(
            actorId: 1,
            actorIp: '127.0.0.1',
            entityType: 'article',
            entityId: 10,
            action: 'create',
            module: 'publisher',
        );

        self::assertInstanceOf(AuditEntry::class, $entry);
        self::assertSame(1, $entry->actorId);
        self::assertSame('127.0.0.1', $entry->actorIp);
        self::assertSame('article', $entry->entityType);
        self::assertSame(10, $entry->entityId);
        self::assertSame('create', $entry->action);
        self::assertSame('publisher', $entry->module);
    }

    #[Test]
    public function logAutoAssignsId(): void
    {
        $entry1 = $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $entry2 = $this->logger->log(1, '127.0.0.1', 'article', 2, 'create');

        self::assertGreaterThan(0, $entry1->id);
        self::assertGreaterThan($entry1->id, $entry2->id);
    }

    #[Test]
    public function logSerializesEmptyValuesAsEmptyJson(): void
    {
        $entry = $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');

        self::assertSame('{}', $entry->oldValues);
        self::assertSame('{}', $entry->newValues);
    }

    #[Test]
    public function logSerializesValues(): void
    {
        $entry = $this->logger->log(
            actorId: 1,
            actorIp: '127.0.0.1',
            entityType: 'article',
            entityId: 1,
            action: 'update',
            oldValues: ['title' => 'Old Title'],
            newValues: ['title' => 'New Title'],
        );

        self::assertSame('{"title":"Old Title"}', $entry->oldValues);
        self::assertSame('{"title":"New Title"}', $entry->newValues);
    }

    #[Test]
    public function logDispatchesEvent(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $captured = null;
        $provider->addListener(AuditRecorded::class, function (AuditRecorded $event) use (&$captured): void {
            $captured = $event;
        });

        $logger = new AuditLogger($this->db, $bus);
        $logger->log(
            actorId: 42,
            actorIp: '10.0.0.1',
            entityType: 'category',
            entityId: 5,
            action: 'delete',
            module: 'blog',
        );

        self::assertNotNull($captured);
        self::assertSame(42, $captured->actorId);
        self::assertSame('category', $captured->entityType);
        self::assertSame(5, $captured->entityId);
        self::assertSame('delete', $captured->action);
        self::assertSame('blog', $captured->module);
    }

    #[Test]
    public function logWithoutEventBusDoesNotFail(): void
    {
        $logger = new AuditLogger($this->db);
        $entry = $logger->log(1, '127.0.0.1', 'article', 1, 'create');

        self::assertInstanceOf(AuditEntry::class, $entry);
    }

    #[Test]
    public function logSetsCreatedAt(): void
    {
        $before = time();
        $entry = $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $after = time();

        self::assertGreaterThanOrEqual($before, $entry->createdAt);
        self::assertLessThanOrEqual($after, $entry->createdAt);
    }

    #[Test]
    public function getForEntityReturnsMatchingEntries(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 10, 'create');
        $this->logger->log(1, '127.0.0.1', 'article', 10, 'update');
        $this->logger->log(1, '127.0.0.1', 'article', 20, 'create');
        $this->logger->log(1, '127.0.0.1', 'category', 10, 'create');

        $entries = $this->logger->getForEntity('article', 10);

        self::assertCount(2, $entries);
        foreach ($entries as $entry) {
            self::assertSame('article', $entry->entityType);
            self::assertSame(10, $entry->entityId);
        }
    }

    #[Test]
    public function getForEntityRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->logger->log(1, '127.0.0.1', 'article', 1, 'update');
        }

        $entries = $this->logger->getForEntity('article', 1, 3);

        self::assertCount(3, $entries);
    }

    #[Test]
    public function getForEntityReturnsEmptyArrayWhenNoMatch(): void
    {
        $entries = $this->logger->getForEntity('nonexistent', 999);

        self::assertSame([], $entries);
    }

    #[Test]
    public function getByActorReturnsMatchingEntries(): void
    {
        $this->logger->log(42, '127.0.0.1', 'article', 1, 'create');
        $this->logger->log(42, '127.0.0.1', 'category', 2, 'update');
        $this->logger->log(99, '127.0.0.1', 'article', 3, 'create');

        $entries = $this->logger->getByActor(42);

        self::assertCount(2, $entries);
        foreach ($entries as $entry) {
            self::assertSame(42, $entry->actorId);
        }
    }

    #[Test]
    public function getByActorRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->logger->log(42, '127.0.0.1', 'article', $i, 'create');
        }

        $entries = $this->logger->getByActor(42, 2);

        self::assertCount(2, $entries);
    }

    #[Test]
    public function queryWithNoFiltersReturnsAll(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $this->logger->log(2, '127.0.0.1', 'category', 2, 'update');

        $entries = $this->logger->query(new AuditQuery());

        self::assertCount(2, $entries);
    }

    #[Test]
    public function queryFiltersByActorId(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $this->logger->log(2, '127.0.0.1', 'article', 2, 'create');

        $entries = $this->logger->query(new AuditQuery(actorId: 1));

        self::assertCount(1, $entries);
        self::assertSame(1, $entries[0]->actorId);
    }

    #[Test]
    public function queryFiltersByEntityType(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $this->logger->log(1, '127.0.0.1', 'category', 1, 'create');

        $entries = $this->logger->query(new AuditQuery(entityType: 'category'));

        self::assertCount(1, $entries);
        self::assertSame('category', $entries[0]->entityType);
    }

    #[Test]
    public function queryFiltersByAction(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'update');
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'delete');

        $entries = $this->logger->query(new AuditQuery(action: 'update'));

        self::assertCount(1, $entries);
        self::assertSame('update', $entries[0]->action);
    }

    #[Test]
    public function queryFiltersByModule(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create', module: 'publisher');
        $this->logger->log(1, '127.0.0.1', 'article', 2, 'create', module: 'blog');

        $entries = $this->logger->query(new AuditQuery(module: 'publisher'));

        self::assertCount(1, $entries);
        self::assertSame('publisher', $entries[0]->module);
    }

    #[Test]
    public function queryFiltersBySinceAndUntil(): void
    {
        // Insert directly with known timestamps to avoid timing issues
        $table = $this->db->prefix('xmf_audit_log');
        $this->db->exec("INSERT INTO `{$table}` (actor_id, actor_ip, entity_type, entity_id, action, old_values, new_values, module, created_at) VALUES (1, '127.0.0.1', 'article', 1, 'create', '{}', '{}', '', 1000)");
        $this->db->exec("INSERT INTO `{$table}` (actor_id, actor_ip, entity_type, entity_id, action, old_values, new_values, module, created_at) VALUES (1, '127.0.0.1', 'article', 2, 'create', '{}', '{}', '', 2000)");
        $this->db->exec("INSERT INTO `{$table}` (actor_id, actor_ip, entity_type, entity_id, action, old_values, new_values, module, created_at) VALUES (1, '127.0.0.1', 'article', 3, 'create', '{}', '{}', '', 3000)");

        $entries = $this->logger->query(new AuditQuery(since: 1500, until: 2500));

        self::assertCount(1, $entries);
        self::assertSame(2, $entries[0]->entityId);
    }

    #[Test]
    public function queryRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->logger->log(1, '127.0.0.1', 'article', $i, 'create');
        }

        $entries = $this->logger->query(new AuditQuery(limit: 3));

        self::assertCount(3, $entries);
    }

    #[Test]
    public function queryCombinesMultipleFiltersWithAnd(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create', module: 'publisher');
        $this->logger->log(1, '127.0.0.1', 'article', 2, 'update', module: 'publisher');
        $this->logger->log(2, '127.0.0.1', 'article', 3, 'create', module: 'publisher');
        $this->logger->log(1, '127.0.0.1', 'category', 1, 'create', module: 'blog');

        $entries = $this->logger->query(new AuditQuery(
            actorId: 1,
            entityType: 'article',
            action: 'create',
            module: 'publisher',
        ));

        self::assertCount(1, $entries);
        self::assertSame(1, $entries[0]->entityId);
    }

    #[Test]
    public function pruneRemovesOldEntries(): void
    {
        $table = $this->db->prefix('xmf_audit_log');
        $old = time() - 100000;
        $recent = time() - 100;

        $this->db->exec("INSERT INTO `{$table}` (actor_id, actor_ip, entity_type, entity_id, action, old_values, new_values, module, created_at) VALUES (1, '127.0.0.1', 'article', 1, 'create', '{}', '{}', '', {$old})");
        $this->db->exec("INSERT INTO `{$table}` (actor_id, actor_ip, entity_type, entity_id, action, old_values, new_values, module, created_at) VALUES (1, '127.0.0.1', 'article', 2, 'create', '{}', '{}', '', {$recent})");

        $deleted = $this->logger->prune(50000);

        self::assertSame(1, $deleted);

        // Verify only the recent one remains
        $remaining = $this->logger->query(new AuditQuery());
        self::assertCount(1, $remaining);
        self::assertSame(2, $remaining[0]->entityId);
    }

    #[Test]
    public function pruneReturnsZeroWhenNothingToDelete(): void
    {
        $this->logger->log(1, '127.0.0.1', 'article', 1, 'create');

        $deleted = $this->logger->prune(7776000);

        self::assertSame(0, $deleted);
    }

    #[Test]
    public function createTableSqlContainsExpectedStructure(): void
    {
        $sql = AuditLogger::createTableSql();

        self::assertStringContainsString('xoops_xmf_audit_log', $sql);
        self::assertStringContainsString('actor_id', $sql);
        self::assertStringContainsString('actor_ip', $sql);
        self::assertStringContainsString('entity_type', $sql);
        self::assertStringContainsString('entity_id', $sql);
        self::assertStringContainsString('action', $sql);
        self::assertStringContainsString('old_values', $sql);
        self::assertStringContainsString('new_values', $sql);
        self::assertStringContainsString('module', $sql);
        self::assertStringContainsString('created_at', $sql);
        self::assertStringContainsString('PRIMARY KEY', $sql);
    }

    #[Test]
    public function createTableSqlAcceptsCustomPrefix(): void
    {
        $sql = AuditLogger::createTableSql('mysite');

        self::assertStringContainsString('mysite_xmf_audit_log', $sql);
        self::assertStringNotContainsString('xoops_xmf_audit_log', $sql);
    }
}
