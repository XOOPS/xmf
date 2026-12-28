<?php

declare(strict_types=1);

namespace Xmf\Test\Testing;

use PHPUnit\Framework\TestCase;
use Xmf\Testing\InMemoryRepository;

final class InMemoryRepositoryTest extends TestCase
{
    public function testSaveAssignsAutoIncrementId(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 0;
            public string $name = 'Alice';
        };

        $repo->save($entity);

        self::assertSame(1, $entity->id);
    }

    public function testSavePreservesExistingId(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 42;
            public string $name = 'Bob';
        };

        $repo->save($entity);

        self::assertSame(42, $entity->id);
        self::assertNotNull($repo->find(42));
    }

    public function testAutoIncrementIncrementsAcrossMultipleSaves(): void
    {
        $repo = new InMemoryRepository('id');

        $a = new class {
            public int $id = 0;
            public string $name = 'A';
        };
        $b = new class {
            public int $id = 0;
            public string $name = 'B';
        };

        $repo->save($a);
        $repo->save($b);

        self::assertSame(1, $a->id);
        self::assertSame(2, $b->id);
    }

    public function testFindReturnsEntity(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 0;
            public string $name = 'Found';
        };

        $repo->save($entity);

        $found = $repo->find(1);
        self::assertSame($entity, $found);
    }

    public function testFindNonexistentReturnsNull(): void
    {
        $repo = new InMemoryRepository('id');

        self::assertNull($repo->find(999));
    }

    public function testFindAllReturnsAllEntities(): void
    {
        $repo = new InMemoryRepository('id');

        $a = new class {
            public int $id = 10;
            public string $name = 'A';
        };
        $b = new class {
            public int $id = 20;
            public string $name = 'B';
        };

        $repo->save($a);
        $repo->save($b);

        $all = $repo->findAll();
        self::assertCount(2, $all);
        self::assertContains($a, $all);
        self::assertContains($b, $all);
    }

    public function testDeleteRemovesEntity(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 0;
            public string $name = 'Deleted';
        };

        $repo->save($entity);
        self::assertTrue($repo->delete(1));
        self::assertNull($repo->find(1));
        self::assertSame(0, $repo->count());
    }

    public function testDeleteReturnsFalseForNonexistent(): void
    {
        $repo = new InMemoryRepository('id');

        self::assertFalse($repo->delete(999));
    }

    public function testCount(): void
    {
        $repo = new InMemoryRepository('id');

        self::assertSame(0, $repo->count());

        $entity = new class {
            public int $id = 0;
        };
        $repo->save($entity);

        self::assertSame(1, $repo->count());
    }

    public function testExists(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 5;
        };

        $repo->save($entity);

        self::assertTrue($repo->exists(5));
        self::assertFalse($repo->exists(6));
    }

    public function testClearResetsStoreAndCounter(): void
    {
        $repo = new InMemoryRepository('id');

        $entity = new class {
            public int $id = 0;
        };
        $repo->save($entity);
        self::assertSame(1, $repo->count());

        $repo->clear();
        self::assertSame(0, $repo->count());
        self::assertNull($repo->find(1));

        // Auto-increment should reset
        $entity2 = new class {
            public int $id = 0;
        };
        $repo->save($entity2);
        self::assertSame(1, $entity2->id);
    }

    public function testFindWhereFiltersEntities(): void
    {
        $repo = new InMemoryRepository('id');

        $alice = new class {
            public int $id = 0;
            public string $name = 'Alice';
            public int $age = 30;
        };
        $bob = new class {
            public int $id = 0;
            public string $name = 'Bob';
            public int $age = 25;
        };
        $charlie = new class {
            public int $id = 0;
            public string $name = 'Charlie';
            public int $age = 35;
        };

        $repo->save($alice);
        $repo->save($bob);
        $repo->save($charlie);

        $over28 = $repo->findWhere(fn(object $e): bool => $e->age > 28);
        self::assertCount(2, $over28);
        self::assertContains($alice, $over28);
        self::assertContains($charlie, $over28);
    }

    public function testSaveOverwritesExistingEntity(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 1;
            public string $name = 'Original';
        };

        $repo->save($entity);
        $entity->name = 'Updated';
        $repo->save($entity);

        self::assertSame(1, $repo->count());
        $found = $repo->find(1);
        self::assertNotNull($found);
        self::assertSame('Updated', $found->name);
    }

    public function testWorksWithStringIds(): void
    {
        $repo = new InMemoryRepository('slug');
        $entity = new class {
            public string $slug = 'hello-world';
            public string $title = 'Hello World';
        };

        $repo->save($entity);

        self::assertTrue($repo->exists('hello-world'));
        self::assertNotNull($repo->find('hello-world'));
        self::assertTrue($repo->delete('hello-world'));
    }

    public function testWorksWithXoopsObjectViaGetVar(): void
    {
        $repo = new InMemoryRepository('post_id', useGetVar: true);
        $entity = new \XoopsObject();
        $entity->initVar('post_id', XOBJ_DTYPE_INT, 0);
        $entity->initVar('title', XOBJ_DTYPE_TXTBOX, 'Test Post');

        $repo->save($entity);

        self::assertSame(1, (int) $entity->getVar('post_id'));
        self::assertTrue($repo->exists(1));
        self::assertSame($entity, $repo->find(1));
    }
}
