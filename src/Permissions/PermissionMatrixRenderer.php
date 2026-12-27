<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * HTML for a group x capability or user x capability permission matrix.
 *
 * Column toggles, row toggles and Grant/Deny exclusivity are handled by a
 * small inline script; the script and a default stylesheet are emitted once
 * per page. Field names default to PermissionMatrixService::FIELD_*.
 * Texts come from the site language (PermissionLabels) unless the module passes $labels.
 */
final class PermissionMatrixRenderer
{
    private const DEFAULT_LABELS = [
        'uid'   => 'UID',
        'uname' => 'Username',
        'grant' => 'Grant',
        'deny'  => 'Deny',
    ];

    private bool $assetsEmitted = false;

    /** @var array{uid: string, uname: string, grant: string, deny: string} */
    private readonly array $labels;

    /**
     * @param array{uid?: string, uname?: string, grant?: string, deny?: string} $labels
     */
    public function __construct(array $labels = [])
    {
        $this->labels = array_merge(PermissionLabels::translate(self::DEFAULT_LABELS), array_intersect_key($labels, self::DEFAULT_LABELS));
    }

    public function renderGroupMatrix(
        PermissionMatrix $matrix,
        string $subjectColumnLabel = 'Group',
        bool $readOnly = false,
        string $fieldName = PermissionMatrixService::FIELD_GROUPS,
    ): string {
        return $this->render($matrix, $fieldName, false, $subjectColumnLabel, null, $readOnly);
    }

    public function renderUserMatrix(
        PermissionMatrix $matrix,
        string $subjectColumnLabel = 'User',
        bool $readOnly = false,
        string $fieldName = PermissionMatrixService::FIELD_USERS,
        ?string $denyFieldName = PermissionMatrixService::FIELD_USER_DENIALS,
    ): string {
        return $this->render($matrix, $fieldName, true, $subjectColumnLabel, $denyFieldName, $readOnly);
    }

