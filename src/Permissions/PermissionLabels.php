<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Texts of the permission pages in the site language.
 *
 * They are the _AM_XMF_PERM_* constants of language/<name>/xmf.php in the core.
 * A text that the language, or an older core, does not have stays English.
 * Labels that a module passes to a page or renderer win over these.
 *
 * @internal
 */
final class PermissionLabels
{
    private const PREFIX = '_AM_XMF_PERM_';

    /**
     * @param array<string, string> $defaults key => English text
     * @return array<string, string>
     */
    public static function translate(array $defaults): array
    {
        self::load();
        $labels = [];
        foreach ($defaults as $key => $english) {
            $constant = self::PREFIX . strtoupper($key);
            $text = defined($constant) ? constant($constant) : null;
            $labels[$key] = is_string($text) && $text !== '' ? $text : $english;
        }

        return $labels;
    }

    private static function load(): void
    {
        // Core's loader also fills texts that a translation does not have yet.
        if (function_exists('xoops_loadLanguage') && isset($GLOBALS['xoops'])) {
            xoops_loadLanguage('xmf');
        }
    }
}
