<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Query\QueryBuilder;
use Xmf\Repository\Repository;

final class RepositoryTest extends TestCase
{
    private Repository $repo;
    private \XoopsPersistableObjectHandler $handler;

    protected function setUp(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $this->handler = new \XoopsPersistableObjectHandler($db, 'test_items', 'XoopsObject', 'id');
        $this->repo = new Repository($this->handler, $db);

        // Seed data
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Test Item');
        $this->handler->insert($obj);
    }

    public function testFind(): void
    {
        $result = $this->repo->find(1);
        $this->assertNotNull($result);
    }

    public function testFindMissing(): void
    {
        $this->assertNull($this->repo->find(999));
    }

    public function testFindAll(): void
    {
        $results = $this->repo->findAll();
        $this->assertCount(1, $results);
    }

    public function testFindAllWithQuery(): void
    {
        $query = QueryBuilder::for('test_items')->limit(1);
        $results = $this->repo->findAll($query);
        $this->assertCount(1, $results);
    }

    public function testFindAllPreservesQueryConditions(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $handler = new class($db) extends \XoopsPersistableObjectHandler {
            public ?\CriteriaElement $receivedCriteria = null;

            public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
            {
                $this->receivedCriteria = $criteria;
                $rows = [];
                return $rows;
            }

            public function getCount(?\CriteriaElement $criteria = null): int
            {
                $this->receivedCriteria = $criteria;
                return 0;
            }
        };
        $repository = new Repository($handler, $db);
        $query = QueryBuilder::for('test_items')->where('title', '=', 'Missing Item');

        $this->assertSame([], $repository->findAll($query));
        $this->assertInstanceOf(\CriteriaCompo::class, $handler->receivedCriteria);
        $this->assertCount(1, $handler->receivedCriteria->getElements());

        $this->assertSame(0, $repository->count($query));
        $this->assertCount(1, $handler->receivedCriteria->getElements());
    }

    public function testSave(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'New');
        $result = $this->repo->save($obj);
        $this->assertNotNull($result);
    }

    public function testDeleteById(): void
    {
        $this->assertTrue($this->repo->delete(1));
    }

    public function testDeleteByObject(): void
    {
        $obj = $this->repo->find(1);
        $this->assertNotNull($obj);
        /** @var \XoopsObject $obj */
        $this->assertTrue($this->repo->delete($obj));
    }

    public function testCount(): void
    {
        $this->assertSame(1, $this->repo->count());
    }

    public function testExists(): void
    {
        $this->assertTrue($this->repo->exists(1));
        $this->assertFalse($this->repo->exists(999));
    }

    public function testTransaction(): void
    {
        $result = $this->repo->transaction(function ($repo) {
            return 'done';
        });
        $this->assertSame('done', $result);
    }

    /**
     * G-1 regression: a filtered findAll() must pass its WHERE through to the
     * handler, never drop it. Before the fix, queryCriteria() copied only
     * limit/offset/sort, so a filtered query silently returned the whole table
     * (a correctness bug, and a disclosure bug on permission-scoped lists).
     *
     * This asserts at the criteria level (the SQLite test stub's generic handler
     * does not faithfully translate a CriteriaCompo WHERE to SQL for arbitrary
     * columns, so behavioral row-filtering cannot be asserted here — the criteria
     * a real XOOPS handler would filter on is the faithful regression signal).
     * Complements the existing testFindAllPreservesQueryConditions by also
     * verifying the WHERE targets the exact filtered column/value.
     */
    public function testFindAllPassesTheExactWhereToTheHandler(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $handler = new class($db) extends \XoopsPersistableObjectHandler {
            public ?\CriteriaElement $receivedCriteria = null;

            public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
            {
                $this->receivedCriteria = $criteria;
                $rows = [];
                return $rows;
            }
        };
        $repository = new Repository($handler, $db);

        $repository->findAll(QueryBuilder::for('test_items')->where('title', '=', 'Alpha'));

        $this->assertInstanceOf(\CriteriaCompo::class, $handler->receivedCriteria);
        $this->assertCount(1, $handler->receivedCriteria->getElements(), 'WHERE must not be dropped.');
        $rendered = $handler->receivedCriteria->render();
        $this->assertStringContainsString('title', $rendered);
        $this->assertStringContainsString('Alpha', $rendered);
    }

    public function testAnObjectThatWasNotStoredIsReported(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        foreach ([false, 0, ''] as $answer) {
            $handler = $this->createStub(\XoopsPersistableObjectHandler::class);
            $handler->method('insert')->willReturn($answer);
            $object = new \XoopsObject();
            $object->setNew();

            try {
                (new Repository($handler, $db))->save($object);
                self::fail('No exception for ' . var_export($answer, true));
            } catch (\RuntimeException $e) {
                self::assertStringContainsString('did not save', $e->getMessage());
            }
        }
    }
}