    private function render(
        PermissionMatrix $matrix,
        string $fieldName,
        bool $includeUserLookup,
        string $subjectColumnLabel,
        ?string $denyFieldName,
        bool $readOnly,
    ): string {
        $off = $readOnly ? ' disabled' : '';
        $html = $this->assets();
        $html .= '<div class="xmf-permission-matrix-wrap">';
        $html .= '<table class="xmf-permission-matrix">';
        $html .= '<thead><tr>';
        if ($includeUserLookup) {
            $html .= '<th scope="col">' . $this->escape($this->labels['uid']) . '</th>'
                . '<th scope="col">' . $this->escape($this->labels['uname']) . '</th>';
        }
        $html .= '<th scope="col">' . $this->escape($subjectColumnLabel) . '</th>';
        foreach ($matrix->capabilities as $capability) {
            $title = $capability->description !== '' ? ' title="' . $this->escape($capability->description) . '"' : '';
            $html .= '<th scope="col"' . $title . '><label>';
            $html .= '<input class="xmf-permission-matrix__toggle" type="checkbox" data-permission-toggle="'
                . $this->escape($capability->name) . '"' . $off . '>';
            $html .= '<span>' . $this->escape($capability->label) . '</span>';
            $html .= '</label></th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($matrix->subjects as $subject) {
            $html .= '<tr>';
            if ($includeUserLookup) {
                $lookup = $this->escape($fieldName) . '_lookup[' . $subject->id . ']';
                $html .= '<td><input type="text" name="' . $lookup . '[uid]" value="'
                    . ($subject->type === PermissionSubjectType::User && $subject->id > 0 ? (string) $subject->id : '')
                    . '" aria-label="' . $this->escape($this->labels['uid']) . '"' . $off . '></td>';
                $html .= '<td><input type="text" name="' . $lookup . '[uname]" value="'
                    . $this->escape($subject->label)
                    . '" aria-label="' . $this->escape($this->labels['uname']) . '"' . $off . '></td>';
            }

            $html .= '<th scope="row"><label>';
            $html .= '<input type="checkbox" data-subject-toggle="' . $subject->id . '"'
                . ($subject->locked ? ' checked disabled' : $off) . '>';
            $html .= '<span>' . $this->escape($subject->label) . '</span>';
            $html .= '</label></th>';

            foreach ($matrix->capabilities as $capability) {
                $html .= $this->renderCell($matrix, $subject, $capability, $fieldName, $denyFieldName, $readOnly);
            }

            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    private function renderCell(
        PermissionMatrix $matrix,
        PermissionSubject $subject,
        CapabilityDefinition $capability,
        string $fieldName,
        ?string $denyFieldName,
        bool $readOnly,
    ): string {
        $checked = $matrix->isGranted($subject, $capability) ? ' checked' : '';
        $denied = $matrix->isDenied($subject, $capability) ? ' checked' : '';
        $disabled = $subject->locked || $readOnly ? ' disabled' : '';
        $name = $this->escape($capability->name);
        $cellKey = $this->escape($capability->name . ':' . $subject->id);
        $html = '<td><label class="xmf-permission-matrix__grant">';
        $html .= '<span class="xmf-permission-matrix__sr">' . $this->escape($subject->label . ': ' . $capability->label . ' (' . $this->labels['grant'] . ')') . '</span>';
        $html .= '<input type="checkbox" name="' . $this->escape($fieldName) . '[' . $name . '][' . $subject->id . ']" value="1"'
            . ' data-permission-column="' . $name . '" data-subject-row="' . $subject->id . '"'
            . ' data-permission-decision="grant" data-permission-cell="' . $cellKey . '"' . $checked . $disabled . '>';
        $html .= '</label>';
        if ($denyFieldName !== null && !$subject->locked) {
            $deny = $this->escape($this->labels['deny']);
            $html .= '<label class="xmf-permission-matrix__deny">';
            $html .= '<span class="xmf-permission-matrix__sr">' . $this->escape($subject->label . ': ' . $capability->label . ' (' . $this->labels['deny'] . ')') . '</span>';
            $html .= '<input type="checkbox" name="' . $this->escape($denyFieldName) . '[' . $name . '][' . $subject->id . ']" value="1"'
                . ' data-permission-deny-column="' . $name . '" data-subject-deny-row="' . $subject->id . '"'
                . ' data-permission-decision="deny" data-permission-cell="' . $cellKey . '"' . $denied . $disabled . '>';
            $html .= '<span aria-hidden="true">' . $deny . '</span>';
            $html .= '</label>';
        }

        return $html . '</td>';
    }

    /** Stylesheet + behaviour, once per renderer (use one renderer per page; a module's CSS may override). */
    private function assets(): string
    {
        if ($this->assetsEmitted) {
            return '';
        }
        $this->assetsEmitted = true;

        return <<<'HTML'
<style>
.xmf-permission-matrix-wrap{--pm-border:#d8dde3;--pm-surface:#fff;--pm-subtle:#f6f7f9;--pm-text:#1f2937;--pm-head:#2f3540;--pm-deny:#9f1239;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);overflow-x:auto;margin-block-end:12px}
table.xmf-permission-matrix{border:0;border-collapse:collapse;margin:0;width:100%}
table.xmf-permission-matrix th,table.xmf-permission-matrix td{border:0;border-block-end:1px solid var(--pm-border);padding:10px 12px;text-align:center;vertical-align:middle}
table.xmf-permission-matrix thead th{background:var(--pm-head);color:#fff;font-size:11px;font-weight:700;text-transform:uppercase}
table.xmf-permission-matrix thead th:first-child,table.xmf-permission-matrix tbody th{min-width:12rem;text-align:start}
table.xmf-permission-matrix tbody th{background:var(--pm-subtle);color:var(--pm-text);font-size:13px;font-weight:600}
table.xmf-permission-matrix tbody td{background:var(--pm-surface);color:var(--pm-text)}
.xmf-permission-matrix label{align-items:center;display:inline-flex;gap:8px;justify-content:center}
.xmf-permission-matrix input[type=checkbox]{block-size:18px;inline-size:18px;margin:0}
.xmf-permission-matrix input[disabled]{cursor:not-allowed}
.xmf-permission-matrix input[type=text]{inline-size:100%;max-inline-size:9rem}
.xmf-permission-matrix__deny{color:var(--pm-deny);font-size:11px;font-weight:700;margin-inline-start:10px;text-transform:uppercase}
.xmf-permission-matrix__deny input[type=checkbox]{block-size:14px;inline-size:14px}
.xmf-permission-matrix__sr{position:absolute;inline-size:1px;block-size:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
/* The colors follow the color-scheme of the theme. */
@supports (color:light-dark(#fff,#000)){.xmf-permission-matrix-wrap{--pm-border:light-dark(#d8dde3,#3a4558);--pm-surface:light-dark(#fff,#1a212d);--pm-subtle:light-dark(#f6f7f9,#222b39);--pm-text:light-dark(#1f2937,#e5e9f0);--pm-head:light-dark(#2f3540,#0f1520);--pm-deny:light-dark(#9f1239,#fda4af)}}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const boxes = (selector) => document.querySelectorAll(selector);
    boxes('[data-permission-toggle]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const table = toggle.closest('table');
            table.querySelectorAll('[data-permission-column="' + toggle.dataset.permissionToggle + '"]').forEach((box) => {
                if (!box.disabled) {
                    box.checked = toggle.checked;
                }
            });
            if (toggle.checked) {
                table.querySelectorAll('[data-permission-deny-column="' + toggle.dataset.permissionToggle + '"]').forEach((box) => {
                    if (!box.disabled) {
                        box.checked = false;
                    }
                });
            }
        });
    });
    boxes('[data-subject-toggle]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const table = toggle.closest('table');
            table.querySelectorAll('[data-subject-row="' + toggle.dataset.subjectToggle + '"]').forEach((box) => {
                if (!box.disabled) {
                    box.checked = toggle.checked;
                }
            });
            if (toggle.checked) {
                table.querySelectorAll('[data-subject-deny-row="' + toggle.dataset.subjectToggle + '"]').forEach((box) => {
                    if (!box.disabled) {
                        box.checked = false;
                    }
                });
            }
        });
    });
    boxes('[data-permission-decision]').forEach((box) => {
        box.addEventListener('change', () => {
            if (!box.checked) {
                return;
            }
            box.closest('table').querySelectorAll('[data-permission-cell="' + box.dataset.permissionCell + '"]').forEach((other) => {
                if (other !== box && !other.disabled) {
                    other.checked = false;
                }
            });
        });
    });
});
</script>
HTML;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
