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
 * Interface for entities that can be reconstituted from a database row.
 *
 * Constitution III: Hydration reconstitutes historical truth — it NEVER corrects it.
 * fromRow() MUST NOT throw, MUST NOT validate, MUST NOT correct data.
 * If stored data is invalid by today's rules, fromRow() must still succeed.
 *
 * Data corrections belong in explicit DataMigration classes with audit trails.
 *
 * @tier extended
 */
interface HydratableEntity
{
    /**
     * Reconstitute an entity from a raw database row.
     *
     * MUST NOT throw on invalid data.
     * MUST NOT validate business rules.
     * MUST NOT correct stored values.
     *
     * @param array<string, mixed> $row Raw database row (column => value)
     */
    public static function fromRow(array $row): static;

    /**
     * Reset change tracking to establish a clean baseline after hydration.
     *
     * Called by XmfHydrator immediately after fromRow() so the entity starts
     * with zero dirty fields. Typically delegates to resetChangeTracking().
     */
    public function initializeTrackingBaseline(): void;
}
