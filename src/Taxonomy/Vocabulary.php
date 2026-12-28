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

namespace Xmf\Taxonomy;

/**
 * Value object representing a taxonomy vocabulary definition.
 *
 * A vocabulary defines a named classification system: "tags" (flat),
 * "categories" (hierarchical), "topics" (custom). Modules register
 * vocabularies at boot time; terms belong to a vocabulary.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class Vocabulary
{
    /**
     * @param int    $id           Row ID (0 for unsaved)
     * @param string $name         Machine name: 'tags', 'category' (unique per module)
     * @param string $label        Display label: 'Tags', 'Categories'
     * @param string $module       Owning module dirname ('' = global/shared)
     * @param bool   $hierarchical Whether terms can have parent-child relationships
     * @param string $description  Optional description
     * @param int    $createdAt    Unix timestamp of creation
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $label,
        public string $module = '',
        public bool $hierarchical = false,
        public string $description = '',
        public int $createdAt = 0,
    ) {
        if ($this->name === '') {
            throw new \InvalidArgumentException('Vocabulary name must not be empty');
        }
        if ($this->label === '') {
            throw new \InvalidArgumentException('Vocabulary label must not be empty');
        }
    }
}
