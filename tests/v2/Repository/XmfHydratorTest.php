<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\DirtyTrackable;
use Xmf\Repository\HydratableEntity;
use Xmf\Repository\XmfHydrator;

final class XmfHydratorTest extends TestCase
{
    private XmfHydrator $hydrator;

    protected function setUp(): void
    {
        $this->hydrator = new XmfHydrator();
    }

    public function testHydrateHydratableEntityUsesFromRow(): void
    {
        $entityClass = $this->getHydratableEntityClass();
        $row = ['id' => '42', 'title' => 'Hello', 'body' => 'World'];

        $entity = $this->hydrator->hydrate($entityClass, $row);

        $this->assertInstanceOf($entityClass, $entity);
        $this->assertInstanceOf(HydratableEntity::class, $entity);
        $this->assertSame('Hello', $entity->getVar('title'));
        $this->assertSame('World', $entity->getVar('body'));
    }

    public function testHydratableEntityStartsClean(): void
    {
        $entityClass = $this->getHydratableEntityClass();
        $row = ['id' => '42', 'title' => 'Hello', 'body' => 'World'];

        /** @var DirtyTrackable $entity */
        $entity = $this->hydrator->hydrate($entityClass, $row);

        $this->assertFalse($entity->isDirty());
        $this->assertSame([], $entity->getChangedFields());
    }

    public function testHydratableEntityInvalidDataDoesNotThrow(): void
    {
        $entityClass = $this->getHydratableEntityClass();

        // Empty row — should NOT throw (Constitution III)
        $entity = $this->hydrator->hydrate($entityClass, []);
        $this->assertInstanceOf($entityClass, $entity);
    }

    public function testHydrateNonHydratableEntityUsesReflection(): void
    {
        $entityClass = $this->getReflectionEntityClass();
        $row = ['name' => 'Test', 'value' => '42'];

        $entity = $this->hydrator->hydrate($entityClass, $row);

        $this->assertInstanceOf($entityClass, $entity);
        // Properties set via reflection
        $ref = new \ReflectionClass($entity);
        $nameProp = $ref->getProperty('name');
        $this->assertSame('Test', $nameProp->getValue($entity));
    }

    public function testHydrateAllReturnsCorrectCount(): void
    {
        $entityClass = $this->getHydratableEntityClass();
        $rows = [
            ['id' => '1', 'title' => 'First', 'body' => 'A'],
            ['id' => '2', 'title' => 'Second', 'body' => 'B'],
            ['id' => '3', 'title' => 'Third', 'body' => 'C'],
        ];

        $entities = $this->hydrator->hydrateAll($entityClass, $rows);

        $this->assertCount(3, $entities);
        $this->assertSame('First', $entities[0]->getVar('title'));
        $this->assertSame('Third', $entities[2]->getVar('title'));
    }

    public function testHydrateAllEmptyRows(): void
    {
        $entityClass = $this->getHydratableEntityClass();
        $entities = $this->hydrator->hydrateAll($entityClass, []);

        $this->assertSame([], $entities);
    }

    public function testHydrateAllEntitiesStartClean(): void
    {
        $entityClass = $this->getHydratableEntityClass();
        $rows = [
            ['id' => '1', 'title' => 'First', 'body' => 'A'],
            ['id' => '2', 'title' => 'Second', 'body' => 'B'],
        ];

        $entities = $this->hydrator->hydrateAll($entityClass, $rows);

        foreach ($entities as $entity) {
            /** @var DirtyTrackable $entity */
            $this->assertFalse($entity->isDirty());
        }
    }

    /**
     * @return class-string<HydratableEntity&DirtyTrackable&\XoopsObject>
     */
    private function getHydratableEntityClass(): string
    {
        // Define a concrete class for testing
        static $class = null;
        if ($class === null) {
            $class = get_class(new class extends \XoopsObject implements HydratableEntity, DirtyTrackable {
                use ChangeTrackingTrait;

                public function __construct()
                {
                    $this->initVar('id', XOBJ_DTYPE_INT, 0);
                    $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                    $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
                }

                public static function fromRow(array $row): static
                {
                    $entity = new static();
                    foreach ($row as $key => $value) {
                        if (in_array($key, ['id', 'title', 'body'], true)) {
                            $entity->loadVar($key, $value);
                        }
                    }

                    return $entity;
                }

                public function initializeTrackingBaseline(): void
                {
                    $this->resetChangeTracking();
                }
            });
        }

        /** @var class-string<HydratableEntity&DirtyTrackable&\XoopsObject> $class */
        return $class;
    }

    /**
     * @return class-string
     */
    private function getReflectionEntityClass(): string
    {
        static $class = null;
        if ($class === null) {
            $class = get_class(new class {
                public string $name = '';
                public string $value = '';
            });
        }

        return $class;
    }
}
