<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * HTML for a PermissionWorkbench page: every section on one page, one Save.
 *
 * Items are rows and groups columns (the long axis runs down); each section
 * can be flipped, filtered, collapsed and edited by dragging across cells.
 * Changed cells are marked, a sticky bar counts them and offers Discard /
 * Save. The page wraps the output in its own <form> with a security token.
 * Texts come from the site language (PermissionLabels) unless the module passes $labels.
 *
 * Extra blocks (e.g. a PermissionMatrixRenderer user table) go into
 * render()'s $appendix wrapped by panel(): they share the change count,
 * Discard and the one Save.
 */
final class PermissionWorkbenchRenderer
{
    private const DEFAULT_LABELS = [
        'filter'        => 'Filter items…',
        'expand'        => 'Expand all',
        'collapse'      => 'Collapse all',
        'flip'          => 'Swap rows and columns',
        'copy'          => 'Copy',
        'to'            => 'to',
        'apply'         => 'Apply',
        'item'          => 'Item',
        'group'         => 'Group',
        'granted'       => '%1$d of %2$d granted',
        'change'        => '%d unsaved change',
        'changes'       => '%d unsaved changes',
        'discard'       => 'Discard',
        'save'          => 'Save all changes',
        'leave'         => 'You have unsaved permission changes.',
        'locked'        => 'Always granted',
        'excluded'      => 'Not available for this group',
        'no_items'      => 'Nothing to set here yet.',
        'own'           => 'Own rights',
        'own_hint'      => 'Off: uses the rights of its parent or the defaults (shown greyed).',
    ];

    private bool $assetsEmitted = false;

    /** @var array<string, string> */
    private readonly array $labels;

    /**
     * @param array<string, string> $labels keys of DEFAULT_LABELS ('granted' and 'changes' are sprintf formats)
     */
    public function __construct(array $labels = [])
    {
        $this->labels = array_merge(PermissionLabels::translate(self::DEFAULT_LABELS), array_intersect_key($labels, self::DEFAULT_LABELS));
    }

    /**
     * @param list<PermissionSection>                              $sections
     * @param array<string, array<string, array<int, list<int>>>> $state         PermissionWorkbench::state()
     * @param array<int, string>                                   $groups        group id => name
     * @param list<int>                                            $lockedGroups  always granted (webmasters)
     * @param string                                               $storageKey    remembers per-viewer layout (flip, open sections)
     * @param array<string, array<int, int>>                       $inheriting    PermissionWorkbench::inheriting()
     * @param string                                               $appendix      panel() blocks shown after the sections
     */
    public function render(
        array $sections,
        array $state,
        array $groups,
        array $lockedGroups = [],
        string $storageKey = '',
        array $inheriting = [],
        string $appendix = '',
    ): string {
        $locked = array_fill_keys(array_map('intval', $lockedGroups), true);
        $l = fn(string $key): string => $this->escape($this->labels[$key]);

        $html = '<div class="xmfwb" data-storage="' . $this->escape($storageKey) . '"'
            . ' data-label-change="' . $l('change') . '" data-label-changes="' . $l('changes') . '" data-label-granted="' . $l('granted') . '"'
            . ' data-label-leave="' . $l('leave') . '">';
        $html .= '<div class="xmfwb-toolbar">'
            . '<input type="search" class="xmfwb-filter" placeholder="' . $l('filter') . '" aria-label="' . $l('filter') . '">'
            . '<button type="button" class="xmfwb-btn" data-xmfwb="expand">' . $l('expand') . '</button>'
            . '<button type="button" class="xmfwb-btn" data-xmfwb="collapse">' . $l('collapse') . '</button>'
            . '</div>';

        foreach ($sections as $section) {
            $html .= $this->renderSection($section, $state[$section->key] ?? [], $groups, $locked, $inheriting[$section->key] ?? []);
        }
        $html .= $appendix;

        // Visible until the script takes over, so the page can be saved without it.
        $html .= '<div class="xmfwb-savebar">'
            . '<span class="xmfwb-savebar__count" data-xmfwb="changes"></span>'
            . '<button type="reset" class="xmfwb-btn" data-xmfwb="discard">' . $l('discard') . '</button>'
            . '<button type="submit" class="xmfwb-btn xmfwb-btn--primary">' . $l('save') . '</button>'
            . '</div>';

        return $html . $this->assets() . '</div>';
    }

    /**
     * A collapsible block in the workbench look for render()'s $appendix.
     * Its form fields count as changes and are reset by Discard. $html is
     * inserted as is: escape it.
     */
    public function panel(string $key, string $title, string $html, string $description = ''): string
    {
        return '<details class="xmfwb-section xmfwb-extra" open data-section="' . $this->escape($key) . '">'
            . '<summary><span class="xmfwb-section__title">' . $this->escape($title) . '</span>'
            . '<span class="xmfwb-section__count" data-xmfwb="count" hidden></span></summary>'
            . '<div class="xmfwb-section__body">'
            . ($description !== '' ? '<p class="xmfwb-section__desc">' . $this->escape($description) . '</p>' : '')
            . $html . '</div></details>';
    }

