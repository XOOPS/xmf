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
 * Immutable value object representing stored media metadata.
 *
 * Corresponds to a row in the xmf_media table. Returned by
 * MediaManager::upload() and MediaManager::get().
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class MediaItem implements \JsonSerializable
{
    /**
     * @param int    $id           Row ID from xmf_media (0 = unsaved)
     * @param string $filename     Stored filename (sanitized/unique)
     * @param string $originalName Original upload filename
     * @param string $mimeType     MIME type (e.g., 'image/jpeg')
     * @param int    $size         File size in bytes
     * @param int    $width        Image width (0 for non-images)
     * @param int    $height       Image height (0 for non-images)
     * @param string $disk         Storage adapter name (e.g., 'local')
     * @param string $path         Relative path within storage
     * @param int    $createdBy    User ID who uploaded
     * @param int    $createdAt    Unix timestamp of upload
     */
    public function __construct(
        public int $id,
        public string $filename,
        public string $originalName,
        public string $mimeType,
        public int $size,
        public int $width,
        public int $height,
        public string $disk,
        public string $path,
        public int $createdBy,
        public int $createdAt,
    ) {
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mimeType, 'image/');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'originalName' => $this->originalName,
            'mimeType' => $this->mimeType,
            'size' => $this->size,
            'width' => $this->width,
            'height' => $this->height,
            'disk' => $this->disk,
            'path' => $this->path,
            'createdBy' => $this->createdBy,
            'createdAt' => $this->createdAt,
        ];
    }
}
