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

namespace Xmf\Cache;

use Psr\SimpleCache\CacheInterface;

/**
 * Psr16CacheAdapter — presents any Xmf CacheBackendInterface as a PSR-16 cache.
 *
 * This is the interop seam (Pillar A-1): third-party libraries that accept a
 * `Psr\SimpleCache\CacheInterface` can be handed an XMF backend without either
 * side changing. The native interface stays the lean 5-method contract;
 * PSR-16's multi-operations and DateInterval TTLs are translated here.
 *
 * @tier extended
 */
final readonly class Psr16CacheAdapter implements CacheInterface
{
    public function __construct(private CacheBackendInterface $backend)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertKey($key);
        return $this->backend->get($key, $default);
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->assertKey($key);
        return $this->backend->set($key, $value, $this->ttlSeconds($ttl));
    }

    public function delete(string $key): bool
    {
        $this->assertKey($key);
        return $this->backend->delete($key);
    }

    public function clear(): bool
    {
        return $this->backend->clear();
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->get((string) $key, $default);
        }
        return $values;
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        $ok = true;
        foreach ($values as $key => $value) {
            $ok = $this->set((string) $key, $value, $ttl) && $ok;
        }
        return $ok;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->delete((string) $key) && $ok;
        }
        return $ok;
    }

    public function has(string $key): bool
    {
        $this->assertKey($key);
        return $this->backend->has($key);
    }

    private function ttlSeconds(null|int|\DateInterval $ttl): ?int
    {
        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            return $now->add($ttl)->getTimestamp() - $now->getTimestamp();
        }
        return $ttl;
    }

    private function assertKey(string $key): void
    {
        if ($key === '' || strpbrk($key, '{}()/\\@:') !== false) {
            throw new InvalidCacheKeyException(sprintf(
                'Invalid PSR-16 cache key "%s": must be non-empty and not contain {}()/\\@:',
                $key,
            ));
        }
    }
}
