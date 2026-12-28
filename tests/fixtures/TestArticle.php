<?php
declare(strict_types=1);

namespace Xmf\Test\Fixtures;

/**
 * Realistic content object modeled after Publisher's publisher_items.
 *
 * 11 fields covering the architecturally interesting XOOPS dtype spectrum:
 * - INT (id, category_id, created_by)
 * - TXTBOX (title, summary, meta_description)
 * - TXTAREA (body)
 * - ENUM/TXTBOX (status — uses StatusFieldsTrait pattern)
 * - ARRAY (groups — the tricky dtype that trips up naïve implementations)
 * - STIME (created_at)
 * - MTIME (updated_at)
 *
 * Traits applied (uncomment as they become available during implementation):
 * - ChangeTrackingTrait
 * - CommonFieldsTrait
 * - SeoFieldsTrait
 * - JsonFieldsTrait
 * - VersionableTrait
 *
 * @tier extended
 * @source Publisher module (publisher_items), simplified
 */
class TestArticle extends \XoopsObject implements \Xmf\Versioning\VersionAwareInterface
{
    // Uncomment these as they're implemented:
    // use \Xmf\Object\ChangeTrackingTrait;
    // use \Xmf\Object\CommonFieldsTrait;
    // use \Xmf\Object\SeoFieldsTrait;
    use \Xmf\Versioning\VersionableTrait;
    // use \Xmf\Media\MediaTrait;

    public function __construct()
    {
        $this->initVar('articleid', XOBJ_DTYPE_INT, 0);
        $this->initVar('category_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('title', XOBJ_DTYPE_TXTBOX, '', false, 255);
        $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
        $this->initVar('summary', XOBJ_DTYPE_TXTBOX, '', false, 512);
        $this->initVar('status', XOBJ_DTYPE_TXTBOX, 'draft', false, 20);
        $this->initVar('groups', XOBJ_DTYPE_ARRAY, []);
        $this->initVar('meta_description', XOBJ_DTYPE_TXTBOX, '', false, 160);
        $this->initVar('created_by', XOBJ_DTYPE_INT, 0);
        $this->initVar('created_at', XOBJ_DTYPE_STIME, 0);
        $this->initVar('updated_at', XOBJ_DTYPE_MTIME, 0);

        $this->initVersionFields();
        // $this->initMediaField();
    }

    /**
     * Factory: create a populated article for testing.
     *
     * @param array<string, mixed> $overrides  Override default values
     */
    public static function make(array $overrides = []): self
    {
        $defaults = [
            'title'            => 'Test Article Title',
            'body'             => '<p>This is the article body with <strong>HTML</strong> content.</p>',
            'summary'          => 'A brief summary of the test article.',
            'status'           => 'published',
            'category_id'      => 1,
            'groups'           => [1, 2, 3],
            'meta_description' => 'SEO description for the test article',
            'created_by'       => 1,
            'created_at'       => time(),
            'updated_at'       => time(),
        ];

        $article = new self();
        foreach (array_merge($defaults, $overrides) as $key => $value) {
            $article->setVar($key, $value);
        }

        return $article;
    }

    /**
     * Factory: create a draft article.
     */
    public static function makeDraft(array $overrides = []): self
    {
        return self::make(array_merge(['status' => 'draft'], $overrides));
    }

    /**
     * Factory: create a persisted (non-new) article.
     */
    public static function makePersisted(int $id = 1, array $overrides = []): self
    {
        $article = self::make($overrides);
        $article->assignVar('articleid', $id);
        $article->unsetNew();
        return $article;
    }

    /**
     * Factory: create a versioned article.
     *
     * Only usable after VersionableTrait is implemented and the
     * version_id/version_parent_id/version_label fields are uncommented.
     *
     * @param int   $versionId  Version sequence number
     * @param int   $parentId   The original article this is a version of (0 = original)
     * @param array<string, mixed> $overrides
     */
    public static function makeVersioned(
        int $versionId = 1,
        int $parentId = 0,
        string $label = 'v1.0',
        array $overrides = [],
    ): self {
        return self::make(array_merge([
            'version_id'        => $versionId,
            'version_parent_id' => $parentId,
            'version_label'     => $label,
        ], $overrides));
    }

    /**
     * SQL to create the backing table (for SQLite integration tests).
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        return "CREATE TABLE IF NOT EXISTS {$prefix}_articles (
            articleid INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL DEFAULT 0,
            title TEXT NOT NULL DEFAULT '',
            body TEXT NOT NULL DEFAULT '',
            summary TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            groups TEXT NOT NULL DEFAULT '[]',
            meta_description TEXT NOT NULL DEFAULT '',
            created_by INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL DEFAULT 0,
            updated_at INTEGER NOT NULL DEFAULT 0,
            version_id INTEGER NOT NULL DEFAULT 0,
            version_parent_id INTEGER NOT NULL DEFAULT 0,
            version_label TEXT NOT NULL DEFAULT ''
        )";
    }
}
