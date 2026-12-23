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

namespace Xmf\I18n\Loader;

use Xmf\I18n\Locale\LocaleTag;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * Reads {@code {root}/locale/{locale}/manifest.json} — same PathGuard
 * boundary/shape guards as {@see FilesystemLoader}; any failure (invalid
 * component, missing file, bad JSON) resolves to [] / null, never throws.
 *
 * @category  Xmf\I18n\Loader\ManifestReader
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ManifestReader
{
    private const MAX_BYTES = 262144;

    /** @var array<string,array<string,mixed>> read once per reader, also when there is none */
    private array $manifests = [];

    public function __construct(
        private readonly string $coreRoot,
        private readonly string $modulesRoot,
    ) {
    }

    /**
     * The pack-declared fallback locale, or null when absent/invalid/self-referential.
     */
    public function fallbackLocale(string $dirname, string $locale): ?string
    {
        $manifest = $this->manifest($dirname, $locale);
        $declared = $manifest['fallback_locale'] ?? null;
        if (!is_string($declared)) {
            return null;
        }

        $normalized = LocaleTag::normalize($declared);
        if (null === $normalized) {
            return null;
        }

        $selfTag = LocaleTag::normalize($locale);
        if (null !== $selfTag && $normalized === $selfTag) {
            return null;
        }

        return $normalized;
    }

    /** @return array<string,mixed> */
    public function manifest(string $dirname, string $locale): array
    {
        return $this->manifests[$dirname . '|' . $locale] ??= $this->read($dirname, $locale);
    }

    /** @return array<string,mixed> */
    private function read(string $dirname, string $locale): array
    {
        $path = $this->candidatePath($dirname, $locale);
        if (null === $path || !is_file($path) || (int) @filesize($path) > self::MAX_BYTES) {
            return [];
        }

        $raw = @file_get_contents($path);
        if (false === $raw) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function candidatePath(string $dirname, string $locale): ?string
    {
        try {
            $locale = PathGuard::locale($locale);

            if ('' !== $dirname) {
                $dirname  = PathGuard::dirname($dirname);
                $root     = $this->modulesRoot;
                $relative = $dirname . '/locale/' . $locale . '/manifest.json';
            } else {
                $root     = $this->coreRoot;
                $relative = 'locale/' . $locale . '/manifest.json';
            }

            $path = PathGuard::resolve($root, $relative);
            PathGuard::assertExtension($path, ['json']);

            return $path;
        } catch (PathException) {
            return null;
        }
    }
}
