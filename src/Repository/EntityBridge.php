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

namespace Xmf\Repository;

/**
 * EntityBridge — backward-compatible getVar()/setVar() for plain entities.
 *
 * Provides the same API surface as XoopsObject for templates, FormBinder,
 * VersionManager, AuditLogger, and any code that calls getVar()/setVar().
 *
 * Format modes for getVar():
 *   'n' = raw value (default)
 *   's' = htmlspecialchars for display
 *   'e' = htmlspecialchars for form field values
 *
 * @tier extended
 */
trait EntityBridge
{
    /**
     * Get a column value by column name with optional formatting.
     *
     * @param string $key    Column name (e.g., 'title', 'category_id')
     * @param string $format 'n' = raw, 's' = display-safe, 'e' = form-safe
     */
    public function getVar($key, $format = 'n'): mixed
    {
        $meta = EntityMetadata::for(static::class);
        $value = $meta->getColumnValue($this, $key);
        if ($value === null) {
            return null;
        }

        return match ($format) {
            's', 'e' => is_string($value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $value,
            default => $value,
        };
    }

    /**
     * Set a column value by column name.
     *
     * @param string $key     Column name
     * @param mixed  $value   The value to set
     * @param bool   $not_gpc Ignored — kept for XoopsObject signature compat
     */
    public function setVar($key, $value, $not_gpc = false): void
    {
        $meta = EntityMetadata::for(static::class);
        $meta->setColumnValue($this, $key, $value);
    }

    /**
     * Check whether this entity is new (not yet persisted).
     * Convention: primary key = 0 means new.
     */
    public function isNew(): bool
    {
        $meta = EntityMetadata::for(static::class);
        $pkValue = $meta->getColumnValue($this, $meta->getPrimaryKeyColumn());
        return $pkValue === 0 || $pkValue === null;
    }

    /**
     * Get all column values as column_name => value map.
     *
     * @return array<string, mixed>
     */
    public function getVars(): array
    {
        $meta = EntityMetadata::for(static::class);
        return $meta->extractRow($this);
    }

    /**
     * Alias for getVars() — backward compat with XoopsObject.
     *
     * @return array<string, mixed>
     */
    public function cleanVars(): array
    {
        return $this->getVars();
    }
}
