<?php
declare(strict_types=1);

namespace Xmf\Test\Fixtures;

/**
 * Tree-capable category object modeled after ExtGallery's extgallery_publiccat.
 *
 * 7 fields covering tree hierarchy, ordering, and basic content:
 * - INT (cat_id, parent_id, weight)
 * - TXTBOX (name, image)
 * - TXTAREA (description)
 * - TXTBOX (status)
 *
 * Traits applied (uncomment as they become available during implementation):
 * - TreeTrait
 * - ChangeTrackingTrait
 *
 * @tier extended
 * @source ExtGallery module (extgallery_publiccat), simplified
 */
class TestCategory extends \XoopsObject
{
    // Uncomment these as they're implemented:
    // use \Xmf\Object\TreeTrait;
    // use \Xmf\Object\ChangeTrackingTrait;

    public function __construct()
    {
        $this->initVar('cat_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('parent_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('name', XOBJ_DTYPE_TXTBOX, '', false, 255);
        $this->initVar('description', XOBJ_DTYPE_TXTAREA, '');
        $this->initVar('weight', XOBJ_DTYPE_INT, 0);
        $this->initVar('image', XOBJ_DTYPE_TXTBOX, '', false, 255);
        $this->initVar('status', XOBJ_DTYPE_TXTBOX, 'active', false, 20);
    }

    /**
     * Factory: create a populated category for testing.
     *
     * @param array<string, mixed> $overrides
     */
    public static function make(array $overrides = []): self
    {
        $defaults = [
            'name'        => 'Test Category',
            'description' => 'A test category for unit testing.',
            'parent_id'   => 0,
            'weight'      => 0,
            'image'       => 'cat_default.png',
            'status'      => 'active',
        ];

        $category = new self();
        foreach (array_merge($defaults, $overrides) as $key => $value) {
            $category->setVar($key, $value);
        }

        return $category;
    }

    /**
     * Factory: create a persisted (non-new) category.
     */
    public static function makePersisted(int $id = 1, array $overrides = []): self
    {
        $category = self::make($overrides);
        $category->assignVar('cat_id', $id);
        $category->unsetNew();
        return $category;
    }

    /**
     * Factory: build a complete tree for testing TreeTrait.
     *
     * Returns a flat array of 7 categories forming this structure:
     *   Root (1)
     *   ├── Child A (2)
     *   │   ├── Grandchild A1 (4)
     *   │   └── Grandchild A2 (5)
     *   ├── Child B (3)
     *   │   └── Grandchild B1 (6)
     *   └── Child C (7) [leaf with no children]
     *
     * @return array<int, self>  Keyed by cat_id
     */
    public static function makeTree(): array
    {
        $tree = [];

        $tree[1] = self::makePersisted(1, [
            'name' => 'Root', 'parent_id' => 0, 'weight' => 0,
        ]);
        $tree[2] = self::makePersisted(2, [
            'name' => 'Child A', 'parent_id' => 1, 'weight' => 10,
        ]);
        $tree[3] = self::makePersisted(3, [
            'name' => 'Child B', 'parent_id' => 1, 'weight' => 20,
        ]);
        $tree[4] = self::makePersisted(4, [
            'name' => 'Grandchild A1', 'parent_id' => 2, 'weight' => 10,
        ]);
        $tree[5] = self::makePersisted(5, [
            'name' => 'Grandchild A2', 'parent_id' => 2, 'weight' => 20,
        ]);
        $tree[6] = self::makePersisted(6, [
            'name' => 'Grandchild B1', 'parent_id' => 3, 'weight' => 10,
        ]);
        $tree[7] = self::makePersisted(7, [
            'name' => 'Child C', 'parent_id' => 1, 'weight' => 30,
        ]);

        return $tree;
    }

    /**
     * SQL to create the backing table (for SQLite integration tests).
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        return "CREATE TABLE IF NOT EXISTS {$prefix}_categories (
            cat_id INTEGER PRIMARY KEY AUTOINCREMENT,
            parent_id INTEGER NOT NULL DEFAULT 0,
            name TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            weight INTEGER NOT NULL DEFAULT 0,
            image TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'active'
        )";
    }
}
