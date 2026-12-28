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

namespace Xmf\Object;

/**
 * Hierarchical tree node: parent_id, getChildren(), getPath().
 *
 * @tier     core
 * @requires PHP 8.1+
 */
trait TreeTrait
{
    public function getParentId(): int
    {
        return (int) $this->getVar('parent_id');
    }

    /** @return array<\XoopsObject> */
    public function getChildren(): array
    {
        /** @var array<\XoopsObject> $children */
        $children = $this->_children ?? [];
        return $children;
    }

    /** @return array<int> */
    public function getPath(): array
    {
        /** @var array<int> $path */
        $path = $this->_path ?? [];
        return $path;
    }

    public function isRoot(): bool
    {
        return $this->getParentId() === 0;
    }

    public function isLeaf(): bool
    {
        return $this->getChildren() === [];
    }
}
