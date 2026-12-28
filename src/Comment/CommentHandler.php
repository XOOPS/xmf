<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Comment;

use Xmf\Repository\HandlerTrait;

/**
 * Generic comment handler — persistence mapper for threaded comments.
 *
 * Uses the `xmf_comments` table with `module_id` + `item_id` for
 * multi-module support. Any module can use this handler directly.
 *
 * @tier infrastructure
 */
class CommentHandler extends \XoopsPersistableObjectHandler
{
    use HandlerTrait;

    public function __construct(\XoopsDatabase $db)
    {
        parent::__construct($db, 'xmf_comments', Comment::class, 'comment_id', 'content');
    }

    protected function beforeInsert(object $entity): bool
    {
        if ((int) $entity->getVar('date_created', 'n') <= 0) {
            $entity->setVar('date_created', time());
        }
        return true;
    }

    /**
     * Get all comments for a specific module item.
     *
     * @return Comment[]
     */
    public function getByItem(string $moduleId, int $itemId): array
    {
        $criteria = new \CriteriaCompo();
        $criteria->add(new \Criteria('module_id', $moduleId));
        $criteria->add(new \Criteria('item_id', (string) $itemId));
        $criteria->setSort('date_created');
        $criteria->setOrder('ASC');

        return $this->getObjects($criteria);
    }

    /**
     * Count comments for a specific module item.
     */
    public function countByItem(string $moduleId, int $itemId): int
    {
        $criteria = new \CriteriaCompo();
        $criteria->add(new \Criteria('module_id', $moduleId));
        $criteria->add(new \Criteria('item_id', (string) $itemId));

        return $this->getCount($criteria);
    }
}
