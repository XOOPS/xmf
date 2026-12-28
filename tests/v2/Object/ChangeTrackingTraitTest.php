<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;

final class ChangeTrackingTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\ChangeTrackingTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
            }
        };
    }

    public function testLoadVarDoesNotMarkDirty(): void
    {
        $obj = $this->createObject();
        $obj->loadVar('title', 'Hello');
        $this->assertFalse($obj->isDirty());
        $this->assertSame('Hello', $obj->getVar('title'));
    }

    public function testSetVarMarksDirty(): void
    {
        $obj = $this->createObject();
        $obj->loadVar('title', 'Original');
        $obj->setVar('title', 'Changed');
        $this->assertTrue($obj->isDirty());
        $this->assertSame(['title'], $obj->getChangedFields());
    }

    public function testGetOriginalValue(): void
    {
        $obj = $this->createObject();
        $obj->loadVar('title', 'Original');
        $obj->setVar('title', 'Changed');
        $this->assertSame('Original', $obj->getOriginalValue('title'));
    }

    public function testGetDiff(): void
    {
        $obj = $this->createObject();
        $obj->loadVar('title', 'Old');
        $obj->setVar('title', 'New');
        $diff = $obj->getDiff();
        $this->assertArrayHasKey('title', $diff);
        $this->assertSame('Old', $diff['title']['old']);
        $this->assertSame('New', $diff['title']['new']);
    }

    public function testResetChangeTracking(): void
    {
        $obj = $this->createObject();
        $obj->setVar('title', 'Changed');
        $this->assertTrue($obj->isDirty());
        $obj->resetChangeTracking();
        $this->assertFalse($obj->isDirty());
        $this->assertSame([], $obj->getChangedFields());
    }

    public function testMultipleFieldsTracked(): void
    {
        $obj = $this->createObject();
        $obj->loadVar('title', 'T');
        $obj->loadVar('body', 'B');
        $obj->setVar('title', 'T2');
        $obj->setVar('body', 'B2');
        $changed = $obj->getChangedFields();
        $this->assertContains('title', $changed);
        $this->assertContains('body', $changed);
        $this->assertCount(2, $changed);
    }
}
