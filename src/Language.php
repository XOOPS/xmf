<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf;

use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * Language
 *
 * @category  Xmf\Language
 * @package   Xmf
 * @author    trabis <lusopoemas@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class Language
{
    /**
     * Attempt a translation of a simple string
     *
     * @param string $string string to translate
     * @param string $domain language domain
     *
     * @return string translated string
     *
     * @todo do something useful
     */
    public static function translate($string, $domain = null)
    {
        return $string;
    }

    /**
     * load - load a language file
     *
     * XOOPS 2.8.0 and later load it with xoops_loadLanguage(), which also reads files that
     * return an array, applies the text replacements of the site, and fills missing texts
     * from English.
     *
     * @param string $name     name of the language file
     * @param string $domain   domain or module supplying language file
     * @param string $language language folder name
     *
     * @return bool true if loaded, otherwise false
     */
    public static function load($name, $domain = '', $language = null)
    {
        if (empty($language)) {
            if (!empty($GLOBALS['xoopsConfig']['language'])) {
                $language = $GLOBALS['xoopsConfig']['language'];
            } else {
                $language = 'english';
            }
        }
        if (!defined('XOOPS_ROOT_PATH')) {
            trigger_error('XOOPS_ROOT_PATH is not defined', E_USER_WARNING);
            return false;
        }
        $linkedOut = false;
        $files = self::resolveFiles($name, $domain, $language, $linkedOut);
        if (null === $files) {
            return false;
        }
        // The core follows links. If one leads out of the folder, only the checked files are used.
        if (!$linkedOut && function_exists('xoops_loadLanguage') && is_file(\XOOPS_ROOT_PATH . '/class/language/LanguageCatalogs.php')) {
            return false !== \xoops_loadLanguage($name, (string) $domain, $language);
        }
        foreach ($files as $file) {
            if (static::loadFile($file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the requested and fallback files under the language root.
     * A missing directory skips that candidate. An unsafe requested path refuses the request;
     * an English fallback that is unsafe (a link out of the folder) is skipped on its own.
     *
     * @param mixed $name
     * @param mixed $domain
     * @param mixed $language
     * @param bool  $linkedOut set to true if a link leads out of the language folder or of XOOPS
     * @return list<string>|null null refuses the request
     */
    private static function resolveFiles($name, $domain, $language, bool &$linkedOut)
    {
        if (null === $domain || false === $domain) {
            $domain = '';
        }
        if (!is_string($name) || !is_string($language) || !is_string($domain) || !defined('XOOPS_ROOT_PATH')) {
            return null;
        }
        $path = \XOOPS_ROOT_PATH . '/' . (('' === $domain || '0' === $domain || 'global' === $domain) ? ''
            : "modules/{$domain}/") . 'language';
        if (preg_match('/[[:cntrl:]]/', $path . $language . $name) || str_contains($domain, '..') || str_contains($domain, '/') || str_contains($domain, '\\')) {
            return null;
        }
        try {
            PathGuard::canonicalize(str_replace('\\', '/', "{$language}/{$name}.php"));
        } catch (PathException $e) {
            return null;
        }
        $files = [];
        if (!is_dir($path)) {
            return $files;
        }
        $root = rtrim((string) realpath(\XOOPS_ROOT_PATH), '/\\') . DIRECTORY_SEPARATOR;
        $linkedOut = !str_starts_with((string) realpath($path), $root);
        foreach ([$language, 'english'] as $index => $locale) {
            try {
                $relative = str_replace('\\', '/', "{$locale}/{$name}.php");
                // Validate the full spelling even if an earlier directory is missing.
                PathGuard::canonicalize($relative);
                $offset = 0;
                while (false !== ($slash = strpos($relative, '/', $offset))) {
                    $offset = $slash + 1;
                    $dir = PathGuard::resolve($path, substr($relative, 0, $offset));
                    if (!is_dir($dir)) {
                        continue 2;
                    }
                }
                $files[] = PathGuard::resolve($path, $relative);
            } catch (PathException $e) {
                if (0 === $index) {
                    return null;
                }
                $linkedOut = true;
            }
        }

        return $files;
    }

    /**
     * Load a file
     *
     * @param string $filename filename to load
     *
     * @return bool true if file exists and was loaded
     *
     * @throws \InvalidArgumentException
     */
    protected static function loadFile($filename)
    {
        if (preg_match('/[[:cntrl:]]/i', $filename)) {
            throw new \InvalidArgumentException('Security check: Illegal character in filename');
        }
        // PathGuard supplied a canonical path. Refuse a changed target at include time.
        clearstatcache(true);
        $realPath = realpath($filename);
        if ($realPath === false || str_replace('\\', '/', $realPath) !== str_replace('\\', '/', $filename)) {
            return false;
        }
        $allowedDir = defined('XOOPS_ROOT_PATH') ? realpath(\XOOPS_ROOT_PATH) : false;
        if ($allowedDir !== false) {
            $allowedDirWithSep = rtrim($allowedDir, '/\\') . DIRECTORY_SEPARATOR;
            if (strpos($realPath, $allowedDirWithSep) !== 0 && $realPath !== $allowedDir) {
                return false;
            }
        }
        include_once $realPath;
        return true;
    }
}
