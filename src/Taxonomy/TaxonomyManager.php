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

use Xmf\Event\EventBus;
use Xmf\Taxonomy\Event\TaxonomyCreated;
use Xmf\Taxonomy\Event\TermAssigned;
use Xmf\Taxonomy\Event\TermUnassigned;

/**
 * Central service for taxonomy management.
 *
 * Provides CRUD for vocabularies and terms, assignment of terms to
 * entities, and reverse-lookup queries. Dispatches events for
 * integration with TagModuleBridge and other listeners.
 *
 * Usage:
 *   $tm = new TaxonomyManager($db, $eventBus);
 *   $vocab = $tm->createVocabulary('tags', 'Tags', 'xmfblog');
 *   $tm->assignTerms($post, 'tags', ['PHP', 'XOOPS'], 'xmfblog');
 *   $terms = $tm->getTermsForEntity($post, 'tags', 'xmfblog');
 *
 * @tier     infrastructure
 * @requires XoopsDatabase, PHP 8.4+
 */
class TaxonomyManager
{
    private const TABLE_TAXONOMIES = 'xmf_taxonomies';
    private const TABLE_TERMS = 'xmf_terms';
    private const TABLE_TERM_ITEMS = 'xmf_term_items';

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    // -----------------------------------------------------------------
    // Vocabulary CRUD
    // -----------------------------------------------------------------

    /**
     * Create a new taxonomy vocabulary.
     *
     * @throws \RuntimeException on duplicate name+module or DB failure
     */
    public function createVocabulary(
        string $name,
        string $label,
        string $module = '',
        bool $hierarchical = false,
        string $description = '',
    ): Vocabulary {
        $table = $this->db->prefix(self::TABLE_TAXONOMIES);
        $now = time();

        $sql = "INSERT INTO `{$table}` "
             . "(`name`, `label`, `module`, `hierarchical`, `description`, `created_at`) "
             . "VALUES ("
             . $this->db->quote($name) . ", "
             . $this->db->quote($label) . ", "
             . $this->db->quote($module) . ", "
             . ($hierarchical ? 1 : 0) . ", "
             . $this->db->quote($description) . ", "
             . $now . ")";

        $this->db->exec($sql);

        /** @var int $insertId */
        $insertId = $this->db->getInsertId();

        $vocab = new Vocabulary(
            id: $insertId,
            name: $name,
            label: $label,
            module: $module,
            hierarchical: $hierarchical,
            description: $description,
            createdAt: $now,
        );

        $this->eventBus?->dispatch(new TaxonomyCreated(
            taxonomyId: $insertId,
            name: $name,
            module: $module,
        ));

        return $vocab;
    }

    /**
     * Retrieve a vocabulary by its row ID.
     */
    public function getVocabulary(int $id): ?Vocabulary
    {
        $table = $this->db->prefix(self::TABLE_TAXONOMIES);
        $sql = "SELECT * FROM `{$table}` WHERE `taxonomy_id` = {$id}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, string|int|null> $row */
        return $this->rowToVocabulary($row);
    }

    /**
     * Find a vocabulary by machine name and optional module scope.
     */
    public function getVocabularyByName(string $name, string $module = ''): ?Vocabulary
    {
        $table = $this->db->prefix(self::TABLE_TAXONOMIES);
        $sql = "SELECT * FROM `{$table}` WHERE `name` = "
             . $this->db->quote($name)
             . " AND `module` = "
             . $this->db->quote($module);

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, string|int|null> $row */
        return $this->rowToVocabulary($row);
    }

