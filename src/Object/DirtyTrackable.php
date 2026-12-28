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

namespace Xmf\Object;

/**
 * Interface for entities that track field-level changes since hydration.
 *
 * Implemented by entities using ChangeTrackingTrait. Replaces duck-typing
 * (method_exists) in Repository::save() with a proper instanceof check.
 *
 * DirtyTrackable is a per-entity state concern (Core tier), NOT a Unit of Work
 * pattern — see Constitution IV.
 *
 * @tier core
 */
interface DirtyTrackable
{
    /**
     * Return the list of field names that have changed since last baseline.
     *
     * @return string[]
     */
    public function getChangedFields(): array;

    /**
     * Whether any field has changed since last baseline.
     */
    public function isDirty(): bool;
}
