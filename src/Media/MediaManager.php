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

use Xmf\Cache\CacheManager;
use Xmf\Event\EventBus;
use Xmf\Media\Event\DerivativeGenerated;
use Xmf\Media\Event\MediaDeleted;
use Xmf\Media\Event\MediaUploaded;
use Xmf\Media\Event\ThumbnailGenerated;

/**
 * Central service for media file management.
 *
 * Orchestrates storage, image transformation, thumbnail caching,
 * and metadata persistence. Modules get upload/resize/thumbnail/delete
 * for free by injecting this service.
 *
 * Usage:
 *   $mm = new MediaManager($db, $storage, $transformer, $eventBus, $cache);
 *   $item = $mm->upload('/tmp/upload123', 'photo.jpg', 'image/jpeg', $uid);
 *   $thumbUrl = $mm->getThumbnailUrl($item, 150, 150);
 *   $mm->delete($item->id);
 *
 * @tier     infrastructure
 * @requires XoopsDatabase, StorageAdapterInterface
 */
class MediaManager
{
    private const TABLE = 'xmf_media';

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly StorageAdapterInterface $storage,
        private readonly ?ImageTransformer $transformer = null,
        private readonly ?EventBus $eventBus = null,
        private readonly ?CacheManager $cache = null,
        private readonly ?ImageSizeRegistry $sizeRegistry = null,
    ) {
    }

    /**
     * Store a file and persist its metadata.
     *
     * @param string $sourcePath   Absolute path to the source file
     * @param string $originalName Original filename from the user
     * @param string $mimeType     MIME type of the file
     * @param int    $createdBy    User ID performing the upload
     * @param string $subDir       Optional subdirectory within storage (e.g., 'articles')
     */
    public function upload(
        string $sourcePath,
        string $originalName,
        string $mimeType,
        int $createdBy = 0,
        string $subDir = '',
    ): MediaItem {
        $content = @file_get_contents($sourcePath);
        if ($content === false) {
            throw new \RuntimeException("Cannot read source file: {$sourcePath}");
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $filename = bin2hex(random_bytes(16)) . ($ext !== '' ? '.' . $ext : '');
        $path = ($subDir !== '' ? trim($subDir, '/') . '/' : '') . $filename;

        if (!$this->storage->put($path, $content)) {
            throw new \RuntimeException("Failed to store file: {$path}");
        }

        $size = strlen($content);
        $width = 0;
        $height = 0;

        if (str_starts_with($mimeType, 'image/') && $this->transformer !== null && $this->transformer->isAvailable()) {
            $storedPath = $this->storage->path($path);

            // Auto-normalize: fix EXIF orientation and strip metadata
            $normalized = $this->transformer->normalize($storedPath, $storedPath);
            $width = $normalized['width'];
            $height = $normalized['height'];
        }

        $now = time();
        $table = $this->db->prefix(self::TABLE);

        $sql = "INSERT INTO `{$table}` "
             . "(`filename`, `original_name`, `mime_type`, `size`, `width`, `height`, `disk`, `path`, `created_by`, `created_at`) "
             . "VALUES ("
             . $this->db->quote($filename) . ", "
             . $this->db->quote($originalName) . ", "
             . $this->db->quote($mimeType) . ", "
             . $size . ", "
             . $width . ", "
             . $height . ", "
             . $this->db->quote('local') . ", "
             . $this->db->quote($path) . ", "
             . $createdBy . ", "
             . $now . ")";

        $this->db->exec($sql);

        /** @var int $insertId */
        $insertId = $this->db->getInsertId();

        $item = new MediaItem(
            id: $insertId,
            filename: $filename,
            originalName: $originalName,
            mimeType: $mimeType,
            size: $size,
            width: $width,
            height: $height,
            disk: 'local',
            path: $path,
            createdBy: $createdBy,
            createdAt: $now,
        );

        $this->eventBus?->dispatch(new MediaUploaded(
            mediaId: $insertId,
            originalName: $originalName,
            mimeType: $mimeType,
            size: $size,
            createdBy: $createdBy,
        ));

        return $item;
    }

    /**
     * Upload from a $_FILES entry.
     *
     * @param array{tmp_name: string, name: string, type: string, size: int, error: int} $fileEntry
     *        A single entry from the $_FILES superglobal
     * @param int    $createdBy User ID performing the upload
     * @param string $subDir    Optional subdirectory within storage
     */
    public function uploadFromFiles(array $fileEntry, int $createdBy = 0, string $subDir = ''): MediaItem
    {
        if ($fileEntry['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException("Upload error code: {$fileEntry['error']}");
        }

        return $this->upload(
            $fileEntry['tmp_name'],
            $fileEntry['name'],
            $fileEntry['type'],
            $createdBy,
            $subDir,
        );
    }

    /**
     * Retrieve a media item by its row ID.
     */
    public function get(int $id): ?MediaItem
    {
        $cacheKey = "media_{$id}";

        if ($this->cache !== null) {
            /** @var MediaItem|null $cached */
            $cached = $this->cache->get($cacheKey);
            if ($cached instanceof MediaItem) {
                return $cached;
            }
        }

        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` WHERE `id` = {$id}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        $item = $this->rowToMediaItem($row);

        $this->cache?->set($cacheKey, $item, 3600);

        return $item;
    }

    /**
     * Delete a media item: remove file from storage, delete metadata,
     * invalidate cache, and dispatch event.
     */
    public function delete(int $id): bool
    {
        $item = $this->get($id);
        if ($item === null) {
            return false;
        }

        $this->storage->delete($item->path);

        $table = $this->db->prefix(self::TABLE);
        $sql = "DELETE FROM `{$table}` WHERE `id` = {$id}";
        $this->db->exec($sql);

        $this->cache?->delete("media_{$id}");

        $this->eventBus?->dispatch(new MediaDeleted(
            mediaId: $id,
            path: $item->path,
            disk: $item->disk,
        ));

        return true;
    }

    /**
     * Generate (or retrieve cached) a thumbnail for a media item.
     *
     * Returns the relative storage path to the thumbnail file.
     *
     * @throws \RuntimeException if image transformer is not available
     */
    public function thumbnail(MediaItem $item, int $maxWidth, int $maxHeight): string
    {
        if ($this->transformer === null || !$this->transformer->isAvailable()) {
            throw new \RuntimeException('Image transformer is not available for thumbnail generation');
        }

        if (!$item->isImage()) {
            throw new \RuntimeException('Cannot generate thumbnail for non-image media');
        }

        $ext = strtolower(pathinfo($item->filename, PATHINFO_EXTENSION));
        $thumbPath = "thumbs/{$item->id}_{$maxWidth}x{$maxHeight}.{$ext}";

        if ($this->storage->exists($thumbPath)) {
            return $thumbPath;
        }

        $sourcePath = $this->storage->path($item->path);
        $outputPath = $this->storage->path($thumbPath);

        $dims = $this->transformer->resize($sourcePath, $outputPath, $maxWidth, $maxHeight);

        $this->eventBus?->dispatch(new ThumbnailGenerated(
            mediaId: $item->id,
            thumbnailPath: $thumbPath,
            width: $dims['width'],
            height: $dims['height'],
        ));

        return $thumbPath;
    }

    /**
     * Generate (or retrieve cached) a size derivative and return its public URL.
     *
     * Looks up the size name in the registry, generates the derivative if it
     * doesn't already exist, and returns its public URL.
     *
     * @throws \RuntimeException if size is not registered, transformer unavailable, or item is not an image
     */
    public function getDerivativeUrl(MediaItem $item, string $sizeName): string
    {
        $registry = $this->sizeRegistry ?? ImageSizeRegistry::getInstance();
        $config = $registry->get($sizeName);

        if ($config === null) {
            throw new \RuntimeException("Image size '{$sizeName}' is not registered");
        }

        if (!$item->isImage()) {
            throw new \RuntimeException('Cannot generate derivative for non-image media');
        }

        if ($this->transformer === null || !$this->transformer->isAvailable()) {
            throw new \RuntimeException('Image transformer is not available for derivative generation');
        }

        // Determine output extension
        $sourceExt = strtolower(pathinfo($item->filename, PATHINFO_EXTENSION));
        $outputExt = $config->format ?? $sourceExt;

        $derivativePath = "derivatives/{$item->id}_{$sizeName}.{$outputExt}";

        if ($this->storage->exists($derivativePath)) {
            return $this->storage->url($derivativePath);
        }

        $sourcePath = $this->storage->path($item->path);
        $outputPath = $this->storage->path($derivativePath);

        // Resize or crop based on config mode
        $height = $config->height ?? (int) round($config->width * ($item->height / max(1, $item->width)));

        if ($config->mode === 'crop') {
            $dims = $this->transformer->crop($sourcePath, $outputPath, $config->width, $height);
        } else {
            $dims = $this->transformer->resize($sourcePath, $outputPath, $config->width, $height);
        }

        // Convert format if different from source
        if ($config->format !== null && $config->format !== $sourceExt) {
            $this->transformer->convert($outputPath, $outputPath, $config->format, $config->quality ?? -1);
        } elseif ($config->quality !== null) {
            // Re-save with specified quality (same format)
            $this->transformer->convert($outputPath, $outputPath, $outputExt, $config->quality);
        }

        $this->eventBus?->dispatch(new DerivativeGenerated(
            mediaId: $item->id,
            sizeName: $sizeName,
            derivativePath: $derivativePath,
            width: $dims['width'],
            height: $dims['height'],
            format: $config->format,
        ));

        return $this->storage->url($derivativePath);
    }

    /**
     * Get the public URL for a media item.
     */
    public function getUrl(MediaItem $item): string
    {
        return $this->storage->url($item->path);
    }

    /**
     * Get the public URL for a thumbnail of a media item.
     *
     * Generates the thumbnail if it does not already exist.
     *
     * @throws \RuntimeException if transformer is not available or item is not an image
     */
    public function getThumbnailUrl(MediaItem $item, int $maxWidth, int $maxHeight): string
    {
        $thumbPath = $this->thumbnail($item, $maxWidth, $maxHeight);

        return $this->storage->url($thumbPath);
    }

    /**
     * SQL to create the media metadata table.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_' . self::TABLE;
        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `filename` VARCHAR(255) NOT NULL,
                `original_name` VARCHAR(255) NOT NULL,
                `mime_type` VARCHAR(100) NOT NULL,
                `size` INT(11) NOT NULL DEFAULT 0,
                `width` INT(11) NOT NULL DEFAULT 0,
                `height` INT(11) NOT NULL DEFAULT 0,
                `disk` VARCHAR(50) NOT NULL DEFAULT 'local',
                `path` VARCHAR(500) NOT NULL,
                `created_by` INT(11) NOT NULL DEFAULT 0,
                `created_at` INT(11) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            SQL;
    }

    /**
     * Convert a database row to a MediaItem value object.
     *
     * @param array<string, mixed> $row
     */
    private function rowToMediaItem(array $row): MediaItem
    {
        /** @var int|numeric-string $id */
        $id = $row['id'];
        /** @var string $filename */
        $filename = $row['filename'];
        /** @var string $originalName */
        $originalName = $row['original_name'];
        /** @var string $mimeType */
        $mimeType = $row['mime_type'];
        /** @var int|numeric-string $size */
        $size = $row['size'];
        /** @var int|numeric-string $width */
        $width = $row['width'];
        /** @var int|numeric-string $height */
        $height = $row['height'];
        /** @var string $disk */
        $disk = $row['disk'];
        /** @var string $path */
        $path = $row['path'];
        /** @var int|numeric-string $createdBy */
        $createdBy = $row['created_by'];
        /** @var int|numeric-string $createdAt */
        $createdAt = $row['created_at'];

        return new MediaItem(
            id: (int) $id,
            filename: $filename,
            originalName: $originalName,
            mimeType: $mimeType,
            size: (int) $size,
            width: (int) $width,
            height: (int) $height,
            disk: $disk,
            path: $path,
            createdBy: (int) $createdBy,
            createdAt: (int) $createdAt,
        );
    }
}
