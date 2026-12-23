<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * A whole module permissions page: the PermissionWorkbench sections with one
 * Save, and optionally a per-user Grant/Deny table for one item of a section.
 *
 *     $page = new PermissionPage($moduleId, $sections, $labels, userSection: 'categories');
 *     $page->handle();       // on POST: token check, save, redirect (does not return)
 *     xoops_cp_header();
 *     echo $page->render();
 *
 * The user table edits the item named by the "item" query parameter (default:
 * the section's first item). An item that inherits shows the rights of its
 * source read-only until it gets its own rights.
 */
final class PermissionPage
{
    public const PARAM_ITEM = 'item';
    public const FIELD_USERS_ITEM = 'xmf_perm_users_item';

    private const DEFAULT_LABELS = [
        'saved'      => '%d permission changes saved.',
        'failed'     => 'The permissions could not be saved.',
        'incomplete' => 'Nothing was saved: the form has more fields than the server accepts (max_input_vars).',
        'users'      => 'Individual user permissions',
        'users_desc' => 'Enter a UID or username on a blank row. Grant adds a permission beyond the user\'s groups; Deny removes it even when a group grants it.',
        'users_item' => 'Users of',
        'user'       => 'User',
        'inherited'  => 'This item uses inherited rights. Switch on "Own rights" in its row above to edit it here.',
    ];

    /** @var array<string, string> */
    private readonly array $labels;

    private readonly PermissionWorkbench $workbench;

    private readonly ?PermissionSection $userSection;

    private readonly ?PermissionMatrixService $matrices;

    private readonly int $userItemId;

    /**
     * @param list<PermissionSection> $sections
     * @param array<string, string>   $labels      keys of DEFAULT_LABELS, PermissionWorkbenchRenderer and PermissionMatrixRenderer
     * @param string|null             $userSection key of the section whose items get a user table
     * @param string                  $action      the page URL, relative to the module admin directory
     * @param int|null                $userItemId  item the user table edits; default from the query string
     */
    public function __construct(
        private readonly int $moduleId,
        private readonly array $sections,
        array $labels = [],
        ?string $userSection = null,
        private readonly string $action = 'permissions.php',
        ?int $userItemId = null,
        ?PermissionWorkbench $workbench = null,
        ?PermissionMatrixService $matrices = null,
    ) {
        $this->labels = array_merge(PermissionLabels::translate(self::DEFAULT_LABELS), $labels);
        $this->workbench = $workbench ?? PermissionWorkbench::fromXoops();

        $found = null;
        foreach ($sections as $section) {
            if ($section->key === $userSection) {
                $found = $section;
            }
        }
        if ($userSection !== null && $found === null) {
            throw new \InvalidArgumentException('Unknown user section "' . $userSection . '".');
        }
        $this->userSection = $found;
        $this->matrices = $found === null ? null : ($matrices ?? PermissionMatrixService::fromXoops());

        $items = $found === null ? [] : $found->items;
        $userItemId ??= \Xmf\Request::getInt(self::PARAM_ITEM, (int) array_key_first($items), 'GET');
        $this->userItemId = array_key_exists($userItemId, $items) ? $userItemId : (int) array_key_first($items);
    }

    /** On POST: check the token, save, redirect back with a message. Otherwise does nothing. */
    public function handle(): void
    {
        if (\Xmf\Request::getMethod() !== 'POST') {
            return;
        }
        $url = $this->url();
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($url, 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }

        // PHP drops fields above max_input_vars. Missing ticks would remove rights, so save nothing.
        if (!\Xmf\Request::hasVar(PermissionWorkbench::FIELD_END, 'POST')) {
            redirect_header($url, 4, $this->labels['incomplete']);
        }

        $submission = PermissionWorkbench::postedSubmission() + PermissionMatrixService::postedSubmission();
        if (\Xmf\Request::hasVar(self::FIELD_USERS_ITEM, 'POST')) {
            $submission[self::FIELD_USERS_ITEM] = \Xmf\Request::getInt(self::FIELD_USERS_ITEM, -1, 'POST');
        }
        $user = $GLOBALS['xoopsUser'] ?? null;
        try {
            $changed = $this->save($submission, $user instanceof \XoopsUser ? (int) $user->getVar('uid') : null);
        } catch (PermissionReadException) {
            $changed = false;
        }

        redirect_header(
            $url,
            $changed === false ? 4 : 2,
            $changed === false ? $this->labels['failed'] : sprintf($this->labels['saved'], $changed),
        );
    }

    /**
     * Save a submission: the workbench cells, then the user table when it was
     * posted for this page's item. Returns the changed cell count, which includes
     * the changed rights of single users, or false.
     *
     * @param array<string, mixed> $submission
     */
    public function save(array $submission, ?int $actorUserId = null): int|false
    {
        $changed = $this->workbench->save($this->moduleId, $this->sections, $submission);
        $section = $this->userSection;
        if (
            $changed === false || $section === null || $this->matrices === null
            || (int) ($submission[self::FIELD_USERS_ITEM] ?? -1) !== $this->userItemId
        ) {
            return $changed;
        }
        // Own rights switched off in the same save: the user rows no longer apply.
        if (
            $section->scope !== null && $this->userItemId > 0
            && !$this->matrices->hasOwnRights($this->moduleId, $section->scope, $this->userItemId)
        ) {
            return $changed;
        }

        $before = $this->userDecisions($section);
        $saved = $this->matrices->saveUsers(
            $this->moduleId,
            $section->capabilities,
            $submission,
            $this->userItemId,
            $actorUserId,
            'Permissions page',
            $section->scope,
        );
        if (!$saved) {
            return false;
        }
        try {
            $after = $this->userDecisions($section);
        } catch (PermissionReadException) {
            return $changed; // saved, only the count is incomplete
        }

        return $changed + count(array_diff_assoc($before, $after) + array_diff_assoc($after, $before));
    }

    /** @return array<string, string> "user id:capability" => decision, for the item of the user table */
    private function userDecisions(PermissionSection $section): array
    {
        $decisions = [];
        foreach ($this->matrices?->userMatrix($this->moduleId, $section->capabilities, $this->userItemId, 0)->assignments ?? [] as $row) {
            $decisions[$row->subjectId . ':' . $row->capability] = $row->decision->value;
        }

        return $decisions;
    }

    /** The page form with its security token. */
    public function render(): string
    {
        $renderer = new PermissionWorkbenchRenderer($this->labels);
        $inheriting = $this->workbench->inheriting($this->moduleId, $this->sections);

        return '<form method="post" action="' . $this->escape($this->url()) . '">' . $GLOBALS['xoopsSecurity']->getTokenHTML()
            . $renderer->render(
                $this->sections,
                $this->workbench->state($this->moduleId, $this->sections),
                $this->workbench->groups(),
                $this->workbench->adminGroupIds(),
                'xmfwb-' . $this->moduleId,
                $inheriting,
                $this->renderUsers($renderer, $inheriting),
            )
            . '<input type="hidden" name="' . PermissionWorkbench::FIELD_END . '" value="1"></form>';
    }

    /** @param array<string, array<int, int>> $inheriting */
    private function renderUsers(PermissionWorkbenchRenderer $renderer, array $inheriting): string
    {
        $section = $this->userSection;
        if ($section === null || $this->matrices === null) {
            return '';
        }
        $this->matrices->ensureSchema();
        $source = $inheriting[$section->key][$this->userItemId] ?? null;

        $options = '';
        foreach ($section->items as $id => $title) {
            $options .= '<option value="' . $id . '"' . ($id === $this->userItemId ? ' selected' : '') . '>'
                . str_repeat('&nbsp;&nbsp;', $section->depths[$id] ?? 0) . $this->escape($title) . '</option>';
        }
        // Navigates; the workbench warns about unsaved changes.
        $html = '<p><label>' . $this->escape($this->labels['users_item']) . ': <select data-url="' . $this->escape($this->itemUrl('')) . '"'
            . ' onchange="location.href=this.dataset.url+this.value">' . $options . '</select></label></p>'
            . ($source === null
                ? '<input type="hidden" name="' . self::FIELD_USERS_ITEM . '" value="' . $this->userItemId . '">'
                : '<p>' . $this->escape($this->labels['inherited']) . '</p>')
            . (new PermissionMatrixRenderer($this->labels))->renderUserMatrix(
                $this->matrices->userMatrix($this->moduleId, $section->capabilities, $source ?? $this->userItemId, $source === null ? 5 : 0),
                $this->labels['user'],
                $source !== null,
            );

        return $renderer->panel('users', $this->labels['users'], $html, $this->labels['users_desc']);
    }

    private function url(): string
    {
        return $this->userSection === null ? $this->action : $this->itemUrl((string) $this->userItemId);
    }

    private function itemUrl(string $itemId): string
    {
        return $this->action . (str_contains($this->action, '?') ? '&' : '?') . self::PARAM_ITEM . '=' . $itemId;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
