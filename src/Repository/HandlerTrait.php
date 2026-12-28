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
 * Lifecycle event hooks for XoopsPersistableObjectHandler.
 *
 * Provides 8 hook points around insert() and delete():
 *
 * INSERT: beforeSave → beforeInsert → parent::insert() → afterInsert → afterSave($entity, true)
 * UPDATE: beforeSave → beforeUpdate → parent::insert() → afterUpdate → afterSave($entity, false)
 * DELETE: beforeDelete → parent::delete() → afterDelete
 *
 * $isNew is captured BEFORE parent::insert() because parent calls unsetNew().
 *
 * @tier     core
 * @source   SmartObject
 * @requires PHP 8.3+ (typed constants, #[\Override])
 */
trait HandlerTrait
{
    /**
     * Override insert() to wrap parent with lifecycle hooks.
     *
     * Signature matches XoopsPersistableObjectHandler::insert() exactly.
     * Do NOT add type hints — parent has none.
     *
     * @param \XoopsObject $object
     * @param bool         $force
     * @return bool
     */
    public function insert($object, $force = false)
    {
        // Capture before parent::insert() clears the flag via unsetNew()
        $isNew = method_exists($object, 'isNew') && $object->isNew();

        if (!$this->beforeSave($object)) {
            return false;
        }

        if ($isNew) {
            if (!$this->beforeInsert($object)) {
                return false;
            }
        } else {
            if (!$this->beforeUpdate($object)) {
                return false;
            }
        }

        $result = parent::insert($object, $force);

        if ($result) {
            if ($isNew) {
                $this->afterInsert($object);
            } else {
                $this->afterUpdate($object);
            }
            $this->afterSave($object, $isNew);
        }

        return $result;
    }

    /**
     * Override delete() to wrap parent with lifecycle hooks.
     *
     * @param \XoopsObject $object
     * @param bool         $force
     * @return bool
     */
    public function delete($object, $force = false)
    {
        if (!$this->beforeDelete($object)) {
            return false;
        }

        $result = parent::delete($object, $force);

        if ($result) {
            $this->afterDelete($object);
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // Generic hooks (fire on both insert and update)
    // ------------------------------------------------------------------

    protected function beforeSave(object $entity): bool
    {
        return true;
    }

    protected function afterSave(object $entity, bool $isNew = false): void
    {
    }

    // ------------------------------------------------------------------
    // Insert-specific hooks (new entities only)
    // ------------------------------------------------------------------

    protected function beforeInsert(object $entity): bool
    {
        return true;
    }

    protected function afterInsert(object $entity): void
    {
    }

    // ------------------------------------------------------------------
    // Update-specific hooks (existing entities only)
    // ------------------------------------------------------------------

    protected function beforeUpdate(object $entity): bool
    {
        return true;
    }

    protected function afterUpdate(object $entity): void
    {
    }

    // ------------------------------------------------------------------
    // Delete hooks
    // ------------------------------------------------------------------

    protected function beforeDelete(object $entity): bool
    {
        return true;
    }

    protected function afterDelete(object $entity): void
    {
    }
}
