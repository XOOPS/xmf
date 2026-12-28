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

namespace Xmf\Routing\SlugResolver;

use Xmf\Cache\CacheManager;

final class CachedSlugResolver implements SlugResolverInterface
{
    /**
     * Caches both hits and misses. Negative entries live for the full TTL, so
     * writers that bypass this decorator must invalidate the slug key or tag.
     */
    public function __construct(
        private readonly SlugResolverInterface $inner,
        private readonly ?CacheManager $cache = null,
        private readonly int $ttl = 3600,
    ) {
    }

    public function resolve(string $slug): ?ResolvedSlug
    {
        $normalizedSlug = $this->normalizeSlug($slug);
        if ($normalizedSlug === '') {
            return null;
        }

        if ($this->cache === null) {
            return $this->inner->resolve($normalizedSlug);
        }

        $cacheKey = $this->cacheKey($normalizedSlug);
        $resolved = $this->cache->remember(
            $cacheKey,
            $this->ttl,
            fn(): ?ResolvedSlug => $this->inner->resolve($normalizedSlug),
        );

        if ($resolved instanceof ResolvedSlug) {
            $this->cache->tag($cacheKey, $this->entityTag($resolved->module, $resolved->entityType, $resolved->entityId));
        }

        return $resolved instanceof ResolvedSlug ? $resolved : null;
    }

    public function publish(string $module, string $entityType, int $entityId, string $slug): void
    {
        $normalizedSlug = $this->normalizeSlug($slug);
        $this->inner->publish($module, $entityType, $entityId, $normalizedSlug);

        if ($this->cache === null) {
            return;
        }

        $this->cache->invalidateTag($this->entityTag($module, $entityType, $entityId));
        if ($normalizedSlug !== '') {
            $this->cache->delete($this->cacheKey($normalizedSlug));
        }
    }

    public function forget(string $module, string $entityType, int $entityId): void
    {
        $this->inner->forget($module, $entityType, $entityId);

        if ($this->cache === null) {
            return;
        }

        $this->cache->invalidateTag($this->entityTag($module, $entityType, $entityId));
    }

    private function cacheKey(string $slug): string
    {
        return 'slug:' . $slug;
    }

    private function entityTag(string $module, string $entityType, int $entityId): string
    {
        return sprintf('entity:%s:%s:%d', $module, $entityType, $entityId);
    }

    private function normalizeSlug(string $slug): string
    {
        return trim(trim(rawurldecode($slug)), '/');
    }
}
