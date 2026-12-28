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
 * Value object representing a single term within a vocabulary.
 *
 * Terms are the actual classification values: "PHP", "Security",
 * "Beginner". In hierarchical vocabularies, terms can have a parent.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class Term
{
    /**
     * @param int    $id          Row ID (0 for unsaved)
     * @param int    $taxonomyId  Vocabulary this term belongs to
     * @param int    $parentId    Parent term ID (0 = root)
     * @param string $name        Display name: 'PHP', 'Security'
     * @param string $slug        URL-safe slug: 'php', 'security'
     * @param string $description Optional term description
     * @param int    $weight      Sort order (lower = first)
     * @param int    $count       Cached count of assigned items
     */
    public function __construct(
        public int $id,
        public int $taxonomyId,
        public int $parentId = 0,
        public string $name = '',
        public string $slug = '',
        public string $description = '',
        public int $weight = 0,
        public int $count = 0,
    ) {
    }
}
