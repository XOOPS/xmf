<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\TreeHandlerTrait;

final class TreeHandlerTraitTest extends TestCase
{
    public function testGetWithChildrenReturnsArray(): void
    {
        $handler = new class (
            \XoopsDatabaseFactory::getDatabaseConnection(),
            'test_tree',
            'XoopsObject',
            'id'
        ) extends \XoopsPersistableObjectHandler {
            use TreeHandlerTrait;
        };

        // The in-memory store doesn't filter by criteria fields,
        // just verify the method returns an array and doesn't error
        $result = $handler->getWithChildren(0);
        $this->assertIsArray($result);
    }

    public function testGetDescendantIdsReturnsArray(): void
    {
        $handler = new class (
            \XoopsDatabaseFactory::getDatabaseConnection(),
            'test_tree',
            'XoopsObject',
            'id'
        ) extends \XoopsPersistableObjectHandler {
            use TreeHandlerTrait;
        };

        $result = $handler->getDescendantIds(0);
        $this->assertIsArray($result);
    }

    public function testPopulateChildrenSetsProperty(): void
    {
        $handler = new class (
            \XoopsDatabaseFactory::getDatabaseConnection(),
            'test_tree',
            'XoopsObject',
            'id'
        ) extends \XoopsPersistableObjectHandler {
            use TreeHandlerTrait;
        };

        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('parent_id', XOBJ_DTYPE_INT, 0);
        $objects = [$obj];
        $handler->populateChildren($objects);
        $this->assertIsArray($objects[0]->_children);
    }
}
