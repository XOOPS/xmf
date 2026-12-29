<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\OptimisticLockException;
use Xmf\Attribute\Column;
use Xmf\Attribute\Table;
use Xmf\Enum\ComparisonOperator;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Object\DomainEventAwareInterface;
use Xmf\Object\DomainEventTrait;
use Xmf\Repository\EntityBridge;
use Xmf\Repository\EntityMetadata;
use Xmf\Repository\EntityRepository;

#[Table('repo_items')]
class RepoItem
{
    use EntityBridge;

    #[Column('item_id', primaryKey: true, autoIncrement: true)]
    public private(set) int $id = 0;

    #[Column('title')]
    public string $title = '';

    #[Column('body')]
    public string $body = '';

    #[Column('weight')]
    public int $weight = 0;
}

final readonly class ItemCreatedEvent
{
    public function __construct(public int $itemId)
    {
    }
}

#[Table('event_items')]
class EventItem implements DomainEventAwareInterface
{
    use EntityBridge;
    use DomainEventTrait;

    #[Column('item_id', primaryKey: true, autoIncrement: true)]
    public private(set) int $id = 0;

    #[Column('name')]
    public string $name = '';
}

class TrackingRepository extends EntityRepository
{
    /** @var string[] */
    public array $hookLog = [];

    protected function beforeSave(object $entity): bool
    {
        $this->hookLog[] = 'beforeSave';

        return true;
    }

    protected function afterSave(object $entity, bool $isNew): void
    {
        $this->hookLog[] = $isNew ? 'afterSave:new' : 'afterSave:update';
    }

    protected function beforeDelete(object $entity): bool
    {
        $this->hookLog[] = 'beforeDelete';

        return true;
    }

    protected function afterDelete(object $entity): void
    {
        $this->hookLog[] = 'afterDelete';
    }
}

class CancellingRepository extends EntityRepository
{
    protected function beforeSave(object $entity): bool
    {
        return false;
    }

    protected function beforeDelete(object $entity): bool
    {
        return false;
    }
}

/**
 * Tests for EntityRepository — CRUD, dirty tracking, lifecycle hooks, events.
 */
final class EntityRepositoryTest extends TestCase
{
    private \XoopsSqliteDatabase $db;

    protected function setUp(): void
    {
        EntityMetadata::resetCache();

        $this->db = \XoopsSqliteDatabase::create();

        $this->db->exec(
            'CREATE TABLE xoops_repo_items ('
            . 'item_id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'title TEXT NOT NULL DEFAULT \'\', '
            . 'body TEXT NOT NULL DEFAULT \'\', '
            . 'weight INTEGER NOT NULL DEFAULT 0'
            . ')'
        );

        $this->db->exec(
            'CREATE TABLE xoops_event_items ('
            . 'item_id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'name TEXT NOT NULL DEFAULT \'\''
            . ')'
        );
    }

    private function createRepo(): EntityRepository
    {
        return new EntityRepository($this->db, RepoItem::class);
    }

    // ── INSERT ──

    public function testInsertAssignsAutoIncrementId(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'First';
        $item->weight = 10;

        $result = $repo->save($item);

        $this->assertSame($item, $result);
        $this->assertSame(1, $item->id);
    }

    public function testInsertPersistsToDatabase(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Persisted';
        $item->body = 'Content here';
        $item->weight = 5;

        $repo->save($item);

        $found = $repo->find($item->id);
        $this->assertNotNull($found);
        $this->assertSame('Persisted', $found->title);
        $this->assertSame('Content here', $found->body);
        $this->assertSame(5, $found->weight);
    }

    public function testInsertMultipleAutoIncrements(): void
    {
        $repo = $this->createRepo();

        $a = new RepoItem();
        $a->title = 'A';
        $repo->save($a);

        $b = new RepoItem();
        $b->title = 'B';
        $repo->save($b);

        $this->assertSame(1, $a->id);
        $this->assertSame(2, $b->id);
    }

    // ── FIND ──

    public function testFindReturnsHydratedEntity(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Hello';
        $item->weight = 42;
        $repo->save($item);

        $found = $repo->find(1);

        $this->assertInstanceOf(RepoItem::class, $found);
        $this->assertSame(1, $found->id);
        $this->assertSame('Hello', $found->title);
        $this->assertSame(42, $found->weight);
    }

    public function testFindNonexistentReturnsNull(): void
    {
        $repo = $this->createRepo();
        $this->assertNull($repo->find(999));
    }

    // ── FIND ALL ──

