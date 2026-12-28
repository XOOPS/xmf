<?php

declare(strict_types=1);

namespace Xmf\Test\Crud;

use PHPUnit\Framework\TestCase;
use Xmf\Crud\AllowAllResourcePolicy;
use Xmf\Crud\ResourceDefinition;
use Xmf\Crud\ResourcePolicy;
use Xmf\Crud\ResourceQuery;
use Xmf\Crud\ResourceService;
use Xmf\Query\QueryBuilder;
use Xmf\Repository\RepositoryInterface;

/**
 * @covers \Xmf\Crud\ResourceService
 * @covers \Xmf\Crud\AllowAllResourcePolicy
 */
final class ResourceServiceTest extends TestCase
{
    // ---------------------------------------------------------------
    // list
    // ---------------------------------------------------------------

    public function testListReturnsPaginatedResults(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([
            (object) ['id' => 3, 'title' => 'C'],
            (object) ['id' => 1, 'title' => 'A'],
            (object) ['id' => 2, 'title' => 'B'],
        ]);

        $service = $this->createService($repo);
        $query = new ResourceQuery(page: 1, perPage: 2, sortField: 'id', sortDirection: 'ASC');

        $result = $service->list($query);

        self::assertTrue($result->success);
        self::assertSame(200, $result->statusCode);
        self::assertCount(2, $result->data);
        self::assertSame(1, $result->data[0]->id);
        self::assertSame(2, $result->data[1]->id);
        self::assertSame(3, $result->meta['total']);
        self::assertSame(1, $result->meta['page']);
        self::assertSame(2, $result->meta['per_page']);
        self::assertSame(2, $result->meta['total_pages']);
    }

    public function testListSecondPage(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([
            (object) ['id' => 1, 'title' => 'A'],
            (object) ['id' => 2, 'title' => 'B'],
            (object) ['id' => 3, 'title' => 'C'],
        ]);

        $service = $this->createService($repo);
        $query = new ResourceQuery(page: 2, perPage: 2, sortField: 'id', sortDirection: 'ASC');

        $result = $service->list($query);

        self::assertCount(1, $result->data);
        self::assertSame(3, $result->data[0]->id);
    }

    public function testListDescendingSort(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([
            (object) ['id' => 1, 'title' => 'A'],
            (object) ['id' => 2, 'title' => 'B'],
        ]);

        $service = $this->createService($repo);
        $query = new ResourceQuery(page: 1, perPage: 10, sortField: 'id', sortDirection: 'DESC');

        $result = $service->list($query);

        self::assertSame(2, $result->data[0]->id);
        self::assertSame(1, $result->data[1]->id);
    }

    public function testListEmpty(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);
        $query = new ResourceQuery(page: 1, perPage: 10, sortField: 'id', sortDirection: 'ASC');

        $result = $service->list($query);

