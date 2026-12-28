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
 * EntitySchema — the field map that lets a modern entity wear a XoopsObject
 * skin (strangler-fig bridge, Pillar B).
 *
 * Declares, once per entity:
 *  - which XoopsObject vars exist and their XOBJ_DTYPE_* types,
 *  - which var is the primary key,
 *  - how a row array becomes an entity (toEntity) and back (toRow).
 *
 * XBO-style entities satisfy toEntity/toRow with their existing
 * fromArray()/toArray() pair:
 *
 *     $schema = new EntitySchema(
 *         keyName: 'id',
 *         fields: ['id' => XOBJ_DTYPE_INT, 'title' => XOBJ_DTYPE_TXTBOX, ...],
 *         toEntity: Article::fromArray(...),
 *         toRow: fn(Article $a) => $a->toArray(),
 *     );
 *
 * @tier extended
 */
final readonly class EntitySchema
{
    /**
     * @param string             $keyName  Primary-key var name (must be in $fields)
     * @param array<string, int> $fields   varName => XOBJ_DTYPE_* constant
     * @param \Closure(array): object $toEntity
     * @param \Closure(object): array $toRow
     */
    public function __construct(
        public string $keyName,
        public array $fields,
        public \Closure $toEntity,
        public \Closure $toRow,
    ) {
        if (!array_key_exists($keyName, $fields)) {
            throw new \InvalidArgumentException(sprintf(
                'EntitySchema key "%s" is not declared in the field map.',
                $keyName,
            ));
        }
    }

    /** @return list<string> */
    public function fieldNames(): array
    {
        return array_keys($this->fields);
    }

    public function keyOf(object $entity): int
    {
        $row = ($this->toRow)($entity);
        return (int) ($row[$this->keyName] ?? 0);
    }
}
