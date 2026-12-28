<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Repository\HandlerTrait;
use Xmf\Repository\TreeHandlerTrait;

/**
 * Handler for Category objects with tree operations.
 *
 * Demonstrates:
 * - HandlerTrait:     lifecycle hooks
 * - TreeHandlerTrait: getWithChildren, populateChildren, getDescendantIds
 */
class CategoryHandler extends \XoopsPersistableObjectHandler
{
    use HandlerTrait;
    use TreeHandlerTrait;

    public function __construct(\XoopsDatabase $db)
    {
        parent::__construct($db, 'demo_categories', Category::class, 'category_id', 'name');
    }
}