    /**
     * @param array<string, array<int, list<int>>> $state
     * @param array<int, string>                   $groups
     * @param array<int, true>                     $locked
     * @param array<int, int>                      $inheriting item => source item
     */
    private function renderSection(PermissionSection $section, array $state, array $groups, array $locked, array $inheriting): string
    {
        $key = $this->escape($section->key);
        $html = '<details class="xmfwb-section" open data-section="' . $key . '">';
        $html .= '<summary><span class="xmfwb-section__title">' . $this->escape($section->title) . '</span>'
            . '<span class="xmfwb-section__count" data-xmfwb="count"></span></summary>';
        $html .= '<div class="xmfwb-section__body">';
        if ($section->description !== '') {
            $html .= '<p class="xmfwb-section__desc">' . $this->escape($section->description) . '</p>';
        }
        if ($section->items === []) {
            return $html . '<p class="xmfwb-section__desc">' . $this->escape($this->labels['no_items']) . '</p></div></details>';
        }
        if ($section->scope !== null) {
            $html .= '<p class="xmfwb-section__desc">' . $this->escape($this->labels['own_hint']) . '</p>';
        }

        // One item with several capabilities: the capabilities are the rows.
        $capabilityRows = count($section->items) === 1 && count($section->capabilities) > 1;
        $panels = [];
        if ($capabilityRows) {
            $itemId = (int) array_key_first($section->items);
            $rows = [];
            foreach ($section->capabilities as $capability) {
                $rows[] = [$capability->name, $itemId, $capability->name, $capability->label, 0, $capability->description];
            }
            $panels[''] = $rows;
        } else {
            foreach ($section->capabilities as $capability) {
                foreach ($section->items as $itemId => $label) {
                    $panels[$capability->name][] = [$capability->name, $itemId, (string) $itemId, $label, $section->depths[$itemId] ?? 0, ''];
                }
            }
        }

        $html .= '<div class="xmfwb-bar">';
        if (count($panels) > 1) {
            $html .= '<div class="xmfwb-tabs" role="tablist">';
            foreach ($section->capabilities as $i => $capability) {
                $html .= '<button type="button" role="tab" class="xmfwb-tab" data-tab="' . $this->escape($capability->name) . '"'
                    . ' aria-selected="' . ($i === 0 ? 'true' : 'false') . '"'
                    . ($capability->description !== '' ? ' title="' . $this->escape($capability->description) . '"' : '')
                    . '>' . $this->escape($capability->label) . '</button>';
            }
            $html .= '</div>';
        }
        $editable = array_values(array_diff(array_keys(array_diff_key($groups, $locked)), $section->excludedGroups));
        $options = static function (int $selected) use ($editable, $groups): string {
            $html = '';
            foreach ($editable as $groupId) {
                $html .= '<option value="' . $groupId . '"' . ($groupId === $selected ? ' selected' : '') . '>'
                    . htmlspecialchars($groups[$groupId], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</option>';
            }

            return $html;
        };
        $html .= '<span class="xmfwb-copy">' . $this->escape($this->labels['copy'])
            . ' <select data-copy="from" aria-label="' . $this->escape($this->labels['copy']) . '">' . $options($editable[0] ?? 0) . '</select> '
            . $this->escape($this->labels['to'])
            . ' <select data-copy="to" aria-label="' . $this->escape($this->labels['to']) . '">' . $options($editable[1] ?? $editable[0] ?? 0) . '</select> '
            . '<button type="button" class="xmfwb-btn" data-xmfwb="copy">' . $this->escape($this->labels['apply']) . '</button></span>';
        $html .= '<button type="button" class="xmfwb-btn" data-xmfwb="flip" aria-pressed="false">⇄ '
            . $this->escape($this->labels['flip']) . '</button>';
        $html .= '</div>';

        $cells = [];
        foreach ($section->capabilityNames() as $capability) {
            foreach (array_keys($section->items) as $itemId) {
                $cells[] = $capability . '|' . $itemId;
            }
        }
        $html .= '<input type="hidden" name="' . PermissionWorkbench::FIELD_CELLS . '[' . $key . ']" value="'
            . $this->escape(implode(',', $cells)) . '">';

        $ownNamed = [];
        $names = [];
        if (count($panels) > 1) {
            foreach ($section->capabilities as $capability) {
                $names[$capability->name] = $capability->label;
            }
        }
        foreach ($panels as $panel => $rows) {
            // The script shows one panel at a time; without it all are visible, each with its name.
            $html .= '<div class="xmfwb-panel" role="tabpanel" data-panel="' . $this->escape((string) $panel) . '">';
            if (isset($names[$panel])) {
                $html .= '<noscript><strong>' . $this->escape($names[$panel]) . '</strong></noscript>';
            }
            $html .= $this->renderGrid($section, $rows, $state, $groups, $locked, $inheriting, $ownNamed);
            $html .= '</div>';
        }

        return $html . '</div></details>';
    }

    /**
     * @param list<array{0: string, 1: int, 2: string, 3: string, 4: int, 5: string}> $rows capability, item, row key, label, depth, hint
     * @param array<string, array<int, list<int>>> $state      capability => item => granted groups
     * @param array<int, string>                   $groups
     * @param array<int, true>                     $locked
     * @param array<int, int>                      $inheriting item => source item
     * @param array<int, true>                     $ownNamed   items whose own switch already carries the field name
     */
    private function renderGrid(
        PermissionSection $section,
        array $rows,
        array $state,
        array $groups,
        array $locked,
        array $inheriting,
        array &$ownNamed,
    ): string {
        $sectionKey = $this->escape($section->key);
        $html = '<div class="xmfwb-scroll"><table class="xmfwb-grid">';
        $html .= '<thead><tr><th scope="col" class="xmfwb-corner" data-alt="' . $this->escape($this->labels['group']) . '">'
            . $this->escape($this->labels['item']) . '</th>';
        foreach ($groups as $groupId => $name) {
            $isLocked = isset($locked[$groupId]);
            $isExcluded = !$isLocked && in_array($groupId, $section->excludedGroups, true);
            $html .= '<th scope="col" class="xmfwb-head' . ($isLocked || $isExcluded ? ' is-locked' : '') . '">'
                . '<label><input type="checkbox" data-toggle-group="' . $groupId . '"'
                . ($isLocked ? ' checked disabled title="' . $this->escape($this->labels['locked']) . '"' : '')
                . ($isExcluded ? ' disabled title="' . $this->escape($this->labels['excluded']) . '"' : '') . '>'
                . '<span>' . $this->escape($name) . '</span></label></th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as [$capability, $itemId, $rowKey, $label, $depth, $hint]) {
            $inherits = isset($inheriting[$itemId]);
            $rowAttr = $this->escape($rowKey);
            $html .= '<tr' . ($inherits ? ' class="is-inherited"' : '') . '><th scope="row" class="xmfwb-item" style="--xmfwb-depth:' . $depth . '"'
                . ($depth > 0 ? ' data-depth-mark' : '')
                . ($hint !== '' ? ' title="' . $this->escape($hint) . '"' : '')
                . ' data-label="' . $this->escape(mb_strtolower($label)) . '">'
                . '<label><input type="checkbox" data-toggle-item="' . $rowAttr . '">'
                . '<span>' . $this->escape($label) . '</span></label>';
            if ($section->scope !== null && $itemId > 0) {
                $named = !isset($ownNamed[$itemId]);
                $ownNamed[$itemId] = true;
                $field = PermissionWorkbench::FIELD_OWN . '[' . $sectionKey . '][' . $itemId . ']';
                $html .= ($named ? '<input type="hidden" name="' . $field . '" value="0">' : '')
                    . '<label class="xmfwb-own' . ($named ? '' : ' is-copy') . '"><input type="checkbox" value="1" data-own="' . $itemId . '"'
                    . ($named ? ' name="' . $field . '"' : '') . ($inherits ? '' : ' checked') . '>'
                    . '<span>' . $this->escape($this->labels['own']) . '</span></label>';
            }
            $html .= '</th>';
            $granted = array_fill_keys($state[$capability][$itemId] ?? [], true);
            $field = PermissionWorkbench::FIELD . '[' . $sectionKey . '][' . $this->escape($capability) . '][' . $itemId . ']';
            foreach ($groups as $groupId => $name) {
                $title = $this->escape($label . ' — ' . $name);
                if (isset($locked[$groupId])) {
                    $html .= '<td class="xmfwb-cell is-locked" data-g="' . $groupId . '" data-i="' . $rowAttr . '">'
                        . '<input type="checkbox" checked disabled aria-label="' . $title . '"></td>';
                    continue;
                }
                if (in_array($groupId, $section->excludedGroups, true)) {
                    $html .= '<td class="xmfwb-cell is-locked" data-g="' . $groupId . '" data-i="' . $rowAttr . '">'
                        . '<input type="checkbox" disabled aria-label="' . $title . '" title="' . $this->escape($this->labels['excluded']) . '"></td>';
                    continue;
                }
                $html .= '<td class="xmfwb-cell" data-g="' . $groupId . '" data-i="' . $rowAttr . '">'
                    . '<input type="checkbox" name="' . $field . '[' . $groupId . ']" value="1"'
                    . ' data-g="' . $groupId . '" data-i="' . $rowAttr . '" data-item="' . $itemId . '" aria-label="' . $title . '"'
                    . (isset($granted[$groupId]) ? ' checked' : '') . ($inherits ? ' disabled' : '') . '></td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    private function assets(): string
    {
        if ($this->assetsEmitted) {
            return '';
        }
        $this->assetsEmitted = true;

        return '<style>' . file_get_contents(__DIR__ . '/assets/workbench.css') . '</style>'
            . '<script>' . file_get_contents(__DIR__ . '/assets/workbench.js') . '</script>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
