<?php
declare(strict_types=1);

namespace Xmf\Test\Fixtures;

/**
 * Pre-wired handler for TestCategory with tree-aware helpers.
 *
 * Uses XoopsPersistableObjectHandler's in-memory store by default.
 * For integration tests with SQLite, pass an XoopsSqliteDatabase instance.
 *
 * @tier extended
 */
class TestCategoryHandler extends \XoopsPersistableObjectHandler
{
    public function __construct(?\XoopsDatabase $db = null)
    {
        parent::__construct(
            db: $db,
            table: 'categories',
            className: TestCategory::class,
            keyName: 'cat_id',
            identifierName: 'name'
        );
    }

    /**
     * Convenience: populate the handler with the standard test tree.
     *
     * @return array<int, TestCategory>  The tree from TestCategory::makeTree()
     * @see TestCategory::makeTree()
     */
    public function seedTree(): array
    {
        $tree = TestCategory::makeTree();
        foreach ($tree as $id => $category) {
            $this->injectForTest($id, $category);
        }
        return $tree;
    }

    /**
     * Get direct children of a category.
     *
     * @return TestCategory[]
     */
    public function getChildren(int $parentId): array
    {
        $children = array_filter(
            $this->getObjects(),
            fn(\XoopsObject $obj) => (int) $obj->getVar('parent_id') === $parentId
        );

        // Sort by weight
        usort($children, fn(\XoopsObject $a, \XoopsObject $b) =>
            (int) $a->getVar('weight') <=> (int) $b->getVar('weight')
        );

        return $children;
    }

    /**
     * Get all ancestors of a category (walk up the tree).
     *
     * @return TestCategory[]  Ordered from immediate parent → root
     */
    public function getAncestors(int $catId): array
    {
        $ancestors = [];
        $current = $this->get($catId);

        if ($current === false) {
            return $ancestors;
        }

        $parentId = (int) $current->getVar('parent_id');
        $seen = [$catId]; // Prevent infinite loops

        while ($parentId > 0 && !in_array($parentId, $seen, true)) {
            $parent = $this->get($parentId);
            if ($parent === false) {
                break;
            }
            $ancestors[] = $parent;
            $seen[] = $parentId;
            $parentId = (int) $parent->getVar('parent_id');
        }

        return $ancestors;
    }

    /**
     * Get all descendants of a category (walk down the tree, BFS).
     *
     * @return TestCategory[]  Flattened, breadth-first order
     */
    public function getDescendants(int $parentId): array
    {
        $descendants = [];
        $queue = [$parentId];

        while ($queue !== []) {
            $currentParent = array_shift($queue);
            $children = $this->getChildren($currentParent);
            foreach ($children as $child) {
                $descendants[] = $child;
                $childId = (int) $child->getVar('cat_id');
                $queue[] = $childId;
            }
        }

        return $descendants;
    }

    /**
     * Check if a category is a leaf (no children).
     */
    public function isLeaf(int $catId): bool
    {
        return $this->getChildren($catId) === [];
    }
}