    /**
     * Delete a vocabulary and all its terms and assignments.
     */
    public function deleteVocabulary(int $id): bool
    {
        $termsTable = $this->db->prefix(self::TABLE_TERMS);
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $taxTable = $this->db->prefix(self::TABLE_TAXONOMIES);

        // Delete all assignments for terms in this vocabulary
        $this->db->exec(
            "DELETE FROM `{$itemsTable}` WHERE `term_id` IN "
            . "(SELECT `term_id` FROM `{$termsTable}` WHERE `taxonomy_id` = {$id})",
        );

        // Delete all terms
        $this->db->exec("DELETE FROM `{$termsTable}` WHERE `taxonomy_id` = {$id}");

        // Delete the vocabulary
        $this->db->exec("DELETE FROM `{$taxTable}` WHERE `taxonomy_id` = {$id}");

        return true;
    }

    /**
     * List all vocabularies for a given module.
     *
     * @return list<Vocabulary>
     */
    public function getVocabulariesByModule(string $module = ''): array
    {
        $table = $this->db->prefix(self::TABLE_TAXONOMIES);
        $sql = "SELECT * FROM `{$table}` WHERE `module` = "
             . $this->db->quote($module) . " ORDER BY `name` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $vocabs = [];
        /** @var \mysqli_result $result */
        while (($row = $this->db->fetchArray($result)) !== false) {
            /** @var array<string, string|int|null> $row */
            $vocabs[] = $this->rowToVocabulary($row);
        }
        $this->db->freeRecordSet($result);

        return $vocabs;
    }

    // -----------------------------------------------------------------
    // Term CRUD
    // -----------------------------------------------------------------

    /**
     * Create a new term within a vocabulary.
     *
     * @param int    $taxonomyId Vocabulary ID
     * @param string $name       Display name
     * @param int    $parentId   Parent term ID (0 = root)
     * @param string $slug       URL slug (auto-generated if empty)
     * @param string $description Optional description
     * @param int    $weight     Sort order
     */
    public function createTerm(
        int $taxonomyId,
        string $name,
        int $parentId = 0,
        string $slug = '',
        string $description = '',
        int $weight = 0,
    ): Term {
        if ($slug === '') {
            $slug = self::slugify($name);
        }

        $table = $this->db->prefix(self::TABLE_TERMS);

        $sql = "INSERT INTO `{$table}` "
             . "(`taxonomy_id`, `parent_id`, `name`, `slug`, `description`, `weight`, `count`) "
             . "VALUES ("
             . $taxonomyId . ", "
             . $parentId . ", "
             . $this->db->quote($name) . ", "
             . $this->db->quote($slug) . ", "
             . $this->db->quote($description) . ", "
             . $weight . ", 0)";

        $this->db->exec($sql);

        /** @var int $insertId */
        $insertId = $this->db->getInsertId();

        return new Term(
            id: $insertId,
            taxonomyId: $taxonomyId,
            parentId: $parentId,
            name: $name,
            slug: $slug,
            description: $description,
            weight: $weight,
            count: 0,
        );
    }

    /**
     * Retrieve a term by its row ID.
     */
    public function getTerm(int $id): ?Term
    {
        $table = $this->db->prefix(self::TABLE_TERMS);
        $sql = "SELECT * FROM `{$table}` WHERE `term_id` = {$id}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, string|int|null> $row */
        return $this->rowToTerm($row);
    }

    /**
     * Find a term by slug within a vocabulary.
     */
    public function getTermBySlug(string $slug, int $taxonomyId): ?Term
    {
        $table = $this->db->prefix(self::TABLE_TERMS);
        $sql = "SELECT * FROM `{$table}` WHERE `slug` = "
             . $this->db->quote($slug)
             . " AND `taxonomy_id` = {$taxonomyId}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, string|int|null> $row */
        return $this->rowToTerm($row);
    }

    /**
     * Find a term by name within a vocabulary.
     */
    public function getTermByName(string $name, int $taxonomyId): ?Term
    {
        $table = $this->db->prefix(self::TABLE_TERMS);
        $sql = "SELECT * FROM `{$table}` WHERE `name` = "
             . $this->db->quote($name)
             . " AND `taxonomy_id` = {$taxonomyId}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, string|int|null> $row */
        return $this->rowToTerm($row);
    }

