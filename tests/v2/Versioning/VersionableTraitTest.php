<?php

declare(strict_types=1);

namespace Xmf\Test\Versioning;

use PHPUnit\Framework\TestCase;
use Xmf\Test\Fixtures\TestArticle;
use Xmf\Versioning\VersionAwareInterface;

final class VersionableTraitTest extends TestCase
{
    public function testTestArticleImplementsVersionAwareInterface(): void
    {
        $article = new TestArticle();
        $this->assertInstanceOf(VersionAwareInterface::class, $article);
    }

    public function testInitVersionFieldsRegistersFields(): void
    {
        $article = new TestArticle();

        // Version fields should be accessible
        $this->assertSame(0, $article->getVar('version_id'));
        $this->assertSame(0, $article->getVar('version_parent_id'));
        $this->assertSame('', $article->getVar('version_label'));
    }

    public function testGetVersionableFieldsExcludesVersionFields(): void
    {
        $article = new TestArticle();
        $fields = $article->getVersionableFields();

        $this->assertContains('title', $fields);
        $this->assertContains('body', $fields);
        $this->assertContains('articleid', $fields);
        $this->assertNotContains('version_id', $fields);
        $this->assertNotContains('version_parent_id', $fields);
        $this->assertNotContains('version_label', $fields);
    }

    public function testGetEntityTypeReturnsClassName(): void
    {
        $article = new TestArticle();
        $this->assertSame(TestArticle::class, $article->getEntityType());
    }

    public function testGetEntityIdReturnsFirstIntField(): void
    {
        $article = TestArticle::makePersisted(42);
        $this->assertSame(42, $article->getEntityId());
    }

    public function testGetEntityIdReturnsZeroForNewEntity(): void
    {
        $article = new TestArticle();
        $this->assertSame(0, $article->getEntityId());
    }

    public function testMakeVersionedFactory(): void
    {
        $article = TestArticle::makeVersioned(3, 1, 'Draft v3');

        $this->assertSame(3, $article->getVar('version_id'));
        $this->assertSame(1, $article->getVar('version_parent_id'));
        $this->assertSame('Draft v3', $article->getVar('version_label'));
    }
}
