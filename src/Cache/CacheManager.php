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

/**
 * Multi-backend cache with module scoping and tag invalidation.
 *
 * @tier     api
 * @source   Pi Engine
 * @requires PHP 8.4+
 */
final class CacheManager
{
    /** @var array<string, CacheBackendInterface> */
    private array $backends = [];

    private string $defaultBackend = '';
    private string $modulePrefix = '';
    /** @var array<string, string[]> tag => keys */
    private array $tags = [];

    public function registerBackend(string $name, CacheBackendInterface $backend): void
    {
        $this->backends[$name] = $backend;
        if ($this->defaultBackend === '') {
            $this->defaultBackend = $name;
        }
    }

    public function setDefault(string $name): void
    {
        if (!isset($this->backends[$name])) {
            throw new \RuntimeException("Cache backend '{$name}' not registered");
        }
        $this->defaultBackend = $name;
    }

    public function forModule(string $module): self
    {
        $clone = clone $this;
        $clone->modulePrefix = $module . ':';
        return $clone;
    }

    public function get(string $key, mixed $default = null, ?string $backend = null): mixed
    {
        return $this->resolveBackend($backend)->get($this->modulePrefix . $key, $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null, ?string $backend = null): bool
    {
        return $this->resolveBackend($backend)->set($this->modulePrefix . $key, $value, $ttl);
    }

    public function delete(string $key, ?string $backend = null): bool
    {
        return $this->resolveBackend($backend)->delete($this->modulePrefix . $key);
    }

    public function remember(string $key, int $ttl, callable $factory, ?string $backend = null): mixed
    {
        $prefixedKey = $this->modulePrefix . $key;
        $b = $this->resolveBackend($backend);

        if ($b->has($prefixedKey)) {
            return $b->get($prefixedKey);
        }

        $value = $factory();
        $b->set($prefixedKey, $value, $ttl);
        return $value;
    }

    public function invalidateTag(string $tag, ?string $backend = null): void
    {
        $b = $this->resolveBackend($backend);
        foreach ($this->tags[$tag] ?? [] as $key) {
            $b->delete($key);
        }
        unset($this->tags[$tag]);
    }

    public function tag(string $key, string $tag, ?string $backend = null): void
    {
        $this->tags[$tag][] = $this->modulePrefix . $key;
    }

    private function resolveBackend(?string $name): CacheBackendInterface
    {
        $backendName = $name ?? $this->defaultBackend;
        if (!isset($this->backends[$backendName])) {
            throw new \RuntimeException("Cache backend '{$backendName}' not registered");
        }
        return $this->backends[$backendName];
    }
}
