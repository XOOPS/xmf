<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use Xmf\Permissions\GroupPermissionGateway;

/** core group_permission in memory, keyed like the real table. */
final class InMemoryGroupPermissionGateway implements GroupPermissionGateway
{
    /** @var array<string, list<int>> "moduleId|name|itemId" => group ids */
    public array $rows = [];

    public int $reads = 0;

    public function grant(int $moduleId, string $name, int $itemId, int ...$groupIds): void
    {
        foreach ($groupIds as $groupId) {
            $this->add($name, $itemId, $groupId, $moduleId);
        }
    }

    public function groupIds(string $permissionName, int $itemId, int $moduleId): array
    {
        $groups = $this->rows["{$moduleId}|{$permissionName}|{$itemId}"] ?? [];
        sort($groups);

        return $groups;
    }

    public function rightsByItem(string $permissionName, int $moduleId): array
    {
        ++$this->reads;
        $rights = [];
        foreach ($this->rows as $key => $groups) {
            [$mid, $name, $itemId] = explode('|', $key);
            if ((int) $mid === $moduleId && $name === $permissionName && $groups !== []) {
                $rights[(int) $itemId] = $groups;
            }
        }

        return $rights;
    }

    public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
    {
        unset($this->rows["{$moduleId}|{$permissionName}|{$itemId}"]);

        return true;
    }

    public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
    {
        $key = "{$moduleId}|{$permissionName}|{$itemId}";
        $this->rows[$key] ??= [];
        if (!in_array($groupId, $this->rows[$key], true)) {
            $this->rows[$key][] = $groupId;
        }

        return true;
    }
}