        self::assertTrue($result->success);
        self::assertSame([], $result->data);
        self::assertSame(0, $result->meta['total']);
        self::assertSame(1, $result->meta['total_pages']);
    }

    // ---------------------------------------------------------------
    // show
    // ---------------------------------------------------------------

    public function testShowExistingEntity(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([(object) ['id' => 5, 'title' => 'Found']]);

        $service = $this->createService($repo);
        $result = $service->show(5);

        self::assertTrue($result->success);
        self::assertSame(200, $result->statusCode);
        self::assertSame('Found', $result->data->title);
    }

    public function testShowNotFound(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);

        $result = $service->show(999);

        self::assertFalse($result->success);
        self::assertSame(404, $result->statusCode);
    }

    // ---------------------------------------------------------------
    // create
    // ---------------------------------------------------------------

    public function testCreateEntity(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);

        $result = $service->create(['title' => 'New Post']);

        self::assertTrue($result->success);
        self::assertSame(201, $result->statusCode);
        self::assertSame('New Post', $result->data->title);
        self::assertGreaterThan(0, $result->data->id);
    }

    // ---------------------------------------------------------------
    // update
    // ---------------------------------------------------------------

    public function testUpdateExistingEntity(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([(object) ['id' => 1, 'title' => 'Old']]);

        $service = $this->createService($repo);
        $result = $service->update(1, ['title' => 'Updated']);

        self::assertTrue($result->success);
        self::assertSame(200, $result->statusCode);
        self::assertSame('Updated', $result->data->title);
    }

    public function testUpdateNotFound(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);

        $result = $service->update(999, ['title' => 'X']);

        self::assertFalse($result->success);
        self::assertSame(404, $result->statusCode);
    }

    // ---------------------------------------------------------------
    // delete
    // ---------------------------------------------------------------

    public function testDeleteExistingEntity(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([(object) ['id' => 1, 'title' => 'Doomed']]);

        $service = $this->createService($repo);
        $result = $service->delete(1);

        self::assertTrue($result->success);
        self::assertSame(200, $result->statusCode);
        self::assertNull($result->data);

        // Verify entity is gone
        self::assertNull($repo->find(1));
    }

    public function testDeleteNotFound(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);

        $result = $service->delete(999);

        self::assertFalse($result->success);
        self::assertSame(404, $result->statusCode);
    }

    // ---------------------------------------------------------------
    // Full CRUD lifecycle
    // ---------------------------------------------------------------

    public function testFullLifecycle(): void
    {
        $repo = new InMemoryCrudRepository();
        $service = $this->createService($repo);

        // Create
        $created = $service->create(['title' => 'First']);
        self::assertSame(201, $created->statusCode);
        $id = $created->data->id;

        // Read
        $shown = $service->show($id);
        self::assertTrue($shown->success);
        self::assertSame('First', $shown->data->title);

        // Update
        $updated = $service->update($id, ['title' => 'Modified']);
        self::assertTrue($updated->success);
        self::assertSame('Modified', $updated->data->title);

        // Delete
        $deleted = $service->delete($id);
        self::assertTrue($deleted->success);

        // Verify gone
        $missing = $service->show($id);
        self::assertSame(404, $missing->statusCode);
    }

    // ---------------------------------------------------------------
    // Policy enforcement
    // ---------------------------------------------------------------

    public function testPolicyDenialReturnsForbidden(): void
    {
        $repo = new InMemoryCrudRepository();
        $repo->seed([(object) ['id' => 1, 'title' => 'X']]);

        $denyAll = new class implements ResourcePolicy {
            public function canList(array $context): bool
            {
                return false;
            }

            public function canView(int|string $id, array $context): bool
            {
                return false;
            }

            public function canCreate(array $data, array $context): bool
            {
                return false;
            }

            public function canUpdate(int|string $id, array $data, array $context): bool
            {
                return false;
            }

            public function canDelete(int|string $id, array $context): bool
            {
                return false;
            }
        };

        $service = $this->createService($repo, $denyAll);
        $query = new ResourceQuery(page: 1, perPage: 10, sortField: 'id', sortDirection: 'ASC');

        self::assertSame(403, $service->list($query)->statusCode);
        self::assertSame(403, $service->show(1)->statusCode);
        self::assertSame(403, $service->create(['title' => 'A'])->statusCode);
        self::assertSame(403, $service->update(1, ['title' => 'B'])->statusCode);
        self::assertSame(403, $service->delete(1)->statusCode);
    }

    public function testContextIsPassedToPolicy(): void
    {
        $repo = new InMemoryCrudRepository();
        $capturedContext = [];

        $capturingPolicy = new class ($capturedContext) implements ResourcePolicy {
            /** @var array<string, mixed> */
            private array $captured;

            public function __construct(array &$ref)
            {
                $this->captured = &$ref;
            }

            public function canList(array $context): bool
            {
                $this->captured = $context;
                return true;
            }

            public function canView(int|string $id, array $context): bool
            {
                return true;
            }

            public function canCreate(array $data, array $context): bool
            {
                return true;
            }

            public function canUpdate(int|string $id, array $data, array $context): bool
            {
                return true;
            }

            public function canDelete(int|string $id, array $context): bool
            {
                return true;
            }
        };

        $service = $this->createService($repo, $capturingPolicy);
        $query = new ResourceQuery(page: 1, perPage: 10, sortField: 'id', sortDirection: 'ASC');

        $service->list($query, ['user_id' => 42]);

        self::assertSame(42, $capturedContext['user_id']);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function createService(
        InMemoryCrudRepository $repository,
        ?ResourcePolicy $policy = null,
    ): ResourceService {
        $definition = new ResourceDefinition(
            resourceName: 'post',
            tableName: 'posts',
            idField: 'id',
            allowedSortFields: ['id', 'title'],
            defaultSortField: 'id',
            defaultSortDirection: 'ASC',
        );

        return new ResourceService(
            repository: $repository,
            definition: $definition,
            policy: $policy ?? new AllowAllResourcePolicy(),
            hydrator: static function (array $data): object {
                return (object) ['title' => (string) ($data['title'] ?? '')];
            },
            filler: static function (object $entity, array $data): void {
                if (isset($data['title'])) {
                    $entity->title = (string) $data['title'];
                }
            },
        );
    }
}

/**
 * In-memory repository for deterministic CRUD testing.
 */
final class InMemoryCrudRepository implements RepositoryInterface
{
    /** @var array<int, object> */
    private array $items = [];
    private int $nextId = 1;

    /**
     * @param list<object> $objects
     */
    public function seed(array $objects): void
    {
        foreach ($objects as $object) {
            $id = (int) ($object->id ?? $this->nextId++);
            $object->id = $id;
            $this->items[$id] = $object;
            $this->nextId = max($this->nextId, $id + 1);
        }
    }

    public function find(int|string $id): ?object
    {
        return $this->items[(int) $id] ?? null;
    }

    public function findAll(?QueryBuilder $query = null): array
    {
        return array_values($this->items);
    }

    public function findOne(QueryBuilder $query): ?object
    {
        $all = $this->findAll($query);
        return $all[0] ?? null;
    }

    public function save(object $entity): object
    {
        $id = (int) ($entity->id ?? 0);
        if ($id < 1) {
            $id = $this->nextId++;
            $entity->id = $id;
        }

        $this->items[$id] = $entity;

        return $entity;
    }

    public function delete(object|int $entity): bool
    {
        $id = is_int($entity) ? $entity : (int) ($entity->id ?? 0);
        if (!isset($this->items[$id])) {
            return false;
        }

        unset($this->items[$id]);

        return true;
    }

    public function count(?QueryBuilder $query = null): int
    {
        return count($this->items);
    }

    public function exists(int|string $id): bool
    {
        return isset($this->items[(int) $id]);
    }
}