    public function testFindAllReturnsAllEntities(): void
    {
        $repo = $this->createRepo();
        foreach (['A', 'B', 'C'] as $t) {
            $item = new RepoItem();
            $item->title = $t;
            $repo->save($item);
        }

        $all = $repo->findAll();

        $this->assertCount(3, $all);
        $this->assertSame('A', $all[0]->title);
        $this->assertSame('C', $all[2]->title);
    }

    public function testFindAllEmptyTable(): void
    {
        $repo = $this->createRepo();
        $this->assertSame([], $repo->findAll());
    }

    public function testFindAllWithLimitOffset(): void
    {
        $repo = $this->createRepo();
        foreach (['A', 'B', 'C', 'D'] as $t) {
            $item = new RepoItem();
            $item->title = $t;
            $repo->save($item);
        }

        $page = $repo->findAll(null, 2, 1);

        $this->assertCount(2, $page);
        $this->assertSame('B', $page[0]->title);
        $this->assertSame('C', $page[1]->title);
    }

    public function testFindAllWithQueryBuilder(): void
    {
        $repo = $this->createRepo();
        foreach ([1, 5, 10, 15] as $w) {
            $item = new RepoItem();
            $item->title = "W{$w}";
            $item->weight = $w;
            $repo->save($item);
        }

        $query = $repo->query()
            ->where('weight', ComparisonOperator::GreaterOrEqual, 10)
            ->orderBy('weight', 'ASC');

        $results = $repo->findAll($query);

        $this->assertCount(2, $results);
        $this->assertSame('W10', $results[0]->title);
        $this->assertSame('W15', $results[1]->title);
    }

    // ── FIND ONE ──

    public function testFindOneReturnsFirst(): void
    {
        $repo = $this->createRepo();
        foreach (['X', 'Y'] as $t) {
            $item = new RepoItem();
            $item->title = $t;
            $repo->save($item);
        }

        $query = $repo->query()->orderBy('title', 'ASC');
        $one = $repo->findOne($query);

        $this->assertNotNull($one);
        $this->assertSame('X', $one->title);
    }

    public function testFindOneReturnsNullWhenNoMatch(): void
    {
        $repo = $this->createRepo();
        $query = $repo->query()->where('weight', ComparisonOperator::Equal, 999);
        $this->assertNull($repo->findOne($query));
    }

    // ── UPDATE (snapshot dirty tracking) ──

    public function testUpdatePersistsChanges(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Original';
        $repo->save($item);

        $found = $repo->find(1);
        $found->title = 'Updated';
        $repo->save($found);

        $reloaded = $repo->find(1);
        $this->assertSame('Updated', $reloaded->title);
    }

    public function testUpdateOnlyDirtyColumns(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Test';
        $item->body = 'Body';
        $item->weight = 5;
        $repo->save($item);

        $found = $repo->find(1);
        $this->db->clearQueryLog();

        $found->title = 'Changed';
        $repo->save($found);

        $log = $this->db->getQueryLog();
        $updateSql = '';
        foreach ($log as $sql) {
            if (str_contains($sql, 'UPDATE')) {
                $updateSql = $sql;
                break;
            }
        }

        $this->assertNotEmpty($updateSql, 'Expected an UPDATE query');
        $this->assertStringContainsString('title', $updateSql);
        $this->assertStringNotContainsString('body', $updateSql);
        $this->assertStringNotContainsString('weight', $updateSql);
    }

    public function testUpdateSkipsWhenNothingChanged(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Stable';
        $repo->save($item);

        $found = $repo->find(1);
        $this->db->clearQueryLog();

        $repo->save($found);

        $log = $this->db->getQueryLog();
        $hasUpdate = false;
        foreach ($log as $sql) {
            if (str_contains($sql, 'UPDATE')) {
                $hasUpdate = true;
                break;
            }
        }
        $this->assertFalse($hasUpdate, 'No UPDATE should be emitted when nothing changed');
    }

    // ── DELETE ──

    public function testDeleteByObject(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Delete Me';
        $repo->save($item);

        $found = $repo->find(1);
        $result = $repo->delete($found);

        $this->assertTrue($result);
        $this->assertNull($repo->find(1));
    }

    public function testDeleteById(): void
    {
        $repo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Gone';
        $repo->save($item);

        $result = $repo->delete(1);

        $this->assertTrue($result);
        $this->assertNull($repo->find(1));
    }

    public function testDeleteNonexistentReturnsFalse(): void
    {
        $repo = $this->createRepo();
        $this->assertFalse($repo->delete(999));
    }

    // ── COUNT ──

    public function testCountAll(): void
    {
        $repo = $this->createRepo();
        $this->assertSame(0, $repo->count());

        foreach (['A', 'B', 'C'] as $t) {
            $item = new RepoItem();
            $item->title = $t;
            $repo->save($item);
        }

        $this->assertSame(3, $repo->count());
    }

