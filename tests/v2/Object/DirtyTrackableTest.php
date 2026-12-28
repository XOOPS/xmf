<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;
use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\DirtyTrackable;

final class DirtyTrackableTest extends TestCase
{
    private function createEntity(): DirtyTrackable
    {
        return new class extends \XoopsObject implements DirtyTrackable {
            use ChangeTrackingTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
            }
        };
    }

    public function testInstanceofCheck(): void
    {
        $entity = $this->createEntity();
        $this->assertInstanceOf(DirtyTrackable::class, $entity);
    }

    public function testFreshEntityIsNotDirty(): void
    {
        $entity = $this->createEntity();
        $this->assertFalse($entity->isDirty());
        $this->assertSame([], $entity->getChangedFields());
    }

    public function testSetVarMarksDirty(): void
    {
        $entity = $this->createEntity();
        $entity->setVar('title', 'Hello');
        $this->assertTrue($entity->isDirty());
        $this->assertSame(['title'], $entity->getChangedFields());
    }

    public function testLoadVarDoesNotMarkDirty(): void
    {
        $entity = $this->createEntity();
        $entity->loadVar('title', 'Hello');
        $this->assertFalse($entity->isDirty());
        $this->assertSame([], $entity->getChangedFields());
    }

    public function testMultipleFieldChanges(): void
    {
        $entity = $this->createEntity();
        $entity->setVar('title', 'Hello');
        $entity->setVar('body', 'World');
        $this->assertTrue($entity->isDirty());
        $changed = $entity->getChangedFields();
        $this->assertCount(2, $changed);
        $this->assertContains('title', $changed);
        $this->assertContains('body', $changed);
    }

    public function testResetClearsTracking(): void
    {
        $entity = $this->createEntity();
        $entity->setVar('title', 'Hello');
        $this->assertTrue($entity->isDirty());

        $entity->resetChangeTracking();
        $this->assertFalse($entity->isDirty());
        $this->assertSame([], $entity->getChangedFields());
    }

    public function testEntityWithoutInterfaceIsNotDirtyTrackable(): void
    {
        $plain = new class extends \XoopsObject {
            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
            }
        };

        $this->assertNotInstanceOf(DirtyTrackable::class, $plain);
    }
}
