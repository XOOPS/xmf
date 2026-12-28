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
 * Value object defining a named image size derivative.
 *
 * Modules register these with ImageSizeRegistry to declare the
 * dimensions they need. MediaManager generates derivatives on demand.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class ImageSizeConfig
{
    /**
     * @param string      $name    Unique size name (e.g., 'article_card', 'hero_banner')
     * @param int         $width   Target width in pixels
     * @param int|null    $height  Target height in pixels (null = proportional to width)
     * @param string      $mode    Resize mode: 'fit' (maintain aspect ratio) or 'crop' (exact dimensions)
     * @param int|null    $quality Output quality (null = driver default). JPEG: 0-100, PNG: 0-9, WebP: 0-100
     * @param string|null $format  Output format (null = same as source). E.g., 'webp', 'avif', 'jpeg'
     */
    public function __construct(public string $name, public int $width, public ?int $height = null, public string $mode = 'fit', public ?int $quality = null, public ?string $format = null,)
    {
        if ($this->name === '') {
            throw new \InvalidArgumentException('Image size name must not be empty');
        }
        if ($this->width < 1) {
            throw new \InvalidArgumentException('Image size width must be at least 1');
        }
        if ($this->height !== null && $this->height < 1) {
            throw new \InvalidArgumentException('Image size height must be at least 1 or null');
        }
        if ($this->mode !== 'fit' && $this->mode !== 'crop') {
            throw new \InvalidArgumentException("Image size mode must be 'fit' or 'crop', got '{$this->mode}'");
        }
    }
}
