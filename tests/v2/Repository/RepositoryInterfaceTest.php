<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Query\QueryBuilder;
use Xmf\Repository\RepositoryInterface;

final class RepositoryInterfaceTest extends TestCase
{
    public function testRepositoryInterfaceContractCanBeImplemented(): void
    {
        $repo = new class implements RepositoryInterface {
            /** @var array<int|string, object> */
            private array $items = [];

            public function find(int|string $id): ?object
            {
                return $this->items[$id] ?? null;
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
                $id = method_exists($entity, 'getVar') ? $entity->getVar('id') : (string) spl_object_id($entity);
                $this->items[$id] = $entity;
                return $entity;
            }

            public function delete(object|int $entity): bool
            {
                if (is_int($entity)) {
                    if (!isset($this->items[$entity])) {
                        return false;
                    }
                    unset($this->items[$entity]);
                    return true;
                }

                foreach ($this->items as $id => $item) {
                    if ($item === $entity) {
                        unset($this->items[$id]);
                        return true;
                    }
                }

                return false;
            }

            public function count(?QueryBuilder $query = null): int
            {
                return count($this->items);
            }

            public function exists(int|string $id): bool
            {
                return isset($this->items[$id]);
            }
        };

        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 7);
        $repo->save($obj);

        $this->assertTrue($repo->exists(7));
        $this->assertSame(1, $repo->count());
        $this->assertSame($obj, $repo->find(7));
        $this->assertTrue($repo->delete(7));
        $this->assertFalse($repo->exists(7));
    }
}
