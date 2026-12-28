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
 * Adds a media_id field to a XoopsObject for referencing stored media.
 *
 * Call initMediaField() in the constructor after other initVar() calls.
 *
 * Usage:
 *   class Article extends \XoopsObject implements MediaAwareInterface
 *   {
 *       use MediaTrait;
 *
 *       public function __construct()
 *       {
 *           $this->initVar('articleid', XOBJ_DTYPE_INT, 0);
 *           $this->initMediaField();
 *       }
 *   }
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
trait MediaTrait
{
    /**
     * Register the media_id field on the Data Object.
     */
    public function initMediaField(): void
    {
        $this->initVar('media_id', XOBJ_DTYPE_INT, 0);
    }

    public function getMediaId(): int
    {
        return (int) $this->getVar('media_id');
    }

    /**
     * Set the attached media ID (does NOT persist — call Handler/Repository to save).
     */
    public function setMediaId(int $mediaId): void
    {
        $this->setVar('media_id', $mediaId);
    }
}
