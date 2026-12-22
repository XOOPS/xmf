<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * A tree of items (categories, folders, ...) whose rights can be set per item.
 *
 * An item uses the rights of the nearest of itself, its parent, its parent's
 * parent, ... that has its own rights (see PermissionScopeStore); when none
 * has, it uses the defaults stored at DEFAULT_ITEM_ID.
 *
 * Item ids are core group_permission gperm_itemid values:
 * - MODULE_ITEM_ID (1) is the XOOPS convention for module-level rights;
 * - DEFAULT_ITEM_ID (0) holds the defaults of a scope. Read it exactly
 *   (getGroupIds()/preload), never with checkRight(), which treats 0 as
 *   "any item".
 */
final readonly class PermissionScope
{
    public const MODULE_ITEM_ID = 1;
    public const DEFAULT_ITEM_ID = 0;

    /** @var \Closure(int): ?int */
    public \Closure $parentOf;

    /**
     * @param string             $name     Scope key stored in xmf_permission_scopes, e.g. 'category'.
     * @param callable(int): ?int $parentOf Parent item id, or null/0 for a top-level item.
     */
    public function __construct(public string $name, callable $parentOf)
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $name)) {
            throw new \InvalidArgumentException('Scope name must be 1-32 characters of a-z, 0-9 and _, starting with a letter.');
        }
        $this->parentOf = \Closure::fromCallable($parentOf);
    }

    /**
     * Item ids from $itemId up to its top-level ancestor, nearest first.
     *
     * @return list<int>
     */
    public function path(int $itemId): array
    {
        $path = [];
        $seen = [];
        while ($itemId > 0 && !isset($seen[$itemId])) {
            $seen[$itemId] = true;
            $path[] = $itemId;
            $itemId = (int) (($this->parentOf)($itemId) ?? 0);
        }

        return $path;
    }
}
