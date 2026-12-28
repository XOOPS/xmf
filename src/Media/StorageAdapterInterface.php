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
 * Contract for media storage backends.
 *
 * LocalStorageAdapter is the default implementation.
 * The interface is designed to be S3-compatible: put() accepts
 * string content or a stream resource.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
interface StorageAdapterInterface
{
    /**
     * Store content at the given path.
     *
     * @param string          $path    Relative path within storage
     * @param string|resource $content File content as string or stream resource
     */
    public function put(string $path, mixed $content): bool;

    /**
     * Retrieve file content.
     */
    public function get(string $path): ?string;

    /**
     * Delete a file from storage.
     */
    public function delete(string $path): bool;

    /**
     * Check if a file exists.
     */
    public function exists(string $path): bool;

    /**
     * Get the public URL for a stored file.
     */
    public function url(string $path): string;

    /**
     * Get the absolute filesystem path for a stored file.
     */
    public function path(string $path): string;

    /**
     * Get the file size in bytes, or null if file does not exist.
     */
    public function size(string $path): ?int;
}
