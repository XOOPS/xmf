<?php
declare(strict_types=1);

namespace Xmf\Test\Fixtures;

/**
 * Pre-wired handler for TestArticle.
 *
 * Uses XoopsPersistableObjectHandler's in-memory store by default.
 * For integration tests with SQLite, pass an XoopsSqliteDatabase instance.
 *
 * @tier extended
 */
class TestArticleHandler extends \XoopsPersistableObjectHandler
{
    public function __construct(?\XoopsDatabase $db = null)
    {
        parent::__construct(
            db: $db,
            table: 'articles',
            className: TestArticle::class,
            keyName: 'articleid',
            identifierName: 'title'
        );
    }

    /**
     * Convenience: populate the handler with N articles for bulk testing.
     *
     * @param int $count  Number of articles to generate
     * @param array<string, mixed> $sharedOverrides  Overrides applied to all articles
     * @return TestArticle[]  The inserted articles, keyed by articleid
     */
    public function seed(int $count = 5, array $sharedOverrides = []): array
    {
        $articles = [];
        for ($i = 1; $i <= $count; $i++) {
            $article = TestArticle::make(array_merge($sharedOverrides, [
                'title'      => "Article #{$i}",
                'created_at' => time() - (($count - $i) * 3600), // 1 hour apart
            ]));
            $this->insert($article);
            $id = $article->getVar('articleid');
            $articles[$id] = $article;
        }
        return $articles;
    }

    /**
     * Find articles by status (convenience for testing).
     *
     * @return TestArticle[]
     */
    public function getByStatus(string $status): array
    {
        return array_filter(
            $this->getObjects(),
            fn(\XoopsObject $obj) => $obj->getVar('status') === $status
        );
    }

    /**
     * Find articles by category (convenience for testing).
     *
     * @return TestArticle[]
     */
    public function getByCategory(int $categoryId): array
    {
        return array_filter(
            $this->getObjects(),
            fn(\XoopsObject $obj) => (int) $obj->getVar('category_id') === $categoryId
        );
    }
}
