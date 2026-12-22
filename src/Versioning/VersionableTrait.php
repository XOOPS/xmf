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
 * Default implementation of VersionAwareInterface for XoopsObject descendants.
 *
 * Adds version tracking fields and provides the snapshot field list.
 * Call initVersionFields() in the constructor after other initVar() calls.
 *
 * Usage:
 *   class Article extends \XoopsObject implements VersionAwareInterface
 *   {
 *       use VersionableTrait;
 *
 *       public function __construct()
 *       {
 *           $this->initVar('articleid', XOBJ_DTYPE_INT, 0);
 *           $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
 *           $this->initVersionFields();
 *       }
 *   }
 *
 * @tier     infrastructure
 * @requires PHP 8.2+
 */
trait VersionableTrait
{
    private const VERSION_FIELDS = ['version_id', 'version_parent_id', 'version_label'];

    /**
     * Register version tracking fields on the Data Object.
     */
    public function initVersionFields(): void
    {
        $this->initVar('version_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('version_parent_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('version_label', XOBJ_DTYPE_TXTBOX, '', false, 100);
    }

    /**
     * @return string[]
     */
    public function getVersionableFields(): array
    {
        /** @var array<string, mixed> $vars */
        $vars = $this->vars;
        return array_values(array_diff(
            array_keys($vars),
            self::VERSION_FIELDS,
        ));
    }

    public function getEntityType(): string
    {
        return static::class;
    }

    /**
     * The field with the primary key. By default the first integer field:
     * override it when another integer field comes first, or records that share
     * its value would share one history.
     */
    protected function getEntityIdField(): ?string
    {
        /** @var array<string, array{data_type?: int}> $vars */
        $vars = $this->vars;
        foreach ($vars as $key => $meta) {
            if (($meta['data_type'] ?? null) === XOBJ_DTYPE_INT && !in_array($key, self::VERSION_FIELDS, true)) {
                return $key;
            }
        }

        return null;
    }

    public function getEntityId(): int
    {
        $field = $this->getEntityIdField();
        if (null === $field) {
            return 0;
        }
        /** @var int|numeric-string|null $value */
        $value = $this->getVar($field, 'n');

        return (int) $value;
    }
}
