<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Media;

/**
 * Filesystem-backed storage adapter.
 *
 * Files are stored under {basePath}/{path}. Subdirectories are
 * created automatically. In production, basePath is typically
 * XOOPS_UPLOAD_PATH and baseUrl is XOOPS_UPLOAD_URL.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
class LocalStorageAdapter implements StorageAdapterInterface
{
    public function __construct(
        private readonly string $basePath,
        private readonly string $baseUrl,
    ) {
    }

    public function put(string $path, mixed $content): bool
    {
        $fullPath = $this->path($path);
        $dir = dirname($fullPath);

        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return false;
        }

        if (is_resource($content)) {
            $str = stream_get_contents($content);
            if ($str === false) {
                return false;
            }
            return file_put_contents($fullPath, $str) !== false;
        }

        /** @var string $content */
        return file_put_contents($fullPath, $content) !== false;
    }

    public function get(string $path): ?string
    {
        $fullPath = $this->path($path);
        if (!file_exists($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);

        return $content !== false ? $content : null;
    }

    public function delete(string $path): bool
    {
        $fullPath = $this->path($path);
        if (!file_exists($fullPath)) {
            return false;
        }

        return unlink($fullPath);
    }

    public function exists(string $path): bool
    {
        return file_exists($this->path($path));
    }

    public function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    public function path(string $path): string
    {
        return rtrim($this->basePath, '/\\') . DIRECTORY_SEPARATOR
             . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), '/\\');
    }

    public function size(string $path): ?int
    {
        $fullPath = $this->path($path);
        if (!file_exists($fullPath)) {
            return null;
        }

        $size = filesize($fullPath);

        return $size !== false ? $size : null;
    }
}