    public function testCountWithQuery(): void
    {
        $repo = $this->createRepo();
        foreach ([1, 2, 3, 4, 5] as $w) {
            $item = new RepoItem();
            $item->title = "I{$w}";
            $item->weight = $w;
            $repo->save($item);
        }

        $query = $repo->query()
            ->where('weight', ComparisonOperator::GreaterThan, 3);

        $this->assertSame(2, $repo->count($query));
    }

    // ── TRANSACTION ──

    public function testTransactionCommits(): void
    {
        $repo = $this->createRepo();

        $result = $repo->transaction(function (EntityRepository $r) {
            $item = new RepoItem();
            $item->title = 'In Transaction';
            $r->save($item);

            return $item->id;
        });

        $this->assertSame(1, $result);
        $this->assertNotNull($repo->find(1));
    }

    public function testTransactionRollsBackOnException(): void
    {
        $repo = $this->createRepo();

        try {
            $repo->transaction(function (EntityRepository $r) {
                $item = new RepoItem();
                $item->title = 'Should Rollback';
                $r->save($item);
                throw new \RuntimeException('Abort');
            });
        } catch (\RuntimeException) {
            // Expected
        }

        $this->assertSame(0, $repo->count());
    }

    // ── LIFECYCLE HOOKS ──

    public function testLifecycleHooksOnInsert(): void
    {
        $repo = new TrackingRepository($this->db, RepoItem::class);
        $item = new RepoItem();
        $item->title = 'Tracked';

        $repo->save($item);

        $this->assertSame(['beforeSave', 'afterSave:new'], $repo->hookLog);
    }

    public function testLifecycleHooksOnUpdate(): void
    {
        $repo = new TrackingRepository($this->db, RepoItem::class);
        $item = new RepoItem();
        $item->title = 'Initial';
        $repo->save($item);
        $repo->hookLog = [];

        $found = $repo->find(1);
        $found->title = 'Updated';
        $repo->save($found);

        $this->assertSame(['beforeSave', 'afterSave:update'], $repo->hookLog);
    }

    public function testLifecycleHooksOnDelete(): void
    {
        $repo = new TrackingRepository($this->db, RepoItem::class);
        $item = new RepoItem();
        $item->title = 'Will Delete';
        $repo->save($item);
        $repo->hookLog = [];

        $repo->delete(1);

        $this->assertSame(['beforeDelete', 'afterDelete'], $repo->hookLog);
    }

    public function testBeforeSaveCancelsInsert(): void
    {
        $repo = new CancellingRepository($this->db, RepoItem::class);
        $item = new RepoItem();
        $item->title = 'Blocked';

        $repo->save($item);

        $this->assertSame(0, $item->id, 'ID should remain 0 when insert is cancelled');
        $this->assertSame(0, $repo->count());
    }

    public function testBeforeDeleteCancelsDelete(): void
    {
        $baseRepo = $this->createRepo();
        $item = new RepoItem();
        $item->title = 'Protected';
        $baseRepo->save($item);

        $cancelRepo = new CancellingRepository($this->db, RepoItem::class);
        $result = $cancelRepo->delete(1);

        $this->assertFalse($result);
        $this->assertSame(1, $baseRepo->count());
    }

    // ── DOMAIN EVENTS ──

    public function testDomainEventsFlushedAfterSave(): void
    {
        $provider = new ListenerProvider();
        $dispatched = [];
        $provider->addListener(ItemCreatedEvent::class, function (ItemCreatedEvent $e) use (&$dispatched) {
            $dispatched[] = $e;
        });
        $eventBus = new EventBus($provider);

        $repo = new EntityRepository($this->db, EventItem::class, $eventBus);
        $entity = new EventItem();
        $entity->name = 'Evented';
        $entity->recordEvent(new ItemCreatedEvent(0));

        $repo->save($entity);

        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(ItemCreatedEvent::class, $dispatched[0]);
    }

    public function testDomainEventsClearedAfterFlush(): void
    {
        $provider = new ListenerProvider();
        $dispatched = [];
        $provider->addListener(ItemCreatedEvent::class, function (ItemCreatedEvent $e) use (&$dispatched) {
            $dispatched[] = $e;
        });
        $eventBus = new EventBus($provider);

        $repo = new EntityRepository($this->db, EventItem::class, $eventBus);
        $entity = new EventItem();
        $entity->name = 'Evented';
        $entity->recordEvent(new ItemCreatedEvent(0));

        $repo->save($entity);
        // Second save — events were already released
        $repo->save($entity);

        $this->assertCount(1, $dispatched, 'Events should only be dispatched once');
    }

