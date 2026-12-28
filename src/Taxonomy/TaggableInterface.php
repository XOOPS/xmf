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

namespace Xmf\Taxonomy;

/**
 * Entity contract for objects that can be tagged/classified.
 *
 * Method names prefixed with getTaggable* to avoid collision with
 * VersionAwareInterface (getEntity*) and AuditableInterface (getAudit*).
 *
 * @tier     infrastructure
 */
interface TaggableInterface
{
    /**
     * Return the entity type string for taxonomy assignments.
     *
     * Convention: '{module}_{entity}', e.g. 'xmfblog_post', 'news_article'.
     */
    public function getTaggableEntityType(): string;

    /**
     * Return the entity's primary key value.
     */
    public function getTaggableEntityId(): int;
}
