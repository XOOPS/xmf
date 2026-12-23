<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Everything a module's permissions page needs: build the group and user
 * matrices of one item, save a submitted form, and switch an item between
 * inherited and own rights.
 *
 * Field names match PermissionMatrixRenderer, so a page is:
 *   if (Request::getMethod() === 'POST') {
 *       if (!$GLOBALS['xoopsSecurity']->check()) { redirect_header(...); }
 *       $service->save($mid, $capabilities, PermissionMatrixService::postedSubmission(), $itemId, $actorId, '', $scope);
 *   }
 *   echo '<form method="post">' . $GLOBALS['xoopsSecurity']->getTokenHTML();
 *   echo $renderer->renderGroupMatrix($service->groupMatrix($mid, $capabilities, $itemId));
 *   echo $renderer->renderUserMatrix($service->userMatrix($mid, $capabilities, $itemId));
 *   echo '<button type="submit">...</button></form>';
 */
final class PermissionMatrixService
{
    public const FIELD_GROUPS = 'permissions';
    public const FIELD_USERS = 'user_permissions';
    public const FIELD_USER_LOOKUP = 'user_permissions_lookup';
    public const FIELD_USER_DENIALS = 'user_permission_denials';

    /** @var list<int> */
    private readonly array $adminGroupIds;

    /**
     * @param object $members XoopsMemberHandler (getGroupList(), getUser(), getUsers())
     * @param list<int>|null $adminGroupIds always granted, shown locked; default XOOPS_GROUP_ADMIN
     */
    public function __construct(
        private readonly GroupPermissionGateway $groups,
        private readonly CapabilityAssignmentStore $assignments,
        private readonly PermissionScopeStore $scopes,
        private readonly object $members,
        ?array $adminGroupIds = null,
    ) {
        $this->adminGroupIds = $adminGroupIds
            ?? [defined('XOOPS_GROUP_ADMIN') ? (int) constant('XOOPS_GROUP_ADMIN') : 1];
    }

    public static function fromXoops(): self
    {
        return new self(
            CoreGroupPermissionGateway::fromXoops(),
            CapabilityAssignmentStore::fromXoops(),
            PermissionScopeStore::fromXoops(),
            xoops_getHandler('member'),
        );
    }

    /**
     * The matrix fields of the current POST request, ready for save().
     *
     * @return array<string, array<mixed>>
     */
    public static function postedSubmission(): array
    {
        $submission = [];
        foreach ([self::FIELD_GROUPS, self::FIELD_USERS, self::FIELD_USER_LOOKUP, self::FIELD_USER_DENIALS] as $field) {
            $submission[$field] = (array) \Xmf\Request::getArray($field, [], 'POST');
        }

        return $submission;
    }

