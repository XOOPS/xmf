<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\SlugResolver;

use PHPUnit\Framework\TestCase;
use Xmf\Cache\CacheBackendInterface;
use Xmf\Cache\CacheManager;
use Xmf\Routing\SlugResolver\CachedSlugResolver;
use Xmf\Routing\SlugResolver\ResolvedSlug;
use Xmf\Routing\SlugResolver\SlugResolverInterface;

final class CachedSlugResolverTest extends TestCase
{
    public function testResolveUsesCacheAfterFirstLookup(): void
    {
        $inner = new RecordingSlugResolver();
        $inner->resolved['blog-integration'] = new ResolvedSlug('blog-integration', 'xmfportal', 'page', 1, true, null);

        $resolver = new CachedSlugResolver($inner, $this->createCache());

        $first = $resolver->resolve('blog-integration');
        $second = $resolver->resolve('blog-integration');

        $this->assertNotNull($first);
        $this->assertSame('blog-integration', $second?->slug);
        $this->assertSame(1, $inner->resolveCalls);
    }

    public function testPublishInvalidatesEntityTaggedCacheEntries(): void
    {
        $inner = new RecordingSlugResolver();
        $inner->resolved['old-slug'] = new ResolvedSlug('old-slug', 'xmfportal', 'page', 1, true, null);

        $resolver = new CachedSlugResolver($inner, $this->createCache());

        $resolver->resolve('old-slug');
        $this->assertSame(1, $inner->resolveCalls);

        $resolver->publish('xmfportal', 'page', 1, 'new-slug');
        $resolver->resolve('old-slug');

        $this->assertSame(2, $inner->resolveCalls);
    }

    public function testForgetInvalidatesEntityTaggedCacheEntries(): void
    {
        $inner = new RecordingSlugResolver();
        $inner->resolved['stale-slug'] = new ResolvedSlug('stale-slug', 'xmfportal', 'page', 1, true, null);

        $resolver = new CachedSlugResolver($inner, $this->createCache());

        $resolver->resolve('stale-slug');
        $resolver->forget('xmfportal', 'page', 1);
        $resolver->resolve('stale-slug');

        $this->assertSame(2, $inner->resolveCalls);
    }

    private function createCache(): CacheManager
    {
        $cache = new CacheManager();
        $cache->registerBackend('memory', new class implements CacheBackendInterface {
            /** @var array<string, mixed> */
            private array $store = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return array_key_exists($key, $this->store) ? $this->store[$key] : $default;
            }

            public function set(string $key, mixed $value, ?int $ttl = null): bool
            {
                $this->store[$key] = $value;

                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->store[$key]);

                return true;
            }

            public function has(string $key): bool
            {
                return array_key_exists($key, $this->store);
            }

            public function clear(): bool
            {
                $this->store = [];

                return true;
            }
        });

        return $cache;
    }
}

final class RecordingSlugResolver implements SlugResolverInterface
{
    /** @var array<string, ResolvedSlug> */
    public array $resolved = [];
    public int $resolveCalls = 0;

    public function resolve(string $slug): ?ResolvedSlug
    {
        $this->resolveCalls++;

        return $this->resolved[$slug] ?? null;
    }

    public function publish(string $module, string $entityType, int $entityId, string $slug): void
    {
        $this->resolved[$slug] = new ResolvedSlug($slug, $module, $entityType, $entityId, true, null);
    }

    public function forget(string $module, string $entityType, int $entityId): void
    {
    }
}
