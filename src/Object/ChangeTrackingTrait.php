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
 * Tracks which fields changed since last load/save.
 * Enables partial UPDATEs, audit diffs, and optimistic locking.
 *
 * @tier     core
 * @source   XoopsCube (assignVar/setVar dual-state)
 * @requires PHP 8.1+
 */
trait ChangeTrackingTrait
{
    private array $changedFields = [];
    private array $originalValues = [];

    public function loadVar(string $key, mixed $value): void
    {
        $this->originalValues[$key] = $value;
        parent::setVar($key, $value);
    }

    /**
     * @param string $key
     * @param mixed  $value
     * @param bool   $not_gpc
     */
    public function setVar($key, $value, $not_gpc = false): void
    {
        if (!array_key_exists($key, $this->originalValues)) {
            $this->originalValues[$key] = $this->getVar($key);
        }
        $this->changedFields[(string) $key] = true;
        parent::setVar($key, $value, $not_gpc);
    }

    /** @return string[] */
    public function getChangedFields(): array
    {
        return array_keys($this->changedFields);
    }

    public function isDirty(): bool
    {
        return $this->changedFields !== [];
    }

    public function getOriginalValue(string $key): mixed
    {
        return $this->originalValues[$key] ?? null;
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    public function getDiff(): array
    {
        $diff = [];
        foreach ($this->changedFields as $field => $_) {
            $diff[$field] = [
                'old' => $this->originalValues[$field] ?? null,
                'new' => $this->getVar($field),
            ];
        }
        return $diff;
    }

    public function resetChangeTracking(): void
    {
        $this->changedFields = [];
        $this->originalValues = [];
    }
}
