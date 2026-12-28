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

namespace Xmf\Repository;

/** @tier core  @requires PHP 8.1+ */
trait TreeHandlerTrait
{
    /** @return array<\XoopsObject> */
    public function getWithChildren(int $parentId = 0): array
    {
        $criteria = new \CriteriaCompo(new \Criteria('parent_id', (string) $parentId));
        /** @var array<\XoopsObject> $objects */
        $objects = $this->getObjects($criteria);
        $this->populateChildren($objects);
        return $objects;
    }

    /** @param array<\XoopsObject> $objects */
    public function populateChildren(array &$objects): void
    {
        foreach ($objects as $object) {
            $id = (int) $object->getVar($this->keyName);
            $criteria = new \CriteriaCompo(new \Criteria('parent_id', (string) $id));
            /** @var array<\XoopsObject> $children */
            $children = $this->getObjects($criteria);
            $object->_children = $children;
        }
    }

    /** @return int[] */
    public function getDescendantIds(int $parentId): array
    {
        $ids = [];
        $criteria = new \CriteriaCompo(new \Criteria('parent_id', (string) $parentId));
        /** @var array<\XoopsObject> $children */
        $children = $this->getObjects($criteria);
        foreach ($children as $child) {
            $childId = (int) $child->getVar($this->keyName);
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getDescendantIds($childId));
        }
        return $ids;
    }
}
