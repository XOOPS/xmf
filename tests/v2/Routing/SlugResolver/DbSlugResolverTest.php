<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\SlugResolver;

use PHPUnit\Framework\TestCase;
use Xmf\Database\Migration\V001_CreateXmfSlugs;
use Xmf\Routing\SlugResolver\DbSlugResolver;
use Xmf\Routing\SlugResolver\Exception\SlugCollisionException;
use Xmf\Routing\SlugResolver\ResolvedSlug;

final class DbSlugResolverTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private DbSlugResolver $resolver;

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        \XoopsDatabaseFactory::setDatabaseConnection($this->db);

        $migration = new V001_CreateXmfSlugs();
        $migration->up($this->db);

        $this->resolver = new DbSlugResolver($this->db);
    }

    public function testResolveReturnsNullForUnknownSlug(): void
    {
        $this->assertNull($this->resolver->resolve('missing-slug'));
    }

    public function testPublishCreatesCanonicalSlug(): void
    {
        $this->resolver->publish('xmfportal', 'page', 7, 'blog-integration');

        $resolved = $this->resolver->resolve('blog-integration');

        $this->assertInstanceOf(ResolvedSlug::class, $resolved);
        $this->assertSame('xmfportal', $resolved->module);
        $this->assertSame('page', $resolved->entityType);
        $this->assertSame(7, $resolved->entityId);
        $this->assertTrue($resolved->isCanonical);
        $this->assertNull($resolved->canonicalSlug);
    }

    public function testPublishDemotesPreviousCanonicalSlugForSameEntity(): void
    {
        $this->resolver->publish('xmfportal', 'page', 7, 'old-slug');
        $this->resolver->publish('xmfportal', 'page', 7, 'new-slug');

        $old = $this->resolver->resolve('old-slug');
        $new = $this->resolver->resolve('new-slug');

        $this->assertNotNull($old);
        $this->assertFalse($old->isCanonical);
        $this->assertSame('new-slug', $old->canonicalSlug);

        $this->assertNotNull($new);
        $this->assertTrue($new->isCanonical);
        $this->assertNull($new->canonicalSlug);
    }

    public function testPublishRejectsCollisionWithDifferentEntity(): void
    {
        $this->resolver->publish('xmfportal', 'page', 7, 'shared-slug');

        $this->expectException(SlugCollisionException::class);

        $this->resolver->publish('xmfblog', 'post', 9, 'shared-slug');
    }

    public function testForgetRemovesCanonicalAndHistoricalSlugs(): void
    {
        $this->resolver->publish('xmfportal', 'page', 7, 'legacy-slug');
        $this->resolver->publish('xmfportal', 'page', 7, 'canonical-slug');

        $this->resolver->forget('xmfportal', 'page', 7);

        $this->assertNull($this->resolver->resolve('legacy-slug'));
        $this->assertNull($this->resolver->resolve('canonical-slug'));
    }
}
