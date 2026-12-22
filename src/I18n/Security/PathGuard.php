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

namespace Xmf\I18n\Security;

use Xmf\I18n\Locale\LocaleTag;

/**
 * Fail-closed filesystem path validation for the Xmf\I18n engine.
 *
 * Every read path is resolved against an allow-listed root and rejected if it
 * escapes that root (realpath containment), uses an unexpected extension, or
 * contains traversal/NUL bytes. Component validators are fail-closed: they
 * never silently rewrite an unsafe value (e.g. collapsing '../evil' to
 * 'evil') — an invalid component is always rejected via PathException.
 *
 * @category  Xmf\I18n\Security\PathGuard
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PathGuard
{
    /**
     * Resolve a child path and assert it lives inside $root.
     *
     * @param string $root     an existing directory (the boundary, trusted); rejected if empty.
     *                         realpath() resolves it, so it may hold ".." segments
     * @param string $relative untrusted relative path
     *
     * @return string the absolute, contained path
     *
     * @throws PathException on traversal, NUL bytes, a Windows device name or a component that ends
     *                       in a dot or space, or escape outside $root
     */
    public static function resolve(string $root, string $relative): string
    {
        self::assertNoNulOrStream($root);
        self::assertPathSyntax($relative);
        if (self::isAbsoluteOrUnc($relative)) {
            throw new PathException("Relative path must not be absolute or UNC: {$relative}");
        }

        $realRoot = $root === '' ? false : realpath($root);
        if ($realRoot === false || !is_dir($realRoot)) {
            throw new PathException("Boundary root is not a directory: {$root}");
        }
        $base = rtrim(str_replace('\\', '/', $realRoot), '/');
        $candidate = $base . '/' . self::canonicalize($relative);
        $target = realpath($candidate);
        if ($target === false) {
            $parent = realpath(dirname($candidate));
            if ($parent === false || !is_dir($parent) || is_link($candidate)) {
                throw new PathException("Path has no real target or parent: {$relative}");
            }
            $target = rtrim($parent, '/\\') . '/' . basename($candidate);
        }
        $target = str_replace('\\', '/', $target);
        $cmpRoot = DIRECTORY_SEPARATOR === '\\' ? strtolower($base) : $base;
        $cmpPath = DIRECTORY_SEPARATOR === '\\' ? strtolower($target) : $target;
        if ($cmpPath !== $cmpRoot && !str_starts_with($cmpPath, $cmpRoot . '/')) {
            throw new PathException("Path escapes boundary: {$relative}");
        }
        return $target;
    }

    /** True when $relative is a drive-letter/UNC/rooted absolute path rather than a relative one. */
    private static function isAbsoluteOrUnc(string $relative): bool
    {
        if (str_starts_with($relative, '/') || str_starts_with($relative, '\\')) {
            return true;
        }

        return 1 === preg_match('#^[A-Za-z]:[/\\\\]#', $relative);
    }

    private static function assertPathSyntax(string $path): void
    {
        self::assertNoNulOrStream($path);
        $segments = explode('/', str_replace('\\', '/', $path));
        if (in_array('..', $segments, true)) {
            throw new PathException('Path contains a NUL byte, stream marker or parent segment.');
        }
        // Names alone, before any file system call: Windows opens a device for "CON" or "nul.php"
        // in any folder, and drops a trailing dot or space ("lang." is "lang").
        foreach ($segments as $segment) {
            if ($segment !== '' && $segment !== '.' && self::isUnsafeName($segment)) {
                throw new PathException("Path names a device or ends a component in a dot or space: {$path}");
            }
        }
    }

    private static function assertNoNulOrStream(string $path): void
    {
        if (str_contains($path, "\0") || str_contains(str_replace('\\', '/', $path), '://')) {
            throw new PathException('Path contains a NUL byte, stream marker or parent segment.');
        }
    }

    /**
     * Normalize separators and current-directory segments without accessing the filesystem.
     *
     * @param string $path a path, relative or absolute
     *
     * @return string the path with "/" separators and no empty or "." segments
     *
     * @throws PathException on a NUL byte, a stream marker, a ".." segment, a Windows device name
     *                       or a component that ends in a dot or space
     */
    public static function canonicalize(string $path): string
    {
        self::assertPathSyntax($path);
        $path   = str_replace('\\', '/', $path);
        $isAbs  = str_starts_with($path, '/') || 1 === preg_match('#^[A-Za-z]:/#', $path);
        $prefix = '';
        if (1 === preg_match('#^([A-Za-z]:)/#', $path, $m)) {
            $prefix = $m[1];
            $path   = substr($path, strlen($prefix));
        }

        $out = [];
        foreach (explode('/', $path) as $seg) {
            if ('' === $seg || '.' === $seg) {
                continue;
            }
            $out[] = $seg;
        }

        $result = implode('/', $out);

        return $prefix . ($isAbs ? '/' . $result : $result);
    }

    /**
     * Assert a path has one of the allowed extensions (lower-cased, no dot).
     *
     * @param string       $path    the path to check
     * @param list<string> $allowed the allowed extensions
     *
     * @return void
     *
     * @throws PathException on another extension, a NUL byte, a stream marker, a ".." segment, a
     *                       Windows device name or a component that ends in a dot or space
     */
    public static function assertExtension(string $path, array $allowed = ['php']): void
    {
        self::assertPathSyntax($path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new PathException("Disallowed file extension '.{$ext}' for {$path}");
        }
    }

    /**
     * Windows reserved device names, case-insensitive, with or without an extension; Windows also
     * reserves COM and LPT with 0 and with the superscript digits ¹ ² ³ (compared as UTF-8).
     */
    private const DEVICE_NAMES = [
        'CON', 'PRN', 'AUX', 'NUL',
        'COM0', 'COM1', 'COM2', 'COM3', 'COM4', 'COM5', 'COM6', 'COM7', 'COM8', 'COM9', 'COM¹', 'COM²', 'COM³',
        'LPT0', 'LPT1', 'LPT2', 'LPT3', 'LPT4', 'LPT5', 'LPT6', 'LPT7', 'LPT8', 'LPT9', 'LPT¹', 'LPT²', 'LPT³',
    ];

    /**
     * Shared predicate consulted by every component validator (throwing and
     * non-throwing alike): true when $value is unsafe for Windows-specific
     * reasons a plain character-class regex would miss — a trailing '.' or
     * space (both silently stripped by Windows when resolving a path), or a
     * reserved device name (e.g. "CON", "CON.php").
     */
    private static function isUnsafeName(string $value): bool
    {
        if (str_ends_with($value, '.') || str_ends_with($value, ' ')) {
            return true;
        }

        $base = $value;
        $dot  = strpos($base, '.');
        if (false !== $dot) {
            $base = substr($base, 0, $dot);
        }

        return in_array(strtoupper($base), self::DEVICE_NAMES, true);
    }

    /**
     * Validate a module/pack dirname component. Fail-closed: never rewrites.
     *
     * @param string $value the dirname
     *
     * @return string the dirname, unchanged
     *
     * @throws PathException when it is not a safe dirname
     */
    public static function dirname(string $value): string
    {
        // \z, not $: "$" also matches before a trailing newline.
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,49}\z/', $value) || self::isUnsafeName($value)) {
            throw new PathException("Invalid dirname component: {$value}");
        }

        return $value;
    }

    /**
     * Validate a translation-domain component. Fail-closed: never rewrites.
     *
     * @param string $value the domain
     *
     * @return string the domain, unchanged
     *
     * @throws PathException when it is not a safe domain
     */
    public static function domain(string $value): string
    {
        if (1 !== preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $value) || self::isUnsafeName($value)) {
            throw new PathException("Invalid domain component: {$value}");
        }

        return $value;
    }

    /**
     * Resolve a path that may not exist yet, including its parent folders.
     *
     * resolve() needs an existing parent folder. A writer that creates the folders itself
     * uses this method: the existing part of the path is resolved by resolve(), with the same
     * checks, and the missing part is appended to it.
     *
     * @param string $root     an existing directory (the boundary, trusted)
     * @param string $relative untrusted relative path
     *
     * @return string the absolute, contained path
     *
     * @throws PathException as resolve(), and when a file is in the place of a folder
     */
    public static function resolveTarget(string $root, string $relative): string
    {
        self::assertNoNulOrStream($root);
        self::assertPathSyntax($relative);
        if (self::isAbsoluteOrUnc($relative)) {
            throw new PathException("Relative path must not be absolute or UNC: {$relative}");
        }

        $segments = array_filter(explode('/', self::canonicalize($relative)), static fn (string $name): bool => $name !== '');
        $base     = rtrim(self::resolve($root, ''), '/');
        $missing  = [];
        while ($segments !== []) {
            $candidate = $base . '/' . implode('/', $segments);
            // A dangling link counts as existing, so resolve() refuses it.
            if (file_exists($candidate) || is_link($candidate)) {
                break;
            }
            array_unshift($missing, (string) array_pop($segments));
        }

        $existing = self::resolve($root, implode('/', $segments));
        if ($missing === []) {
            return $existing;
        }
        if (!is_dir($existing)) {
            throw new PathException("Path has a file in the place of a folder: {$relative}");
        }

        return rtrim($existing, '/') . '/' . implode('/', $missing);
    }

    /**
     * Validate a locale tag component, delegating canonical-form checking to
     * {@see LocaleTag::assertCanonical()}. Fail-closed: never rewrites.
     *
     * @throws PathException
     */
    public static function locale(string $value): string
    {
        return LocaleTag::assertCanonical($value);
    }

    /**
     * Non-throwing probe: is $value a safe, single, flat path component?
     *
     * The exact non-throwing twin of the throwing validators above: rejects
     * '', NUL bytes, path separators, '.', '..', a trailing '.'/space, a
     * reserved Windows device name, and anything not matching a conservative
     * safe-component shape. Never rewrites the value.
     *
     * @param string $value the component
     *
     * @return bool true when it is safe
     */
    public static function isSafeComponent(string $value): bool
    {
        if ('' === $value || str_contains($value, "\0")) {
            return false;
        }
        if (str_contains($value, '/') || str_contains($value, '\\')) {
            return false;
        }
        if ('.' === $value || '..' === $value) {
            return false;
        }
        if (self::isUnsafeName($value)) {
            return false;
        }

        return 1 === preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\z/', $value);
    }
}