    public function ensureSchema(): bool
    {
        return $this->assignments->ensureSchema() && $this->scopes->ensureSchema();
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     */
    public function groupMatrix(
        int $moduleId,
        array $capabilities,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
    ): PermissionMatrix {
        $selections = [];
        foreach ($capabilities as $capability) {
            $selections[$capability->name] = array_merge(
                $this->groups->groupIds($capability->name, $itemId, $moduleId),
                $this->adminGroupIds,
            );
        }

        return (new PermissionMatrixFactory())->groupMatrix(
            $capabilities,
            $this->groupLabels(),
            $selections,
            $this->adminGroupIds,
        );
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     */
    public function userMatrix(
        int $moduleId,
        array $capabilities,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
        int $blankRows = 5,
    ): PermissionMatrix {
        $managed = array_fill_keys(self::names($capabilities), true);
        $rows = array_values(array_filter(
            $this->assignments->assignmentsForModule($moduleId, [$itemId]),
            static fn(PermissionAssignment $row): bool => $row->subjectType === PermissionSubjectType::User
                && isset($managed[$row->capability]),
        ));
        $labels = [];
        foreach ($rows as $row) {
            $labels[$row->subjectId] ??= $this->userLabel($row->subjectId);
        }

        return (new PermissionMatrixFactory())->userMatrix($capabilities, $labels, $rows, $blankRows);
    }

    /**
     * Save a submitted matrix form (both tables) for one item.
     *
     * With a $scope, an item (id > 0) that still inherits is refused: its rows
     * would be ignored. Give it own rights first (setOwnRights()).
     *
     * @param list<CapabilityDefinition> $capabilities
     * @param array<string, mixed>       $submission   the posted fields, e.g. postedSubmission()
     */
    public function save(
        int $moduleId,
        array $capabilities,
        array $submission,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
        ?int $actorUserId = null,
        string $reason = '',
        ?PermissionScope $scope = null,
    ): bool {
        if ($moduleId <= 0 || !$this->ensureSchema()) {
            return false;
        }

        return $this->locked(
            $moduleId,
            $itemId,
            fn(): bool => $this->saveLocked($moduleId, $capabilities, $submission, $itemId, $actorUserId, $reason, $scope),
        );
    }

    /**
     * Run $operation while no other request changes the item. The lock spans the
     * reads, both tables and a rollback, so a failed save cannot undo another one.
     *
     * @param callable(): bool $operation
     *
     * @return bool the result, or false when another request kept the item locked
     */
    private function locked(int $moduleId, int $itemId, callable $operation): bool
    {
        if (!$this->groups instanceof CoreGroupPermissionGateway) {
            return $operation();
        }

        return $this->groups->withItemLock($moduleId, $itemId, function () use ($operation): bool {
            $this->scopes->forget(); // another request may have changed them meanwhile

            return $operation();
        })['result'] === true;
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     * @param array<string, mixed>       $submission
     */
    private function saveLocked(
        int $moduleId,
        array $capabilities,
        array $submission,
        int $itemId,
        ?int $actorUserId,
        string $reason,
        ?PermissionScope $scope,
    ): bool {
        if ($scope !== null && $itemId > 0 && !$this->scopes->hasOwnRights($moduleId, $scope, $itemId)) {
            return false;
        }
        $names = self::names($capabilities);
        $field = static fn(string $name): array => is_array($submission[$name] ?? null) ? $submission[$name] : [];

        $previous = [];
        foreach ($names as $name) {
            $previous[$name] = $this->groups->groupIds($name, $itemId, $moduleId);
        }

        $saved = (new GroupPermissionMatrixSynchronizer($this->groups))->synchronize(
            $moduleId,
            $names,
            array_keys($this->groupLabels()),
            $field(self::FIELD_GROUPS),
            $this->adminGroupIds,
            $itemId,
        ) && $this->saveUsers($moduleId, $capabilities, $submission, $itemId, $actorUserId, $reason, $scope);
        if (!$saved) {
            // New group grants must not stay beside user denials that were not saved.
            $synchronizer = new GroupPermissionSynchronizer($this->groups);
            foreach ($previous as $name => $groupIds) {
                $synchronizer->synchronize($moduleId, $name, $itemId, $groupIds);
            }
        }

        return $saved;
    }

    /**
     * Save only the user table of a submitted form (Grant/Deny per user) for
     * one item, e.g. beside a PermissionWorkbench that saves the groups. An
     * inheriting item is refused, as in save().
     *
     * @param list<CapabilityDefinition> $capabilities
     * @param array<string, mixed>       $submission   the posted fields, e.g. postedSubmission()
     */
    public function saveUsers(
        int $moduleId,
        array $capabilities,
        array $submission,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
        ?int $actorUserId = null,
        string $reason = '',
        ?PermissionScope $scope = null,
    ): bool {
        if ($moduleId <= 0 || !$this->ensureSchema()) {
            return false;
        }
        if ($scope !== null && $itemId > 0 && !$this->scopes->hasOwnRights($moduleId, $scope, $itemId)) {
            return false;
        }
        $names = self::names($capabilities);
        $field = static fn(string $name): array => is_array($submission[$name] ?? null) ? $submission[$name] : [];

        $userRows = (new PermissionMatrixSubmissionNormalizer())->normalizeUserAssignments(
            $names,
            $field(self::FIELD_USERS),
            $field(self::FIELD_USER_LOOKUP),
            $field(self::FIELD_USER_DENIALS),
            fn(string $rowKey, array $lookup): int => $this->resolveUserId($rowKey, $lookup),
            $itemId,
        );

        return $this->assignments->replaceAssignments(
            $moduleId,
            PermissionSubjectType::User,
            $userRows,
            $actorUserId,
            $reason,
            $itemId,
            $names,
        );
    }

    public function hasOwnRights(int $moduleId, PermissionScope $scope, int $itemId): bool
    {
        return $this->scopes->hasOwnRights($moduleId, $scope, $itemId);
    }

    /** The item whose rights $itemId uses (itself, an ancestor, or the defaults at 0). */
    public function sourceItemId(int $moduleId, PermissionScope $scope, int $itemId): int
    {
        return $this->scopes->sourceItemId($moduleId, $scope, $itemId);
    }

    /**
     * Give an item its own rights (starting as a copy of what it inherited),
     * or drop them so it inherits again.
     *
     * @param list<CapabilityDefinition> $capabilities
     */
    public function setOwnRights(
        int $moduleId,
        PermissionScope $scope,
        array $capabilities,
        int $itemId,
        bool $own,
    ): bool {
        if ($own === $this->hasOwnRights($moduleId, $scope, $itemId)) {
            return true;
        }
        if (!$this->ensureSchema()) {
            return false;
        }

        return $this->locked(
            $moduleId,
            $itemId,
            fn(): bool => $this->setOwnRightsLocked($moduleId, $scope, $capabilities, $itemId, $own),
        );
    }

    /** @param list<CapabilityDefinition> $capabilities */
    private function setOwnRightsLocked(
        int $moduleId,
        PermissionScope $scope,
        array $capabilities,
        int $itemId,
        bool $own,
    ): bool {
        if ($own === $this->hasOwnRights($moduleId, $scope, $itemId)) {
            return true;
        }
        if (!$own) {
            // The switch goes first: rows left by a failed delete are ignored while the
            // item inherits, and are replaced when it gets own rights again.
            return $this->scopes->setOwnRights($moduleId, $scope, $itemId, false)
                && $this->clearItem($moduleId, $capabilities, $itemId);
        }

        $source = $this->scopes->sourceItemId($moduleId, $scope, $itemId);
        $synchronizer = new GroupPermissionSynchronizer($this->groups);
        foreach ($capabilities as $capability) {
            $groupIds = $this->groups->groupIds($capability->name, $source, $moduleId);
            if (!$synchronizer->synchronize($moduleId, $capability->name, $itemId, $groupIds)) {
                return false;
            }
        }
        $copied = array_map(
            static fn(PermissionAssignment $row): PermissionAssignment => new PermissionAssignment(
                $row->subjectType,
                $row->subjectId,
                $row->capability,
                $row->decision,
                $itemId,
            ),
            $this->assignments->assignmentsForSubjectType($moduleId, PermissionSubjectType::User, $source),
        );

        return $this->assignments->replaceAssignments(
            $moduleId,
            PermissionSubjectType::User,
            $copied,
            null,
            '',
            $itemId,
            self::names($capabilities),
        ) && $this->scopes->setOwnRights($moduleId, $scope, $itemId, true);
    }

    /**
     * Remove every right of a deleted item.
     *
     * @param list<CapabilityDefinition> $capabilities
     */
    public function deleteItem(int $moduleId, array $capabilities, int $itemId, ?PermissionScope $scope = null): bool
    {
        $ok = $this->clearItem($moduleId, $capabilities, $itemId);
        if ($scope !== null && $itemId > 0) {
            $ok = $this->scopes->setOwnRights($moduleId, $scope, $itemId, false) && $ok;
        }

        return $ok;
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     */
    private function clearItem(int $moduleId, array $capabilities, int $itemId): bool
    {
        foreach ($capabilities as $capability) {
            if (!$this->groups->deleteItem($capability->name, $itemId, $moduleId)) {
                return false;
            }
        }

        return $this->assignments->deleteItem($moduleId, $itemId, self::names($capabilities));
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     * @return list<string>
     */
    private static function names(array $capabilities): array
    {
        return array_map(static fn(CapabilityDefinition $capability): string => $capability->name, $capabilities);
    }

    /** @return array<int, string> */
    private function groupLabels(): array
    {
        $labels = [];
        foreach ((array) $this->members->getGroupList() as $groupId => $name) {
            if ((int) $groupId > 0) {
                $labels[(int) $groupId] = (string) $name;
            }
        }

        return $labels;
    }

    private function userLabel(int $userId): string
    {
        $user = $this->members->getUser($userId);

        return is_object($user) ? (string) $user->getVar('uname') : (string) $userId;
    }

    /**
     * @param array<string, mixed> $lookup ['uid' => ..., 'uname' => ...] from the row
     */
    private function resolveUserId(string $rowKey, array $lookup): int
    {
        $userId = (int) ($lookup['uid'] ?? 0);
        if ($userId <= 0 && (int) $rowKey > 0) {
            $userId = (int) $rowKey;
        }
        if ($userId > 0 && is_object($this->members->getUser($userId))) {
            return $userId;
        }

        $username = trim((string) ($lookup['uname'] ?? ''));
        if ($username === '') {
            return 0;
        }
        $criteria = new \Criteria('uname', $username);
        $criteria->setLimit(1);
        foreach ((array) $this->members->getUsers($criteria) as $user) {
            if (is_object($user)) {
                return (int) $user->getVar('uid');
            }
        }

        return 0;
    }
}
