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

namespace Xmf\Bridge;

/**
 * XoopsObjectAdapter — presents a modern entity through a XoopsObject-shaped
 * surface (strangler-fig bridge, Pillar B).
 *
 * Legacy templates, blocks, and modules keep calling getVar()/setVar();
 * the adapter maps those vars through the EntitySchema. Edits made via
 * setVar() flow back into a fresh entity via entity() — the schema's
 * toEntity factory rebuilds it from the current var values, so the modern
 * side never sees a half-mutated aggregate.
 *
 * @tier extended
 */
class XoopsObjectAdapter extends \XoopsObject
{
    private EntitySchema $schema;

    public function __construct(object $entity, EntitySchema $schema)
    {
        $this->schema = $schema;

        foreach ($schema->fields as $var => $dtype) {
            $this->initVar($var, $dtype, null);
        }

        $this->assignVars(($schema->toRow)($entity));

        if ($schema->keyOf($entity) > 0) {
            $this->unsetNew();
        } else {
            $this->setNew();
        }
    }

    /**
     * Rebuild the modern entity from the CURRENT var values — including any
     * legacy-side setVar() edits since construction.
     */
    public function entity(): object
    {
        $row = [];
        foreach ($this->schema->fieldNames() as $var) {
            $row[$var] = $this->getVar($var, 'n');
        }

        return ($this->schema->toEntity)($row);
    }

    public function schema(): EntitySchema
    {
        return $this->schema;
    }
}
