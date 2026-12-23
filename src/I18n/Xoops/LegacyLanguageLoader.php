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

namespace Xmf\I18n\Xoops;

use Xmf\I18n\Catalog\LegacyLoaderInterface;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * XOOPS binding: ensures a legacy `language/{folder}/{file}.php` define()
 * file has been loaded, via the classic xoops_loadLanguage() global function
 * (or the Xmf\Language fallback), so its constants become available to
 * {@see \Xmf\I18n\Catalog\ConstantTier}.
 *
 * ONLY file in the Xmf\I18n tree permitted to reference xoops_*() globals —
 * the engine tree (Security/Locale/Format/Parser/Loader/Catalog/Writer plus
 * Translation/LocaleContext) is deliberately XOOPS-unaware; see
 * Engine/EnginePurityTest.
 *
 * @category  Xmf\I18n\Xoops\LegacyLanguageLoader
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class LegacyLanguageLoader implements LegacyLoaderInterface
{
    /** @var array<string,bool> "{dirname}|{file}|{folder}" => loaded */
    private array $loaded = [];

    /**
     * Load a legacy language file at most once per (dirname, legacyFile,
     * legacyFolder) key for the lifetime of this loader instance. Never
     * throws; any validation or loading failure resolves to false, and the
     * key is still marked loaded so a broken load is never retried.
     */
    public function ensureLoaded(string $dirname, string $legacyFile, string $legacyFolder): bool
    {
        $key = $dirname . '|' . $legacyFile . '|' . $legacyFolder;

        if (array_key_exists($key, $this->loaded)) {
            return $this->loaded[$key];
        }

        try {
            $safeDirname = ('' === $dirname) ? '' : PathGuard::dirname($dirname);
            $safeFile    = PathGuard::domain($legacyFile);
            if (!PathGuard::isSafeComponent($legacyFolder)) {
                throw new PathException("Invalid legacy folder component: {$legacyFolder}");
            }
            $safeFolder = $legacyFolder;
        } catch (PathException) {
            $this->loaded[$key] = false;

            return false;
        }

        $result = false;
        try {
            $result = function_exists('xoops_loadLanguage')
                ? (bool) @\xoops_loadLanguage($safeFile, $safeDirname, $safeFolder)
                : (class_exists(\Xmf\Language::class) ? \Xmf\Language::load($safeFile, $safeDirname, $safeFolder) : false);
        } catch (\Throwable) {
            $result = false;
        }

        $this->loaded[$key] = $result;

        return $result;
    }

    /** @return list<string> every "{dirname}|{file}|{folder}" key marked loaded (attempted), regardless of outcome */
    public function loadedKeys(): array
    {
        return array_keys($this->loaded);
    }
}