    /**
     * List terms in a vocabulary, optionally filtered by parent.
     *
     * @return list<Term>
     */
    public function getTerms(int $taxonomyId, int $parentId = -1): array
    {
        $table = $this->db->prefix(self::TABLE_TERMS);
        $sql = "SELECT * FROM `{$table}` WHERE `taxonomy_id` = {$taxonomyId}";

        if ($parentId >= 0) {
            $sql .= " AND `parent_id` = {$parentId}";
        }

        $sql .= " ORDER BY `weight` ASC, `name` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $terms = [];
        /** @var \mysqli_result $result */
        while (($row = $this->db->fetchArray($result)) !== false) {
            /** @var array<string, string|int|null> $row */
            $terms[] = $this->rowToTerm($row);
        }
        $this->db->freeRecordSet($result);

        return $terms;
    }

    /**
     * Delete a term, re-parent its children, and remove its assignments.
     *
     * Children of the deleted term are re-parented to the deleted term's
     * parent, preventing orphaned subtrees (ADR-142).
     */
    public function deleteTerm(int $id): bool
    {
        $term = $this->getTerm($id);
        if ($term === null) {
            return false;
        }

        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);

        // Re-parent children to the deleted term's parent
        $this->db->exec(
            "UPDATE `{$termsTable}` SET `parent_id` = {$term->parentId} WHERE `parent_id` = {$id}",
        );

        // Delete assignments
        $this->db->exec("DELETE FROM `{$itemsTable}` WHERE `term_id` = {$id}");

        // Delete the term
        $this->db->exec("DELETE FROM `{$termsTable}` WHERE `term_id` = {$id}");

