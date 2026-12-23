<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n;

/**
 * Minimal translator that resolves XOOPS-style constant labels.
 *
 * @category  Xmf\I18n\Translator
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class Translator
{
    /**
     * Translate a label string by resolving it as a PHP constant if it
     * matches the XOOPS naming convention (_UPPERCASE_NAME).
     *
     * Note: The regex restricts lookup to uppercase constants starting
     * with an underscore, which limits the set of resolvable constants.
     *
     * @param string $label Label to translate (e.g. '_MI_MYMODULE_NAME')
     *
     * @return string Resolved constant value, or the raw label if not a defined constant
     */
    public static function t(string $label): string
    {
        if (\preg_match('/^_[A-Z][A-Z0-9_]*\z/', $label) === 1 && \defined($label)) {
            $value = \constant($label);
            return \is_string($value) ? $value : $label;
        }
        return $label;
    }

    /**
     * Recover the constant key behind an eagerly evaluated module label.
     *
     * XOOPS module manifests traditionally assign constants directly (for
     * example `_MI_NEWS_NAME`). PHP therefore leaves installers with only
     * the translated value. Persisting that value makes the database depend
     * on the administrator's language at install time. This method performs
     * a deliberately narrow reverse lookup within the module's two accepted
     * modinfo namespaces (_MI_MODULE_ and _MODULE_MI_) and returns the raw label on ambiguity.
     *
     * @param string $label         a constant's name, or the value a manifest assigned
     * @param string $moduleDirname the module's directory name, which scopes the lookup
     *
     * @return string the modinfo constant of the module that holds $label: the only one, or of
     *                several the only one whose name ends in _NAME; otherwise $label itself
     *                (it is already a constant's name, or no constant or no single one holds
     *                it); never throws
     */
    public static function keyFor(string $label, string $moduleDirname): string
    {
        if (\preg_match('/^_[A-Z][A-Z0-9_]*\z/', $label) === 1) {
            return $label;
        }

        $scope = \strtoupper((string) \preg_replace('/[^A-Za-z0-9]+/', '_', $moduleDirname));
        if ('' === $scope) {
            return $label;
        }

        $groups = \get_defined_constants(true);
        $constants = \is_array($groups['user'] ?? null) ? $groups['user'] : [];
        $matches = [];
        $pattern = '/^_(?:MI_' . \preg_quote($scope, '/') . '|' . \preg_quote($scope, '/') . '_MI)_[A-Z0-9_]+\z/';

        foreach ($constants as $key => $value) {
            if (\is_string($value) && $value === $label && 1 === \preg_match($pattern, (string) $key)) {
                $matches[] = (string) $key;
            }
        }

        if (\count($matches) > 1) {
            // Prefer a unique *_NAME when several constants share this label.
            $matches = \array_values(\array_filter($matches, static fn (string $key): bool => \str_ends_with($key, '_NAME')));
        }

        return 1 === \count($matches) ? $matches[0] : $label;
    }
}
