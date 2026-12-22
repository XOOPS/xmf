<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Loads and saves a whole permissions page (several PermissionSections) in
 * one request: every group x capability x item cell of the module.
 *
 * The form posts each ticked cell as FIELD[section][capability][item][group]
 * and, per section, the cells it showed (FIELD_CELLS). Only shown cells are
 * written, so an item added after the page was opened keeps its rights, and
 * only cells whose groups changed touch the database. Admin groups count as
 * granted everywhere (they pass every check), so a cell differing only by
 * them is left alone.
 *
 * In a browser with scripts the ticks arrive as one field (FIELD_PACKED),
 * because PHP drops all fields above max_input_vars. Without scripts they
 * arrive one by one; FIELD_END is the last field of the form, so a page can
 * refuse a request that was cut off (see PermissionPage).
 *
 * Sections with a PermissionScope also post FIELD_OWN[section][item] (0/1):
 * switching it on copies the inherited rights to the item, off drops them.
 * Cells of an item that inherits are never written.
 */
final class PermissionWorkbench
{
    public const FIELD = 'xmf_perm';
    public const FIELD_CELLS = 'xmf_perm_cells';
    public const FIELD_OWN = 'xmf_perm_own';
    public const FIELD_PACKED = 'xmf_perm_packed';
    public const FIELD_END = 'xmf_perm_end';

    /** @var list<int> */
    private readonly array $adminGroupIds;

    /**
     * @param object                       $members       XoopsMemberHandler (getGroupList())
     * @param list<int>|null               $adminGroupIds always granted, shown locked; default XOOPS_GROUP_ADMIN
     * @param PermissionMatrixService|null $matrices      own/inherited rights; needed only for sections with a scope
     */
    public function __construct(
        private readonly GroupPermissionGateway $groups,
        private readonly object $members,
        ?array $adminGroupIds = null,
        private readonly ?PermissionMatrixService $matrices = null,
    ) {
        $this->adminGroupIds = array_values(array_map(
            'intval',
            $adminGroupIds ?? [defined('XOOPS_GROUP_ADMIN') ? (int) constant('XOOPS_GROUP_ADMIN') : 1],
        ));
    }

    public static function fromXoops(): self
    {
        return new self(
            CoreGroupPermissionGateway::fromXoops(),
            xoops_getHandler('member'),
            null,
            PermissionMatrixService::fromXoops(),
        );
    }

    /** @return list<int> */
    public function adminGroupIds(): array
    {
        return $this->adminGroupIds;
    }

    /** @return array<int, string> group id => name */
    public function groups(): array
    {
        $labels = [];
        foreach ((array) $this->members->getGroupList() as $groupId => $name) {
            if ((int) $groupId > 0) {
                $labels[(int) $groupId] = (string) $name;
            }
        }

        return $labels;
    }

    /**
     * Items of scoped sections that inherit: section => item => the item whose rights apply.
     *
     * @param list<PermissionSection> $sections
     * @return array<string, array<int, int>>
     */
    public function inheriting(int $moduleId, array $sections): array
    {
        $inheriting = [];
        foreach ($sections as $section) {
            if ($section->scope === null || $this->matrices === null) {
                continue;
            }
            foreach (array_keys($section->items) as $itemId) {
                if ($itemId > 0 && !$this->matrices->hasOwnRights($moduleId, $section->scope, $itemId)) {
                    $inheriting[$section->key][$itemId] = $this->matrices->sourceItemId($moduleId, $section->scope, $itemId);
                }
            }
        }

        return $inheriting;
    }

    /**
     * Current rights of every section: section => capability => item => group ids.
     * An inheriting item shows the rights it inherits.
     *
     * @param list<PermissionSection> $sections
     * @return array<string, array<string, array<int, list<int>>>>
     */
    public function state(int $moduleId, array $sections): array
    {
        $inheriting = $this->inheriting($moduleId, $sections);
        $byCapability = [];
        $state = [];
        foreach ($sections as $section) {
            foreach ($section->capabilityNames() as $capability) {
                $byCapability[$capability] ??= $this->groups->rightsByItem($capability, $moduleId);
                foreach (array_keys($section->items) as $itemId) {
                    $source = $inheriting[$section->key][$itemId] ?? $itemId;
                    $state[$section->key][$capability][$itemId] = array_values(array_unique(array_merge(
                        $byCapability[$capability][$source] ?? [],
                        $this->adminGroupIds,
                    )));
                }
            }
        }

        return $state;
    }

