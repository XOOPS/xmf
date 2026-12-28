<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;

final class TreeTraitTest extends TestCase
{
    private function createObject(int $id = 0, int $parentId = 0): \XoopsObject
    {
        $obj = new class extends \XoopsObject {
            use \Xmf\Object\TreeTrait;

            /** @var array<\XoopsObject> */
            public array $_children = [];
            /** @var array<int> */
            public array $_path = [];

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('parent_id', XOBJ_DTYPE_INT, 0);
            }
        };
        $obj->setVar('id', $id);
        $obj->setVar('parent_id', $parentId);
        return $obj;
    }

    public function testGetParentId(): void
    {
        $obj = $this->createObject(1, 5);
        $this->assertSame(5, $obj->getParentId());
    }

    public function testIsRoot(): void
    {
        $root = $this->createObject(1, 0);
        $child = $this->createObject(2, 1);
        $this->assertTrue($root->isRoot());
        $this->assertFalse($child->isRoot());
    }

    public function testIsLeaf(): void
    {
        $obj = $this->createObject(1, 0);
        $this->assertTrue($obj->isLeaf());

        $obj->_children = [$this->createObject(2, 1)];
        $this->assertFalse($obj->isLeaf());
    }

    public function testGetChildren(): void
    {
        $parent = $this->createObject(1, 0);
        $child1 = $this->createObject(2, 1);
        $child2 = $this->createObject(3, 1);
        $parent->_children = [$child1, $child2];
        $this->assertCount(2, $parent->getChildren());
    }

    public function testGetPath(): void
    {
        $obj = $this->createObject(3, 2);
        $obj->_path = [1, 2, 3];
        $this->assertSame([1, 2, 3], $obj->getPath());
    }
}