    public function testDomainEventsFlushedAfterDelete(): void
    {
        $provider = new ListenerProvider();
        $dispatched = [];
        $provider->addListener(ItemCreatedEvent::class, function (ItemCreatedEvent $e) use (&$dispatched) {
            $dispatched[] = $e;
        });
        $eventBus = new EventBus($provider);

        $repo = new EntityRepository($this->db, EventItem::class, $eventBus);
        $entity = new EventItem();
        $entity->name = 'Will Delete';
        $repo->save($entity);
        $dispatched = [];

        $found = $repo->find(1);
        $found->recordEvent(new ItemCreatedEvent($found->id));
        $repo->delete($found);

        $this->assertCount(1, $dispatched);
    }

    // ── HELPERS ──

    public function testPrefixedTable(): void
    {
        $repo = $this->createRepo();
        $this->assertSame('xoops_repo_items', $repo->prefixedTable());
    }

    public function testQueryReturnsQueryBuilder(): void
    {
        $repo = $this->createRepo();
        $query = $repo->query();
        $this->assertInstanceOf(\Xmf\Query\QueryBuilder::class, $query);
    }

    public function testGetMetadata(): void
    {
        $repo = $this->createRepo();
        $meta = $repo->getMetadata();

        $this->assertInstanceOf(EntityMetadata::class, $meta);
        $this->assertSame('repo_items', $meta->getTableName());
    }

    // ── The database refuses, or somebody was faster ──

    public function testNothingIsAnnouncedWhenTheDatabaseRefuses(): void
    {
        $sent = [];
        $listeners = new ListenerProvider();
        $listeners->addListener(ItemCreatedEvent::class, static function () use (&$sent): void {
            $sent[] = 'event';
        });
        $db = new class extends \XoopsDatabase {
            public function exec(string $sql): int|bool
            {
                return false;
            }

            public function errno(): int
            {
                return 1406;
            }
        };
        $repo = new EntityRepository($db, EventItem::class, new EventBus($listeners));
        $item = new EventItem();
        $item->recordEvent(new ItemCreatedEvent(1));

        try {
            $repo->save($item);
            self::fail('A row that was not stored must not look like a saved one.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('"event_items" (error 1406)', $e->getMessage());
        }
        self::assertSame([], $sent);
        self::assertSame(0, $item->id);
    }

    public function testTheSecondOfTwoMembersIsTold(): void
    {
        $repo = $this->createRepo();
        $repo->save($new = new RepoItem());
        $first = $repo->find($new->id);
        $second = $repo->find($new->id);

        $first->weight = 2;
        $repo->saveIfUnchanged($first);
        $second->weight = 3;

        try {
            $repo->saveIfUnchanged($second);
            self::fail('The first change would be lost.');
        } catch (OptimisticLockException $e) {
            self::assertSame((string) $new->id, $e->aggregateId);
        }
        self::assertSame(2, $repo->find($new->id)->weight);
    }

    public function testChangesOfOtherColumnsDoNotMatter(): void
    {
        $repo = $this->createRepo();
        $repo->save($new = new RepoItem());
        $first = $repo->find($new->id);
        $second = $repo->find($new->id);

        $first->title = 'Ladder';
        $repo->saveIfUnchanged($first);
        $second->weight = 3;
        $repo->saveIfUnchanged($second);
        // The entity can be changed and saved again.
        $second->weight = 4;
        $repo->saveIfUnchanged($second);

        $stored = $repo->find($new->id);
        self::assertSame(['Ladder', 4], [$stored->title, $stored->weight]);
    }

    public function testADeletedRowIsNotSaved(): void
    {
        $repo = $this->createRepo();
        $repo->save($item = new RepoItem());
        $repo->delete($item->id);
        $item->weight = 1;

        $this->expectException(OptimisticLockException::class);
        $repo->saveIfUnchanged($item);
    }

    public function testAnEntityOfAnotherRepositoryHasNothingToCompare(): void
    {
        $this->createRepo()->save($item = new RepoItem());
        $item->weight = 1;

        $this->expectException(\LogicException::class);
        $this->createRepo()->saveIfUnchanged($item);
    }

    public function testAnotherKeyIsAnotherRow(): void
    {
        $repo = $this->createRepo();
        $repo->save($first = new RepoItem());
        $repo->save($second = new RepoItem());
        (new \ReflectionProperty($first, 'id'))->setValue($first, $second->id);
        $first->weight = 9;

        try {
            $repo->saveIfUnchanged($first);
            self::fail('The second row would get the changes of the first one.');
        } catch (\LogicException) {
            self::assertSame(0, $repo->find($second->id)->weight);
        }
    }
}