    /**
     * Write a submitted page. Returns the number of changed cells and
     * own-rights switches, or false when a write failed (that cell is
     * restored; earlier changes stay saved).
     *
     * @param list<PermissionSection> $sections
     * @param array<string, mixed>    $submission postedSubmission() or the equivalent array
     */
    public function save(int $moduleId, array $sections, array $submission): int|false
    {
        if ($moduleId <= 0) {
            return false;
        }
        $posted = is_array($submission[self::FIELD] ?? null) ? $submission[self::FIELD] : [];
        $shown = is_array($submission[self::FIELD_CELLS] ?? null) ? $submission[self::FIELD_CELLS] : [];
        $own = is_array($submission[self::FIELD_OWN] ?? null) ? $submission[self::FIELD_OWN] : [];
        $inherited = $this->inheriting($moduleId, $sections);
        $changed = $this->saveOwnRights($moduleId, $sections, $own);
        if ($changed === false) {
            return false;
        }

        $knownGroups = array_fill_keys(array_keys($this->groups()), true);
        $inheriting = $this->inheriting($moduleId, $sections);
        $current = $this->state($moduleId, $sections);
        $synchronizer = new GroupPermissionSynchronizer($this->groups);

        foreach ($sections as $section) {
            $capabilities = array_fill_keys($section->capabilityNames(), true);
            foreach (explode(',', (string) ($shown[$section->key] ?? '')) as $cell) {
                [$capability, $itemId] = array_pad(explode('|', $cell, 2), 2, '');
                $itemId = (int) $itemId;
                if (
                    !isset($capabilities[$capability]) || !array_key_exists($itemId, $section->items)
                    || isset($inheriting[$section->key][$itemId])
                ) {
                    continue;
                }

                $desired = $this->adminGroupIds;
                $ticked = $posted[$section->key][$capability][$itemId] ?? [];
                // Without scripts the boxes of an item that inherited were disabled and
                // sent nothing. Keep the rights that the switch has just copied.
                if (
                    isset($inherited[$section->key][$itemId])
                    && !in_array(true, (array) ($submission[self::FIELD_PACKED] ?? []), true)
                    && !self::hasTicks($posted[$section->key] ?? null, $itemId)
                ) {
                    $ticked = array_fill_keys($current[$section->key][$capability][$itemId] ?? [], '1');
                }
                foreach (is_array($ticked) ? $ticked : [] as $groupId => $value) {
                    if (
                        isset($knownGroups[(int) $groupId]) && is_scalar($value)
                        && !in_array((string) $value, ['', '0'], true)
                        && !in_array((int) $groupId, $section->excludedGroups, true)
                    ) {
                        $desired[] = (int) $groupId;
                    }
                }
                $desired = self::normalise($desired);
                if ($desired === self::normalise($current[$section->key][$capability][$itemId] ?? [])) {
                    continue;
                }
                if (!$synchronizer->synchronize($moduleId, $capability, $itemId, $desired)) {
                    return false;
                }
                ++$changed;
            }
        }

        return $changed;
    }

    /**
     * The workbench fields of the current POST request, ready for save().
     *
     * @return array<string, array<mixed>>
     */
    public static function postedSubmission(): array
    {
        return [
            self::FIELD => \Xmf\Request::hasVar(self::FIELD_PACKED, 'POST')
                ? self::unpack(\Xmf\Request::getString(self::FIELD_PACKED, '', 'POST'))
                : (array) \Xmf\Request::getArray(self::FIELD, [], 'POST'),
            self::FIELD_PACKED => [\Xmf\Request::hasVar(self::FIELD_PACKED, 'POST')],
            self::FIELD_CELLS => (array) \Xmf\Request::getArray(self::FIELD_CELLS, [], 'POST'),
            self::FIELD_OWN => (array) \Xmf\Request::getArray(self::FIELD_OWN, [], 'POST'),
        ];
    }

    /**
     * Ticks sent as one field: "section|capability|item|group", separated by commas.
     *
     * @return array<string, array<string, array<int, array<int, string>>>>
     */
    public static function unpack(string $packed): array
    {
        $ticked = [];
        foreach (explode(',', $packed) as $tick) {
            $parts = explode('|', $tick);
            if (count($parts) === 4) {
                $ticked[$parts[0]][$parts[1]][(int) $parts[2]][(int) $parts[3]] = '1';
            }
        }

        return $ticked;
    }

    /**
     * @param list<PermissionSection> $sections
     * @param array<mixed>            $own section => item => '0'|'1'
     */
    private function saveOwnRights(int $moduleId, array $sections, array $own): int|false
    {
        $changed = 0;
        foreach ($sections as $section) {
            $wanted = $own[$section->key] ?? null;
            if ($section->scope === null || $this->matrices === null || !is_array($wanted)) {
                continue;
            }
            foreach ($wanted as $itemId => $value) {
                $itemId = (int) $itemId;
                $value = (string) $value === '1';
                if (
                    $itemId <= 0 || !array_key_exists($itemId, $section->items)
                    || $value === $this->matrices->hasOwnRights($moduleId, $section->scope, $itemId)
                ) {
                    continue;
                }
                if (!$this->matrices->setOwnRights($moduleId, $section->scope, $section->capabilities, $itemId, $value)) {
                    return false;
                }
                ++$changed;
            }
        }

        return $changed;
    }

    /** Whether any capability of the section was sent for the item. */
    private static function hasTicks(mixed $capabilities, int $itemId): bool
    {
        foreach (is_array($capabilities) ? $capabilities : [] as $items) {
            if (is_array($items) && !empty($items[$itemId])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private static function normalise(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        sort($ids);

        return $ids;
    }
}
