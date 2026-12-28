<?php

declare(strict_types=1);

namespace Xmf\Test\Taxonomy;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Taxonomy\Event\TaxonomyCreated;
use Xmf\Taxonomy\Event\TermAssigned;
use Xmf\Taxonomy\Event\TermUnassigned;
use Xmf\Taxonomy\TaggableInterface;
use Xmf\Taxonomy\TaxonomyManager;
use Xmf\Taxonomy\Term;
use Xmf\Taxonomy\Vocabulary;

final class TaxonomyManagerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private ListenerProvider $provider;
    private EventBus $eventBus;
    private TaxonomyManager $manager;

    /** @var list<object> */
    private array $events = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();

        // Create tables — split multi-statement SQL for SQLite
        // Strip KEY/UNIQUE KEY lines (SQLite doesn't support inline index definitions)
        $sql = TaxonomyManager::createTableSql();
        $sql = (string) preg_replace('/,\s*UNIQUE\s+KEY\s+[^\n]+/i', '', $sql);
        $sql = (string) preg_replace('/,\s*KEY\s+`[^`]+`\s*\([^)]+\)/i', '', $sql);
        foreach (explode(';', $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '') {
                $this->db->exec($stmt);
            }
        }

        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);

        // Capture events
        $this->events = [];
        $this->provider->addListener(TaxonomyCreated::class, function (TaxonomyCreated $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(TermAssigned::class, function (TermAssigned $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(TermUnassigned::class, function (TermUnassigned $e): void {
            $this->events[] = $e;
        });

        $this->manager = new TaxonomyManager($this->db, $this->eventBus);
    }

    // -----------------------------------------------------------------
    // Vocabulary CRUD
    // -----------------------------------------------------------------

    public function testCreateVocabulary(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        self::assertGreaterThan(0, $vocab->id);
        self::assertSame('tags', $vocab->name);
        self::assertSame('Tags', $vocab->label);
        self::assertSame('xmfblog', $vocab->module);
        self::assertFalse($vocab->hierarchical);
        self::assertSame('', $vocab->description);
        self::assertGreaterThan(0, $vocab->createdAt);
    }

    public function testCreateVocabularyDispatchesEvent(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        self::assertCount(1, $this->events);
        $event = $this->events[0];
        self::assertInstanceOf(TaxonomyCreated::class, $event);
        self::assertSame($vocab->id, $event->taxonomyId);
        self::assertSame('tags', $event->name);
        self::assertSame('xmfblog', $event->module);
    }

    public function testCreateHierarchicalVocabulary(): void
    {
        $vocab = $this->manager->createVocabulary(
            'categories',
            'Categories',
            'xmfblog',
            hierarchical: true,
            description: 'Blog categories',
        );

        self::assertTrue($vocab->hierarchical);
        self::assertSame('Blog categories', $vocab->description);
    }

    public function testGetVocabulary(): void
    {
        $created = $this->manager->createVocabulary('tags', 'Tags');
        $fetched = $this->manager->getVocabulary($created->id);

        self::assertNotNull($fetched);
        self::assertSame($created->id, $fetched->id);
        self::assertSame('tags', $fetched->name);
    }

    public function testGetVocabularyReturnsNullForMissing(): void
    {
        self::assertNull($this->manager->getVocabulary(9999));
    }

    public function testGetVocabularyByName(): void
    {
        $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        $found = $this->manager->getVocabularyByName('tags', 'xmfblog');
        self::assertNotNull($found);
        self::assertSame('tags', $found->name);

        $notFound = $this->manager->getVocabularyByName('tags', 'othermodule');
        self::assertNull($notFound);
    }

    public function testDeleteVocabulary(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $this->manager->createTerm($vocab->id, 'PHP');

        $result = $this->manager->deleteVocabulary($vocab->id);
        self::assertTrue($result);

        self::assertNull($this->manager->getVocabulary($vocab->id));
        self::assertSame([], $this->manager->getTerms($vocab->id));
    }

    // -----------------------------------------------------------------
    // Term CRUD
    // -----------------------------------------------------------------

    public function testCreateTerm(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $term = $this->manager->createTerm($vocab->id, 'PHP');

        self::assertGreaterThan(0, $term->id);
        self::assertSame($vocab->id, $term->taxonomyId);
        self::assertSame(0, $term->parentId);
        self::assertSame('PHP', $term->name);
        self::assertSame('php', $term->slug);
        self::assertSame(0, $term->count);
    }

    public function testCreateTermWithCustomSlug(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $term = $this->manager->createTerm($vocab->id, 'C++', slug: 'c-plus-plus');

        self::assertSame('c-plus-plus', $term->slug);
    }

    public function testCreateTermWithParent(): void
    {
        $vocab = $this->manager->createVocabulary('cats', 'Categories', hierarchical: true);
        $parent = $this->manager->createTerm($vocab->id, 'Programming');
        $child = $this->manager->createTerm($vocab->id, 'PHP', parentId: $parent->id);

        self::assertSame($parent->id, $child->parentId);
    }

    public function testGetTerm(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $created = $this->manager->createTerm($vocab->id, 'PHP');
        $fetched = $this->manager->getTerm($created->id);

        self::assertNotNull($fetched);
        self::assertSame('PHP', $fetched->name);
    }

    public function testGetTermReturnsNullForMissing(): void
    {
        self::assertNull($this->manager->getTerm(9999));
    }

    public function testGetTermBySlug(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $this->manager->createTerm($vocab->id, 'PHP');

        $found = $this->manager->getTermBySlug('php', $vocab->id);
        self::assertNotNull($found);
        self::assertSame('PHP', $found->name);

        $notFound = $this->manager->getTermBySlug('nonexistent', $vocab->id);
        self::assertNull($notFound);
    }

    public function testGetTermByName(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $this->manager->createTerm($vocab->id, 'PHP');

        $found = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($found);
        self::assertSame('php', $found->slug);
    }

    public function testGetTerms(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $this->manager->createTerm($vocab->id, 'PHP', weight: 2);
        $this->manager->createTerm($vocab->id, 'XOOPS', weight: 1);
        $this->manager->createTerm($vocab->id, 'AI', weight: 3);

        $terms = $this->manager->getTerms($vocab->id);
        self::assertCount(3, $terms);
        // Ordered by weight ASC
        self::assertSame('XOOPS', $terms[0]->name);
        self::assertSame('PHP', $terms[1]->name);
        self::assertSame('AI', $terms[2]->name);
    }

    public function testGetTermsFilteredByParent(): void
    {
        $vocab = $this->manager->createVocabulary('cats', 'Categories', hierarchical: true);
        $parent = $this->manager->createTerm($vocab->id, 'Programming');
        $this->manager->createTerm($vocab->id, 'PHP', parentId: $parent->id);
        $this->manager->createTerm($vocab->id, 'Python', parentId: $parent->id);
        $this->manager->createTerm($vocab->id, 'General');

        // Get only children of 'Programming'
        $children = $this->manager->getTerms($vocab->id, parentId: $parent->id);
        self::assertCount(2, $children);

        // Get only root terms
        $roots = $this->manager->getTerms($vocab->id, parentId: 0);
        self::assertCount(2, $roots);
    }

    public function testDeleteTerm(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags');
        $term = $this->manager->createTerm($vocab->id, 'PHP');

        $result = $this->manager->deleteTerm($term->id);
        self::assertTrue($result);

        self::assertNull($this->manager->getTerm($term->id));
    }

    // -----------------------------------------------------------------
    // Assignment
    // -----------------------------------------------------------------

    public function testAssignTerms(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 42);

        $this->events = []; // clear vocab creation event
        $this->manager->assignTerms($entity, 'tags', ['PHP', 'XOOPS'], 'xmfblog');

        $terms = $this->manager->getTermsForEntity($entity, 'tags', 'xmfblog');
        self::assertCount(2, $terms);
        $names = array_map(fn($t) => $t->name, $terms);
        self::assertContains('PHP', $names);
        self::assertContains('XOOPS', $names);
    }

    public function testAssignTermsDispatchesEvents(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 42);

        $this->events = [];
        $this->manager->assignTerms($entity, 'tags', ['PHP', 'XOOPS'], 'xmfblog');

        $assigned = array_filter($this->events, fn($e) => $e instanceof TermAssigned);
        self::assertCount(2, $assigned);
    }

    public function testAssignTermsFullReplacement(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 42);

        // First assignment
        $this->manager->assignTerms($entity, 'tags', ['PHP', 'XOOPS'], 'xmfblog');

        // Replace: remove XOOPS, add AI
        $this->events = [];
        $this->manager->assignTerms($entity, 'tags', ['PHP', 'AI'], 'xmfblog');

        $terms = $this->manager->getTermsForEntity($entity, 'tags', 'xmfblog');
        $names = array_map(fn($t) => $t->name, $terms);
        self::assertCount(2, $names);
        self::assertContains('PHP', $names);
        self::assertContains('AI', $names);
        self::assertNotContains('XOOPS', $names);

        // Should dispatch TermAssigned for AI, TermUnassigned for XOOPS
        $assigned = array_filter($this->events, fn($e) => $e instanceof TermAssigned);
        $unassigned = array_filter($this->events, fn($e) => $e instanceof TermUnassigned);
        self::assertCount(1, $assigned);
        self::assertCount(1, $unassigned);

        /** @var TermUnassigned $unassignedEvent */
        $unassignedEvent = array_values($unassigned)[0];
        self::assertSame('XOOPS', $unassignedEvent->termName);
    }

    public function testAssignTermsAutoCreatesTerms(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 1);

        // Terms don't exist yet — should be auto-created
        $this->manager->assignTerms($entity, 'tags', ['NewTag'], 'xmfblog');

        $term = $this->manager->getTermByName('NewTag', $vocab->id);
        self::assertNotNull($term);
        self::assertSame('newtag', $term->slug);
    }

    public function testAssignTermsTrimsAndDeduplicates(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 1);

        $this->manager->assignTerms($entity, 'tags', ['  PHP  ', 'PHP', '', ' XOOPS '], 'xmfblog');

        $terms = $this->manager->getTermsForEntity($entity, 'tags', 'xmfblog');
        self::assertCount(2, $terms);
    }

    public function testAssignTermsThrowsForMissingVocabulary(): void
    {
        $entity = $this->makeTaggable('xmfblog_post', 1);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Vocabulary 'missing' not found");
        $this->manager->assignTerms($entity, 'missing', ['PHP']);
    }

    public function testAssignTermsUpdatesCount(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        $entity1 = $this->makeTaggable('xmfblog_post', 1);
        $entity2 = $this->makeTaggable('xmfblog_post', 2);

        $this->manager->assignTerms($entity1, 'tags', ['PHP'], 'xmfblog');
        $this->manager->assignTerms($entity2, 'tags', ['PHP'], 'xmfblog');

        $term = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($term);
        self::assertSame(2, $term->count);
    }

    // -----------------------------------------------------------------
    // Remove All Terms
    // -----------------------------------------------------------------

    public function testRemoveAllTerms(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 42);

        $this->manager->assignTerms($entity, 'tags', ['PHP', 'XOOPS'], 'xmfblog');

        $this->events = [];
        $this->manager->removeAllTerms($entity);

        $terms = $this->manager->getTermsForEntity($entity, 'tags', 'xmfblog');
        self::assertCount(0, $terms);

        // Should dispatch 2 TermUnassigned events
        $unassigned = array_filter($this->events, fn($e) => $e instanceof TermUnassigned);
        self::assertCount(2, $unassigned);
    }

    public function testRemoveAllTermsUpdatesCount(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');
        $entity = $this->makeTaggable('xmfblog_post', 1);

        $this->manager->assignTerms($entity, 'tags', ['PHP'], 'xmfblog');

        // Verify count is 1
        $term = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($term);
        self::assertSame(1, $term->count);

        // Remove all
        $this->manager->removeAllTerms($entity);

        $term = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($term);
        self::assertSame(0, $term->count);
    }

    // -----------------------------------------------------------------
    // Reverse Lookup
    // -----------------------------------------------------------------

    public function testGetEntityIdsByTerm(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        $entity1 = $this->makeTaggable('xmfblog_post', 10);
        $entity2 = $this->makeTaggable('xmfblog_post', 20);
        $entity3 = $this->makeTaggable('xmfblog_post', 30);

        $this->manager->assignTerms($entity1, 'tags', ['PHP'], 'xmfblog');
        $this->manager->assignTerms($entity2, 'tags', ['PHP', 'XOOPS'], 'xmfblog');
        $this->manager->assignTerms($entity3, 'tags', ['XOOPS'], 'xmfblog');

        $phpTerm = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($phpTerm);

        $ids = $this->manager->getEntityIdsByTerm($phpTerm->id, 'xmfblog_post');
        self::assertCount(2, $ids);
        self::assertContains(10, $ids);
        self::assertContains(20, $ids);
    }

    public function testGetEntityIdsByTermWithLimit(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'xmfblog');

        for ($i = 1; $i <= 5; $i++) {
            $entity = $this->makeTaggable('xmfblog_post', $i);
            $this->manager->assignTerms($entity, 'tags', ['PHP'], 'xmfblog');
        }

        $phpTerm = $this->manager->getTermByName('PHP', $vocab->id);
        self::assertNotNull($phpTerm);

        $ids = $this->manager->getEntityIdsByTerm($phpTerm->id, 'xmfblog_post', limit: 3);
        self::assertCount(3, $ids);
    }

    // -----------------------------------------------------------------
    // Slugify
    // -----------------------------------------------------------------

    public function testSlugify(): void
    {
        self::assertSame('php', TaxonomyManager::slugify('PHP'));
        self::assertSame('hello-world', TaxonomyManager::slugify('Hello World'));
        self::assertSame('c', TaxonomyManager::slugify('C++'));
        self::assertSame('some-tag', TaxonomyManager::slugify('  Some  Tag  '));
        self::assertSame('web-dev-2024', TaxonomyManager::slugify('Web Dev 2024'));
    }

    // -----------------------------------------------------------------
    // No EventBus (graceful degradation)
    // -----------------------------------------------------------------

    public function testWorksWithoutEventBus(): void
    {
        $manager = new TaxonomyManager($this->db);

        $vocab = $manager->createVocabulary('tags', 'Tags', 'test');
        self::assertGreaterThan(0, $vocab->id);

        $entity = $this->makeTaggable('test_item', 1);
        $manager->assignTerms($entity, 'tags', ['PHP'], 'test');

        $terms = $manager->getTermsForEntity($entity, 'tags', 'test');
        self::assertCount(1, $terms);
    }

    // -----------------------------------------------------------------
    // getVocabulariesByModule
    // -----------------------------------------------------------------

    public function testGetVocabulariesByModule(): void
    {
        $this->manager->createVocabulary('tags', 'Tags', 'blog');
        $this->manager->createVocabulary('regions', 'Regions', 'blog', hierarchical: true);
        $this->manager->createVocabulary('colors', 'Colors', 'shop');

        $blogVocabs = $this->manager->getVocabulariesByModule('blog');
        self::assertCount(2, $blogVocabs);
        self::assertSame('regions', $blogVocabs[0]->name); // Alphabetical
        self::assertSame('tags', $blogVocabs[1]->name);

        $shopVocabs = $this->manager->getVocabulariesByModule('shop');
        self::assertCount(1, $shopVocabs);

        $emptyVocabs = $this->manager->getVocabulariesByModule('none');
        self::assertCount(0, $emptyVocabs);
    }

    // -----------------------------------------------------------------
    // updateTerm
    // -----------------------------------------------------------------

    public function testUpdateTerm(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'test');
        $term = $this->manager->createTerm($vocab->id, 'Old Name');

        $this->manager->updateTerm($term->id, 'New Name', 'new-slug', 'Desc', 5, 0);

        $updated = $this->manager->getTerm($term->id);
        self::assertNotNull($updated);
        self::assertSame('New Name', $updated->name);
        self::assertSame('new-slug', $updated->slug);
        self::assertSame('Desc', $updated->description);
        self::assertSame(5, $updated->weight);
    }

    public function testUpdateTermAutoSlug(): void
    {
        $vocab = $this->manager->createVocabulary('tags', 'Tags', 'test');
        $term = $this->manager->createTerm($vocab->id, 'Original');

        $this->manager->updateTerm($term->id, 'Côtes du Rhône');

        $updated = $this->manager->getTerm($term->id);
        self::assertNotNull($updated);
        self::assertSame('c-tes-du-rh-ne', $updated->slug);
    }

    // -----------------------------------------------------------------
    // Hierarchical Tree Operations
    // -----------------------------------------------------------------

    /**
     * Build the wine region test tree:
     * France (Bordeaux, Côtes du Rhône), Italy (Veneto, Tuscany, Piedmont)
     *
     * @return array{vocab: Vocabulary, france: Term, bordeaux: Term, cotes: Term, italy: Term, veneto: Term, tuscany: Term, piedmont: Term}
     */
    private function createWineRegionTree(): array
    {
        $vocab = $this->manager->createVocabulary('regions', 'Regions', 'test', hierarchical: true);
        $france = $this->manager->createTerm($vocab->id, 'France');
        $bordeaux = $this->manager->createTerm($vocab->id, 'Bordeaux', parentId: $france->id);
        $cotes = $this->manager->createTerm($vocab->id, 'Côtes du Rhône', parentId: $france->id, weight: 1);
        $italy = $this->manager->createTerm($vocab->id, 'Italy', weight: 1);
        $veneto = $this->manager->createTerm($vocab->id, 'Veneto', parentId: $italy->id);
        $tuscany = $this->manager->createTerm($vocab->id, 'Tuscany', parentId: $italy->id, weight: 1);
        $piedmont = $this->manager->createTerm($vocab->id, 'Piedmont', parentId: $italy->id, weight: 2);

        return compact('vocab', 'france', 'bordeaux', 'cotes', 'italy', 'veneto', 'tuscany', 'piedmont');
    }

    public function testGetAncestorTermsForLeaf(): void
    {
        $tree = $this->createWineRegionTree();

        $ancestors = $this->manager->getAncestorTerms($tree['bordeaux']->id);
        self::assertCount(1, $ancestors);
        self::assertSame('France', $ancestors[0]->name);
    }

    public function testGetAncestorTermsForRoot(): void
    {
        $tree = $this->createWineRegionTree();

        $ancestors = $this->manager->getAncestorTerms($tree['france']->id);
        self::assertCount(0, $ancestors);
    }

    public function testGetAncestorTermsDeepTree(): void
    {
        $vocab = $this->manager->createVocabulary('deep', 'Deep', 'test', hierarchical: true);
        $a = $this->manager->createTerm($vocab->id, 'A');
        $b = $this->manager->createTerm($vocab->id, 'B', parentId: $a->id);
        $c = $this->manager->createTerm($vocab->id, 'C', parentId: $b->id);
        $d = $this->manager->createTerm($vocab->id, 'D', parentId: $c->id);

        $ancestors = $this->manager->getAncestorTerms($d->id);
        self::assertCount(3, $ancestors);
        self::assertSame('A', $ancestors[0]->name); // root first
        self::assertSame('B', $ancestors[1]->name);
        self::assertSame('C', $ancestors[2]->name); // immediate parent last
    }

    public function testGetDescendantTermIds(): void
    {
        $tree = $this->createWineRegionTree();

        $descendants = $this->manager->getDescendantTermIds($tree['italy']->id, $tree['vocab']->id);
        self::assertCount(3, $descendants);
        self::assertContains($tree['veneto']->id, $descendants);
        self::assertContains($tree['tuscany']->id, $descendants);
        self::assertContains($tree['piedmont']->id, $descendants);
    }

    public function testGetDescendantTermIdsForLeaf(): void
    {
        $tree = $this->createWineRegionTree();

        $descendants = $this->manager->getDescendantTermIds($tree['bordeaux']->id, $tree['vocab']->id);
        self::assertCount(0, $descendants);
    }

    public function testGetDescendantTermIdsFromRoot(): void
    {
        $tree = $this->createWineRegionTree();

        // parentId=0 means "get all root children's descendants"
        // But getDescendantTermIds expects a specific term ID, not 0
        $francDesc = $this->manager->getDescendantTermIds($tree['france']->id, $tree['vocab']->id);
        self::assertCount(2, $francDesc);
        self::assertContains($tree['bordeaux']->id, $francDesc);
        self::assertContains($tree['cotes']->id, $francDesc);
    }

    public function testIsDescendantOfTrue(): void
    {
        $tree = $this->createWineRegionTree();

        self::assertTrue($this->manager->isDescendantOf($tree['bordeaux']->id, $tree['france']->id));
    }

    public function testIsDescendantOfFalse(): void
    {
        $tree = $this->createWineRegionTree();

        // Sibling is not descendant
        self::assertFalse($this->manager->isDescendantOf($tree['bordeaux']->id, $tree['italy']->id));
    }

    public function testIsDescendantOfSelf(): void
    {
        $tree = $this->createWineRegionTree();

        self::assertFalse($this->manager->isDescendantOf($tree['france']->id, $tree['france']->id));
    }

    public function testMoveTermValid(): void
    {
        $tree = $this->createWineRegionTree();

        // Move Bordeaux from France to Italy
        $result = $this->manager->moveTerm($tree['bordeaux']->id, $tree['italy']->id);
        self::assertTrue($result);

        $moved = $this->manager->getTerm($tree['bordeaux']->id);
        self::assertNotNull($moved);
        self::assertSame($tree['italy']->id, $moved->parentId);
    }

    public function testMoveTermToRoot(): void
    {
        $tree = $this->createWineRegionTree();

        $this->manager->moveTerm($tree['bordeaux']->id, 0);

        $moved = $this->manager->getTerm($tree['bordeaux']->id);
        self::assertNotNull($moved);
        self::assertSame(0, $moved->parentId);
    }

    public function testMoveTermCircularRefThrows(): void
    {
        $tree = $this->createWineRegionTree();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('descendant');

        // Try to move France under Bordeaux (its own child)
        $this->manager->moveTerm($tree['france']->id, $tree['bordeaux']->id);
    }

    public function testMoveTermSelfRefThrows(): void
    {
        $tree = $this->createWineRegionTree();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('itself');

        $this->manager->moveTerm($tree['france']->id, $tree['france']->id);
    }

    public function testFlattenTermTree(): void
    {
        $tree = $this->createWineRegionTree();

        $flat = $this->manager->flattenTermTree($tree['vocab']->id);

        // Expected order: France(0), Bordeaux(1), Côtes du Rhône(1), Italy(0), Veneto(1), Tuscany(1), Piedmont(1)
        self::assertCount(7, $flat);

        self::assertSame('France', $flat[0]['term']->name);
        self::assertSame(0, $flat[0]['level']);

        self::assertSame('Bordeaux', $flat[1]['term']->name);
        self::assertSame(1, $flat[1]['level']);

        self::assertSame('Côtes du Rhône', $flat[2]['term']->name);
        self::assertSame(1, $flat[2]['level']);

        self::assertSame('Italy', $flat[3]['term']->name);
        self::assertSame(0, $flat[3]['level']);

        self::assertSame('Veneto', $flat[4]['term']->name);
        self::assertSame(1, $flat[4]['level']);
    }

    public function testFlattenTermTreeEmpty(): void
    {
        $vocab = $this->manager->createVocabulary('empty', 'Empty', 'test');

        $flat = $this->manager->flattenTermTree($vocab->id);
        self::assertCount(0, $flat);
    }

    public function testFlattenTermTreeWeightOrdering(): void
    {
        $vocab = $this->manager->createVocabulary('sorted', 'Sorted', 'test', hierarchical: true);
        $this->manager->createTerm($vocab->id, 'Zulu', weight: 2);
        $this->manager->createTerm($vocab->id, 'Alpha', weight: 0);
        $this->manager->createTerm($vocab->id, 'Mike', weight: 1);

        $flat = $this->manager->flattenTermTree($vocab->id);
        self::assertSame('Alpha', $flat[0]['term']->name);
        self::assertSame('Mike', $flat[1]['term']->name);
        self::assertSame('Zulu', $flat[2]['term']->name);
    }

    public function testDeleteTermReparentsChildren(): void
    {
        $tree = $this->createWineRegionTree();

        // Delete France — Bordeaux and Côtes du Rhône should become root-level
        $this->manager->deleteTerm($tree['france']->id);

        $bordeaux = $this->manager->getTerm($tree['bordeaux']->id);
        self::assertNotNull($bordeaux);
        self::assertSame(0, $bordeaux->parentId);

        $cotes = $this->manager->getTerm($tree['cotes']->id);
        self::assertNotNull($cotes);
        self::assertSame(0, $cotes->parentId);

        // France itself should be gone
        self::assertNull($this->manager->getTerm($tree['france']->id));
    }

    public function testDeleteTermNonexistent(): void
    {
        self::assertFalse($this->manager->deleteTerm(99999));
    }

    // -----------------------------------------------------------------
    // assignTermsById
    // -----------------------------------------------------------------

    public function testAssignTermsById(): void
    {
        $tree = $this->createWineRegionTree();
        $entity = $this->makeTaggable('test_post', 1);

        $this->manager->assignTermsById($entity, $tree['vocab']->id, [$tree['bordeaux']->id, $tree['tuscany']->id]);

        $terms = $this->manager->getTermsForEntity($entity, 'regions', 'test');
        self::assertCount(2, $terms);
        $names = array_map(fn(Term $t) => $t->name, $terms);
        self::assertContains('Bordeaux', $names);
        self::assertContains('Tuscany', $names);
    }

    public function testAssignTermsByIdReplacement(): void
    {
        $tree = $this->createWineRegionTree();
        $entity = $this->makeTaggable('test_post', 1);

        // First assignment
        $this->manager->assignTermsById($entity, $tree['vocab']->id, [$tree['bordeaux']->id]);

        // Replace with different terms
        $this->manager->assignTermsById($entity, $tree['vocab']->id, [$tree['veneto']->id, $tree['piedmont']->id]);

        $terms = $this->manager->getTermsForEntity($entity, 'regions', 'test');
        self::assertCount(2, $terms);
        $names = array_map(fn(Term $t) => $t->name, $terms);
        self::assertContains('Veneto', $names);
        self::assertContains('Piedmont', $names);
        self::assertNotContains('Bordeaux', $names);
    }

    public function testAssignTermsByIdDispatchesEvents(): void
    {
        $tree = $this->createWineRegionTree();
        $entity = $this->makeTaggable('test_post', 1);

        $this->events = [];
        $this->manager->assignTermsById($entity, $tree['vocab']->id, [$tree['bordeaux']->id]);

        $assigned = array_filter($this->events, fn($e) => $e instanceof TermAssigned);
        self::assertCount(1, $assigned);
    }

    public function testAssignTermsByIdUpdatesCounts(): void
    {
        $tree = $this->createWineRegionTree();
        $entity1 = $this->makeTaggable('test_post', 1);
        $entity2 = $this->makeTaggable('test_post', 2);

        $this->manager->assignTermsById($entity1, $tree['vocab']->id, [$tree['bordeaux']->id]);
        $this->manager->assignTermsById($entity2, $tree['vocab']->id, [$tree['bordeaux']->id]);

        $term = $this->manager->getTerm($tree['bordeaux']->id);
        self::assertNotNull($term);
        self::assertSame(2, $term->count);
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    private function makeTaggable(string $type, int $id): TaggableInterface
    {
        return new class ($type, $id) implements TaggableInterface {
            public function __construct(
                private readonly string $type,
                private readonly int $id,
            ) {
            }

            public function getTaggableEntityType(): string
            {
                return $this->type;
            }

            public function getTaggableEntityId(): int
            {
                return $this->id;
            }
        };
    }
}
