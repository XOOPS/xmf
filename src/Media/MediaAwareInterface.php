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
 * Contract for Data Objects that have an attached media reference.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
interface MediaAwareInterface
{
    /**
     * Return the media item ID attached to this entity (0 if none).
     */
    public function getMediaId(): int;

    /**
     * Set the media item ID on this entity.
     */
    public function setMediaId(int $mediaId): void;
}
