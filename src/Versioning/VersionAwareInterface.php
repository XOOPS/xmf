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

namespace Xmf\Versioning;

/**
 * Contract for entities that support content versioning.
 *
 * Implement this interface on XoopsObject subclasses, which already provide
 * getVar() and setVar(). VersionManager uses them to capture and restore
 * raw values (format 'n').
 *
 * @tier     infrastructure
 * @requires PHP 8.2+
 */
interface VersionAwareInterface
{
    /**
     * Return the list of field names whose values should be captured in a version snapshot.
     *
     * Typically all domain fields excluding version metadata fields
     * (version_id, version_parent_id, version_label).
     *
     * @return string[]
     */
    public function getVersionableFields(): array;

    /**
     * Return a string identifying the entity type (e.g. class name or table name).
     */
    public function getEntityType(): string;

    /**
     * Return the entity's primary key value.
     */
    public function getEntityId(): int;

    /**
     * Get a field value by name (provided by XoopsObject).
     *
     * @param string      $key    Field/column name
     * @param string|null $format 'n' = raw, 's' = display, 'e' = form; null = the default of the entity
     *
     * @return mixed
     */
    public function getVar($key, ?string $format = null);

    /**
     * Set a field value by name (provided by XoopsObject).
     *
     * @param string $key     Field/column name
     * @param mixed  $value   The value to set
     * @param bool   $not_gpc GPC flag (XoopsObject compat)
     *
     * @return void
     */
    public function setVar($key, $value, $not_gpc = false);
}