        return true;
    }

    /**
     * Update a term's mutable fields.
     *
     * @param int    $termId    Term to update
     * @param string $name      New display name
     * @param string $slug      New slug (auto-generated from name if empty)
     * @param string $description New description
     * @param int    $weight    New sort weight
     * @param int    $parentId  New parent ID (0 = root)
     */
    public function updateTerm(
        int $termId,
        string $name,
        string $slug = '',
        string $description = '',
        int $weight = 0,
        int $parentId = 0,
    ): bool {
        if ($slug === '') {
            $slug = self::slugify($name);
        }

        $table = $this->db->prefix(self::TABLE_TERMS);
        $sql = "UPDATE `{$table}` SET "
             . "`name` = " . $this->db->quote($name) . ", "
             . "`slug` = " . $this->db->quote($slug) . ", "
             . "`description` = " . $this->db->quote($description) . ", "
             . "`weight` = {$weight}, "
             . "`parent_id` = {$parentId} "
             . "WHERE `term_id` = {$termId}";

        $this->db->exec($sql);

        return true;
    }

    /**
     * Recalculate the cached item count for a term.
     */
    public function updateTermCount(int $termId): void
    {
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);

        $sql = "SELECT COUNT(*) AS cnt FROM `{$itemsTable}` WHERE `term_id` = {$termId}";
        $result = $this->db->query($sql);

        $count = 0;
        if ($result !== false) {
            /** @var \mysqli_result $result */
            $row = $this->db->fetchArray($result);
            $this->db->freeRecordSet($result);
            if (is_array($row)) {
                /** @var array<string, string|int> $row */
                $count = (int) $row['cnt'];
            }
        }

        $this->db->exec("UPDATE `{$termsTable}` SET `count` = {$count} WHERE `term_id` = {$termId}");
    }

    // -----------------------------------------------------------------
    // Term Assignment
    // -----------------------------------------------------------------

    /**
     * Assign terms to an entity by name (full replacement).
     *
     * Resolves the vocabulary by name+module, finds-or-creates each
     * term, removes existing assignments for this entity+vocabulary,
     * inserts new ones, and dispatches events.
     *
     * @param TaggableInterface $entity    The entity to tag
     * @param string            $taxonomyName Vocabulary machine name (e.g. 'tags')
     * @param list<string>      $termNames Term display names (e.g. ['PHP', 'XOOPS'])
     * @param string            $module    Module scope for vocabulary lookup
     *
     * @throws \RuntimeException if vocabulary not found
     */
    public function assignTerms(
        TaggableInterface $entity,
        string $taxonomyName,
        array $termNames,
        string $module = '',
    ): void {
        $vocab = $this->getVocabularyByName($taxonomyName, $module);
        if ($vocab === null) {
            throw new \RuntimeException("Vocabulary '{$taxonomyName}' not found for module '{$module}'");
        }

        $itemType = $entity->getTaggableEntityType();
        $itemId = $entity->getTaggableEntityId();

        // Get current assignments for diffing
        $currentTerms = $this->getTermsForEntity($entity, $taxonomyName, $module);
        $currentNames = array_map(fn(Term $t) => $t->name, $currentTerms);

        // Clean input: trim, deduplicate, remove empties
        $termNames = array_values(array_unique(array_filter(
            array_map('trim', $termNames),
            fn(string $s) => $s !== '',
        )));

        // Remove all existing assignments for this entity+vocabulary
        $this->removeEntityTermsForVocabulary($itemType, $itemId, $vocab->id);

        // Find or create each term, then assign
        $assignedTermIds = [];
        $now = time();
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);

        foreach ($termNames as $name) {
            $term = $this->getTermByName($name, $vocab->id);
            if ($term === null) {
                $term = $this->createTerm($vocab->id, $name);
            }

            $sql = "INSERT INTO `{$itemsTable}` (`term_id`, `item_type`, `item_id`, `created_at`) "
                 . "VALUES ({$term->id}, " . $this->db->quote($itemType) . ", {$itemId}, {$now})";
            $this->db->exec($sql);

            $assignedTermIds[] = $term->id;

            // Dispatch event for newly assigned terms
            if (!in_array($name, $currentNames, true)) {
                $this->eventBus?->dispatch(new TermAssigned(
                    termId: $term->id,
                    termName: $term->name,
                    taxonomyName: $taxonomyName,
                    itemType: $itemType,
                    itemId: $itemId,
                    module: $module,
                ));
            }
        }

        // Dispatch events for removed terms
        foreach ($currentTerms as $oldTerm) {
            if (!in_array($oldTerm->name, $termNames, true)) {
                $this->eventBus?->dispatch(new TermUnassigned(
                    termId: $oldTerm->id,
                    termName: $oldTerm->name,
                    taxonomyName: $taxonomyName,
                    itemType: $itemType,
                    itemId: $itemId,
                    module: $module,
                ));
            }
        }

        // Update counts for all affected terms
        $allAffectedIds = array_unique(array_merge(
            $assignedTermIds,
            array_map(fn(Term $t) => $t->id, $currentTerms),
        ));
        foreach ($allAffectedIds as $termId) {
            $this->updateTermCount($termId);
        }
    }

    /**
     * Remove all term assignments for an entity (all vocabularies).
     */
    public function removeAllTerms(TaggableInterface $entity): void
    {
        $itemType = $entity->getTaggableEntityType();
        $itemId = $entity->getTaggableEntityId();

        // Get current assignments for event dispatch + count update
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);
        $taxTable = $this->db->prefix(self::TABLE_TAXONOMIES);

        $sql = "SELECT ti.`term_id`, t.`name` AS term_name, tx.`name` AS taxonomy_name, tx.`module` "
             . "FROM `{$itemsTable}` ti "
             . "INNER JOIN `{$termsTable}` t ON ti.`term_id` = t.`term_id` "
             . "INNER JOIN `{$taxTable}` tx ON t.`taxonomy_id` = tx.`taxonomy_id` "
             . "WHERE ti.`item_type` = " . $this->db->quote($itemType)
             . " AND ti.`item_id` = {$itemId}";

        $result = $this->db->query($sql);
        $affectedTermIds = [];

        if ($result !== false) {
            /** @var \mysqli_result $result */
            while (($row = $this->db->fetchArray($result)) !== false) {
                /** @var array<string, string|int> $row */
                $termId = (int) $row['term_id'];
                $affectedTermIds[] = $termId;

                $this->eventBus?->dispatch(new TermUnassigned(
                    termId: $termId,
                    termName: (string) $row['term_name'],
                    taxonomyName: (string) $row['taxonomy_name'],
                    itemType: $itemType,
                    itemId: $itemId,
                    module: (string) $row['module'],
                ));
            }
            $this->db->freeRecordSet($result);
        }

        // Delete all assignments
        $this->db->exec(
            "DELETE FROM `{$itemsTable}` WHERE `item_type` = "
            . $this->db->quote($itemType) . " AND `item_id` = {$itemId}",
        );

        // Update counts
        foreach (array_unique($affectedTermIds) as $termId) {
            $this->updateTermCount($termId);
        }
    }

    /**
     * Get all terms assigned to an entity, optionally filtered by vocabulary.
     *
     * @return list<Term>
     */
    public function getTermsForEntity(
        TaggableInterface $entity,
        string $taxonomyName = '',
        string $module = '',
    ): array {
        $itemType = $entity->getTaggableEntityType();
        $itemId = $entity->getTaggableEntityId();

        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);
        $taxTable = $this->db->prefix(self::TABLE_TAXONOMIES);

        $sql = "SELECT t.* FROM `{$termsTable}` t "
             . "INNER JOIN `{$itemsTable}` ti ON t.`term_id` = ti.`term_id` ";

        if ($taxonomyName !== '') {
            $sql .= "INNER JOIN `{$taxTable}` tx ON t.`taxonomy_id` = tx.`taxonomy_id` ";
        }

        $sql .= "WHERE ti.`item_type` = " . $this->db->quote($itemType)
             . " AND ti.`item_id` = {$itemId}";

        if ($taxonomyName !== '') {
            $sql .= " AND tx.`name` = " . $this->db->quote($taxonomyName);
            $sql .= " AND tx.`module` = " . $this->db->quote($module);
        }

        $sql .= " ORDER BY t.`weight` ASC, t.`name` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $terms = [];
        /** @var \mysqli_result $result */
        while (($row = $this->db->fetchArray($result)) !== false) {
            /** @var array<string, string|int|null> $row */
            $terms[] = $this->rowToTerm($row);
        }
        $this->db->freeRecordSet($result);

        return $terms;
    }

    /**
     * Get term names for an item by raw IDs (no TaggableInterface needed).
     *
     * Used by TagModuleBridge which only has item_id and item_type strings
     * from events, not a full entity object.
     *
     * @return list<string> Term names
     */
    public function getTermNamesForItem(
        int $itemId,
        string $itemType,
        string $taxonomyName,
        string $module,
    ): array {
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);
        $taxTable = $this->db->prefix(self::TABLE_TAXONOMIES);

        $sql = "SELECT t.`name` FROM `{$termsTable}` t"
             . " INNER JOIN `{$itemsTable}` ti ON t.`term_id` = ti.`term_id`"
             . " INNER JOIN `{$taxTable}` tx ON t.`taxonomy_id` = tx.`taxonomy_id`"
             . " WHERE ti.`item_type` = " . $this->db->quote($itemType)
             . " AND ti.`item_id` = {$itemId}"
             . " AND tx.`name` = " . $this->db->quote($taxonomyName)
             . " AND tx.`module` = " . $this->db->quote($module)
             . " ORDER BY t.`name` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $names = [];
        /** @var \mysqli_result $result */
        while (($row = $this->db->fetchArray($result)) !== false) {
            /** @var array<string, string> $row */
            $names[] = $row['name'];
        }
        $this->db->freeRecordSet($result);

        return $names;
    }

    /**
     * Reverse lookup: find entity IDs that have a given term.
     *
     * @return list<int>
     */
    public function getEntityIdsByTerm(
        int $termId,
        string $itemType,
        int $limit = 0,
        int $offset = 0,
    ): array {
        $table = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $sql = "SELECT `item_id` FROM `{$table}` "
             . "WHERE `term_id` = {$termId} "
             . "AND `item_type` = " . $this->db->quote($itemType)
             . " ORDER BY `created_at` DESC";

        if ($limit > 0) {
            $sql .= " LIMIT {$limit}";
            if ($offset > 0) {
                $sql .= " OFFSET {$offset}";
            }
        }

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $ids = [];
        /** @var \mysqli_result $result */
        while (($row = $this->db->fetchArray($result)) !== false) {
            /** @var array<string, string|int> $row */
            $ids[] = (int) $row['item_id'];
        }
        $this->db->freeRecordSet($result);

        return $ids;
    }

    /**
     * Assign terms to an entity by term IDs (full replacement).
     *
     * This is the hierarchical counterpart to assignTerms() (by name).
     * Hierarchical UIs select terms from a tree dropdown by ID;
     * flat UIs type term names as comma-separated text (ADR-143).
     *
     * @param TaggableInterface $entity      The entity to tag
     * @param int               $taxonomyId  Vocabulary ID
     * @param list<int>         $termIds     Term IDs to assign
     */
    public function assignTermsById(
        TaggableInterface $entity,
        int $taxonomyId,
        array $termIds,
    ): void {
        $vocab = $this->getVocabulary($taxonomyId);
        if ($vocab === null) {
            return;
        }

        $itemType = $entity->getTaggableEntityType();
        $itemId = $entity->getTaggableEntityId();

        // Get current assignments for diffing
        $currentTerms = $this->getTermsForEntity($entity, $vocab->name, $vocab->module);
        $currentIds = array_map(fn(Term $t) => $t->id, $currentTerms);

        // Clean input: deduplicate, remove zeros
        $termIds = array_values(array_unique(array_filter($termIds, fn(int $id) => $id > 0)));

        // Remove all existing assignments for this entity+vocabulary
        $this->removeEntityTermsForVocabulary($itemType, $itemId, $taxonomyId);

        // Insert new assignments
        $now = time();
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);

        foreach ($termIds as $termId) {
            $term = $this->getTerm($termId);
            if ($term === null || $term->taxonomyId !== $taxonomyId) {
                continue;
            }

            $sql = "INSERT INTO `{$itemsTable}` (`term_id`, `item_type`, `item_id`, `created_at`) "
                 . "VALUES ({$termId}, " . $this->db->quote($itemType) . ", {$itemId}, {$now})";
            $this->db->exec($sql);

            // Dispatch event for newly assigned terms
            if (!in_array($termId, $currentIds, true)) {
                $this->eventBus?->dispatch(new TermAssigned(
                    termId: $termId,
                    termName: $term->name,
                    taxonomyName: $vocab->name,
                    itemType: $itemType,
                    itemId: $itemId,
                    module: $vocab->module,
                ));
            }
        }

        // Dispatch events for removed terms
        foreach ($currentTerms as $oldTerm) {
            if (!in_array($oldTerm->id, $termIds, true)) {
                $this->eventBus?->dispatch(new TermUnassigned(
                    termId: $oldTerm->id,
                    termName: $oldTerm->name,
                    taxonomyName: $vocab->name,
                    itemType: $itemType,
                    itemId: $itemId,
                    module: $vocab->module,
                ));
            }
        }

        // Update counts for all affected terms
        $allAffectedIds = array_unique(array_merge(
            $termIds,
            array_map(fn(Term $t) => $t->id, $currentTerms),
        ));
        foreach ($allAffectedIds as $tid) {
            $this->updateTermCount($tid);
        }
    }

    // -----------------------------------------------------------------
    // Hierarchical Tree Operations
    // -----------------------------------------------------------------

    /**
     * Get the ancestor chain from root to immediate parent.
     *
     * Returns an empty array for root-level terms. The term itself
     * is NOT included — only its ancestors, ordered root-first.
     *
     * @return list<Term> Ordered: root first, immediate parent last
     */
    public function getAncestorTerms(int $termId): array
    {
        $ancestors = [];
        $currentId = $termId;
        $maxDepth = 50; // Guard against circular references in corrupted data

        // First, get the starting term to find its parent
        $term = $this->getTerm($currentId);
        if ($term === null) {
            return [];
        }
        $currentId = $term->parentId;

        while ($currentId > 0 && $maxDepth-- > 0) {
            $parent = $this->getTerm($currentId);
            if ($parent === null) {
                break;
            }
            $ancestors[] = $parent;
            $currentId = $parent->parentId;
        }

        return array_reverse($ancestors);
    }

    /**
     * Get all descendant term IDs recursively (flat list).
     *
     * Loads all terms for the vocabulary in a single query, then
     * traverses in memory to avoid N+1 (ADR-141).
     *
     * @return list<int>
     */
    public function getDescendantTermIds(int $termId, int $taxonomyId): array
    {
        $allTerms = $this->getTerms($taxonomyId);

        // Build parent-to-children ID map
        $childrenMap = [];
        foreach ($allTerms as $term) {
            $childrenMap[$term->parentId][] = $term->id;
        }

        // Iterative DFS
        $result = [];
        $stack = $childrenMap[$termId] ?? [];

        while ($stack !== []) {
            $current = array_pop($stack);
            $result[] = $current;
            foreach ($childrenMap[$current] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return $result;
    }

    /**
     * Check if a term is a descendant of another term.
     *
     * Walks up the parent chain from $termId looking for $potentialAncestorId.
     * A term is NOT considered a descendant of itself.
     */
    public function isDescendantOf(int $termId, int $potentialAncestorId): bool
    {
        if ($termId === $potentialAncestorId) {
            return false;
        }

        $currentId = $termId;
        $maxDepth = 50;

        while ($currentId > 0 && $maxDepth-- > 0) {
            $term = $this->getTerm($currentId);
            if ($term === null) {
                return false;
            }
            if ($term->parentId === $potentialAncestorId) {
                return true;
            }
            $currentId = $term->parentId;
        }

        return false;
    }

    /**
     * Move a term to a new parent, with circular reference prevention.
     *
     * @throws \RuntimeException if the move would create a circular reference
     */
    public function moveTerm(int $termId, int $newParentId): bool
    {
        if ($newParentId === $termId) {
            throw new \RuntimeException('Cannot move a term under itself');
        }

        if ($newParentId !== 0 && $this->isDescendantOf($newParentId, $termId)) {
            throw new \RuntimeException('Cannot move a term under its own descendant');
        }

        $table = $this->db->prefix(self::TABLE_TERMS);
        $this->db->exec("UPDATE `{$table}` SET `parent_id` = {$newParentId} WHERE `term_id` = {$termId}");

        return true;
    }

    /**
     * Flatten the term tree into an ordered list with depth level.
     *
     * Returns terms in display order (parent before children, sorted
     * by weight within each level). Useful for admin dropdowns and
     * tree-indented tables (ADR-144).
     *
     * @return list<array{term: Term, level: int}>
     */
    public function flattenTermTree(int $taxonomyId, int $parentId = 0): array
    {
        $allTerms = $this->getTerms($taxonomyId);

        // Build parent-to-children map
        $childrenMap = [];
        foreach ($allTerms as $term) {
            $childrenMap[$term->parentId][] = $term;
        }

        return $this->flattenRecursive($childrenMap, $parentId, 0);
    }

    /**
     * Recursive helper for flattenTermTree.
     *
     * @param array<int, list<Term>> $childrenMap
     * @return list<array{term: Term, level: int}>
     */
    private function flattenRecursive(array $childrenMap, int $parentId, int $level): array
    {
        $result = [];
        $children = $childrenMap[$parentId] ?? [];

        // Sort by weight, then by name
        usort($children, fn(Term $a, Term $b) => $a->weight <=> $b->weight ?: strcmp($a->name, $b->name));

        foreach ($children as $term) {
            $result[] = ['term' => $term, 'level' => $level];
            $result = array_merge($result, $this->flattenRecursive($childrenMap, $term->id, $level + 1));
        }

        return $result;
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /**
     * Generate a URL-safe slug from a string.
     */
    public static function slugify(string $name): string
    {
        $slug = strtolower($name);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }

    /**
     * SQL to create all taxonomy tables.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $t1 = $prefix . '_' . self::TABLE_TAXONOMIES;
        $t2 = $prefix . '_' . self::TABLE_TERMS;
        $t3 = $prefix . '_' . self::TABLE_TERM_ITEMS;

        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$t1}` (
                `taxonomy_id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `name` VARCHAR(100) NOT NULL,
                `label` VARCHAR(255) NOT NULL,
                `module` VARCHAR(64) NOT NULL DEFAULT '',
                `hierarchical` TINYINT(1) NOT NULL DEFAULT 0,
                `description` TEXT,
                `created_at` INT(11) NOT NULL,
                UNIQUE KEY `uq_name_module` (`name`, `module`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;

            CREATE TABLE IF NOT EXISTS `{$t2}` (
                `term_id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `taxonomy_id` INT(11) NOT NULL,
                `parent_id` INT(11) NOT NULL DEFAULT 0,
                `name` VARCHAR(255) NOT NULL,
                `slug` VARCHAR(255) NOT NULL,
                `description` TEXT,
                `weight` INT(11) NOT NULL DEFAULT 0,
                `count` INT(11) NOT NULL DEFAULT 0,
                KEY `idx_taxonomy` (`taxonomy_id`),
                KEY `idx_parent` (`parent_id`),
                KEY `idx_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;

            CREATE TABLE IF NOT EXISTS `{$t3}` (
                `term_id` INT(11) NOT NULL,
                `item_type` VARCHAR(100) NOT NULL,
                `item_id` INT(11) NOT NULL,
                `created_at` INT(11) NOT NULL,
                PRIMARY KEY (`term_id`, `item_type`, `item_id`),
                KEY `idx_item` (`item_type`, `item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            SQL;
    }

    // -----------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------

    /**
     * Remove all term assignments for a specific entity + vocabulary.
     */
    private function removeEntityTermsForVocabulary(string $itemType, int $itemId, int $taxonomyId): void
    {
        $itemsTable = $this->db->prefix(self::TABLE_TERM_ITEMS);
        $termsTable = $this->db->prefix(self::TABLE_TERMS);

        $this->db->exec(
            "DELETE FROM `{$itemsTable}` WHERE `item_type` = " . $this->db->quote($itemType)
            . " AND `item_id` = {$itemId}"
            . " AND `term_id` IN "
            . "(SELECT `term_id` FROM `{$termsTable}` WHERE `taxonomy_id` = {$taxonomyId})",
        );
    }

    /**
     * Convert a database row to a Vocabulary value object.
     *
     * @param array<string, string|int|null> $row
     */
    private function rowToVocabulary(array $row): Vocabulary
    {
        return new Vocabulary(
            id: (int) $row['taxonomy_id'],
            name: (string) $row['name'],
            label: (string) $row['label'],
            module: (string) $row['module'],
            hierarchical: (bool) $row['hierarchical'],
            description: (string) ($row['description'] ?? ''),
            createdAt: (int) $row['created_at'],
        );
    }

    /**
     * Convert a database row to a Term value object.
     *
     * @param array<string, string|int|null> $row
     */
    private function rowToTerm(array $row): Term
    {
        return new Term(
            id: (int) $row['term_id'],
            taxonomyId: (int) $row['taxonomy_id'],
            parentId: (int) $row['parent_id'],
            name: (string) $row['name'],
            slug: (string) $row['slug'],
            description: (string) ($row['description'] ?? ''),
            weight: (int) $row['weight'],
            count: (int) $row['count'],
        );
    }
}
