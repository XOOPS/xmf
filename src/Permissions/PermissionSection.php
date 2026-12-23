<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * One block of a permissions page: some capabilities applied to some items,
 * edited for every group (core group_permission rows).
 *
 * A capability is a gperm_name, an item a gperm_itemid. "Categories" with
 * read/submit/moderate is one section with three capabilities; "Form fields"
 * is one capability over many items; a module-level set is items
 * [PermissionScope::MODULE_ITEM_ID => label]; with one item and several
 * capabilities the grid shows the capabilities as rows instead of tabs.
 *
 * With a $scope, items (id > 0) can inherit: an item without own rights uses
 * those of its parent or of the defaults at PermissionScope::DEFAULT_ITEM_ID
 * (list that as an item to edit the defaults). Each row gets an "own rights"
 * switch; an inheriting row is shown read-only with the rights it inherits.
 */
final readonly class PermissionSection
{
    /** @var list<CapabilityDefinition> */
    public array $capabilities;

    /** @var array<int, string> item id => label, in display order */
    public array $items;

    /** @var array<int, int> item id => tree depth (0 = top level) */
    public array $depths;

    /** @var list<int> groups that can never get these rights, for example guests */
    public array $excludedGroups;

    /**
     * @param list<CapabilityDefinition> $capabilities
     * @param array<int, string>         $items
     * @param array<int, int>            $depths
     * @param list<int>                  $excludedGroups shown as not available and removed by every save
     */
    public function __construct(
        public string $key,
        public string $title,
        array $capabilities,
        array $items,
        public string $description = '',
        array $depths = [],
        public ?PermissionScope $scope = null,
        array $excludedGroups = [],
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $key)) {
            throw new \InvalidArgumentException('Section key must be 1-32 characters of a-z, 0-9 and _, starting with a letter.');
        }
        if ($capabilities === []) {
            throw new \InvalidArgumentException('A permission section needs at least one capability.');
        }
        $this->capabilities = array_values($capabilities);
        $this->items = $items;
        $this->depths = array_map('intval', $depths);
        $this->excludedGroups = array_values(array_map('intval', $excludedGroups));
    }

    /**
     * Items and depths of a tree for the constructor: parents first, children
     * indented under them. An item whose parent is missing (or in a loop) is
     * listed at the top level with its children under it.
     *
     * @param array<int, array{0: int, 1: string}> $nodes id => [parent id (0 = root), label], in display order
     * @return array{0: array<int, string>, 1: array<int, int>} [items, depths]
     */
    public static function tree(array $nodes): array
    {
        $children = [];
        foreach ($nodes as $id => [$parentId, $label]) {
            $children[(int) $parentId][(int) $id] = (string) $label;
        }
        $items = [];
        $depths = [];
        $walk = static function (int $parentId, int $depth) use (&$walk, &$items, &$depths, $children): void {
            foreach ($children[$parentId] ?? [] as $id => $label) {
                if (!isset($items[$id])) {
                    $items[$id] = $label;
                    $depths[$id] = $depth;
                    $walk($id, $depth + 1);
                }
            }
        };
        $walk(0, 0);
        foreach ($nodes as $id => [, $label]) {
            if (!isset($items[(int) $id])) {
                $items[(int) $id] = (string) $label;
                $depths[(int) $id] = 0;
                $walk((int) $id, 1);
            }
        }

        return [$items, $depths];
    }

    /** @return list<string> */
    public function capabilityNames(): array
    {
        return array_map(static fn(CapabilityDefinition $c): string => $c->name, $this->capabilities);
    }
}
