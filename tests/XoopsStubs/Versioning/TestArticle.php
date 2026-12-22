<?php
declare(strict_types=1);

namespace Xmf\Tests\XoopsStubs\Versioning;

/** Content object modeled after an article of Publisher. */
class TestArticle extends \XoopsObject implements \Xmf\Versioning\VersionAwareInterface
{
    use \Xmf\Versioning\VersionableTrait;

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
}
