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
 * HandlerToRepositoryBridge — a XoopsPersistableObjectHandler whose storage
 * is a modern repository (strangler-fig bridge, Pillar B).
 *
 * The four-stage playbook:
 *   1. WRAP    — module registers this bridge as its handler; every legacy
 *                call site (getObjects, insert, delete, blocks, templates)
 *                keeps working, now serviced by the repository.
 *   2. DUAL    — new code talks to the repository directly while legacy
 *                paths still ride the handler surface.
 *   3. SWITCH  — legacy reads are migrated to the repository/read models.
 *   4. RETIRE  — the bridge is deleted; only the repository remains.
 *
 * No other module has to change at any stage.
 *
 * Method signatures are deliberately loose: they must satisfy BOTH the real
 * XoopsPersistableObjectHandler (untyped, optional params) and the typed XMF
 * behavioral test stubs.
 *
 * @tier extended
 */
class HandlerToRepositoryBridge extends \XoopsPersistableObjectHandler
{
    private readonly CriteriaTranslator $translator;

    public function __construct(
        private readonly EntityRepositoryInterface $repository,
        private readonly EntitySchema $schema,
        ?\XoopsDatabase $db = null,
        string $table = '',
        string $keyName = '',
    ) {
        parent::__construct(
            $db,
            $table,
            XoopsObjectAdapter::class,
            $keyName !== '' ? $keyName : $schema->keyName,
        );
        $this->translator = new CriteriaTranslator();
    }

    /** @param bool $isNew */
    public function create($isNew = true): \XoopsObject
    {
        $adapter = $this->wrap(($this->schema->toEntity)([]));
        if ($isNew) {
            $adapter->setNew();
        } else {
            $adapter->unsetNew();
        }
        return $adapter;
    }

    /**
     * @param int|string|null $id     a number; any other text, such as a ULID, finds nothing
     * @param mixed           $fields ignored — the schema decides the fields
     */
    public function get($id = null, $fields = null): \XoopsObject|false
    {
        if ($id === null) {
            return $this->create();
        }

        // A cast would turn the ULID '01HV8...' into 1, which is the key of another record.
        if (!is_int($id) && preg_match('/\A\s*-?\d+\s*\z/', (string) $id) !== 1) {
            return false;
        }

        $entity = $this->repository->find((int) $id);

        return $entity === null ? false : $this->wrap($entity);
    }

    /**
     * @param \XoopsObject $object must be a XoopsObjectAdapter from this bridge
     * @param bool         $force  ignored — repositories decide their own writes
     */
    public function insert($object, $force = true): bool
    {
        $adapter = $this->assertAdapter($object);

        try {
            $saved = $this->repository->save($adapter->entity(), $adapter->isNew());
        } catch (\RuntimeException) {
            // Legacy handler contract: a failed persist returns false and the
            // object stays new so the caller can retry (write.php:262-264).
            return false;
        }

        // Reflect the generated identity back into the legacy object so
        // call sites can read $obj->getVar('id') right after insert().
        $adapter->setVar($this->schema->keyName, $this->schema->keyOf($saved));
        $adapter->unsetNew();

        return true;
    }

    /**
     * @param \XoopsObject $object
     * @param bool         $force
     */
    public function delete($object, $force = false): bool
    {
        $adapter = $this->assertAdapter($object);

        return $this->repository->delete($adapter->entity());
    }

    /**
     * By-reference return matches the real core's `&getObjects()` signature.
     *
     * @param bool $id_as_key
     * @param bool $as_object when false, returns getValues() arrays (legacy list mode)
     * @return array<int|string, \XoopsObject|array>
     */
    public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
    {
        $entities = $this->repository->findBy($this->translator->translate($criteria));

        $result = [];
        foreach ($entities as $entity) {
            $adapter = $this->wrap($entity);
            $value = $as_object ? $adapter : $adapter->getValues();
            if ($id_as_key) {
                $result[$this->schema->keyOf($entity)] = $value;
            } else {
                $result[] = $value;
            }
        }

        return $result;
    }

    public function getCount(?\CriteriaElement $criteria = null): int
    {
        return $this->repository->countBy($this->translator->translate($criteria));
    }

    private function wrap(object $entity): XoopsObjectAdapter
    {
        return new XoopsObjectAdapter($entity, $this->schema);
    }

    private function assertAdapter(mixed $object): XoopsObjectAdapter
    {
        if (!$object instanceof XoopsObjectAdapter) {
            throw new \InvalidArgumentException(sprintf(
                'HandlerToRepositoryBridge expects a XoopsObjectAdapter (use create()/get()), got %s.',
                get_debug_type($object),
            ));
        }
        return $object;
    }
}
