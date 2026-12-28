<?php

declare(strict_types=1);

namespace Xmf\Test\Cache;

use PHPUnit\Framework\TestCase;
use Xmf\Cache\CacheBackendInterface;
use Xmf\Cache\CacheManager;

final class CacheManagerTest extends TestCase
{
    private CacheManager $cache;
    private CacheBackendInterface $backend;

    protected function setUp(): void
    {
        $this->cache = new CacheManager();
        $this->backend = new class implements CacheBackendInterface {
            /** @var array<string, mixed> */
            private array $store = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->store[$key] ?? $default;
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
        };
        $this->cache->registerBackend('memory', $this->backend);
    }

    public function testSetAndGet(): void
    {
        $this->cache->set('key', 'value');
        $this->assertSame('value', $this->cache->get('key'));
    }

    public function testGetDefault(): void
    {
        $this->assertSame('default', $this->cache->get('missing', 'default'));
    }

    public function testDelete(): void
    {
        $this->cache->set('key', 'value');
        $this->assertTrue($this->cache->delete('key'));
        $this->assertNull($this->cache->get('key'));
    }

    public function testRemember(): void
    {
        $callCount = 0;
        $value = $this->cache->remember('computed', 60, function () use (&$callCount) {
            $callCount++;
            return 'result';
        });
        $this->assertSame('result', $value);
        $this->assertSame(1, $callCount);

        // Second call should use cache
        $value = $this->cache->remember('computed', 60, function () use (&$callCount) {
            $callCount++;
            return 'new result';
        });
        $this->assertSame('result', $value);
        $this->assertSame(1, $callCount);
    }

    public function testForModule(): void
    {
        $module = $this->cache->forModule('mymodule');
        $module->set('key', 'value');
        $this->assertSame('value', $module->get('key'));
        // Original cache doesn't see the module-prefixed key
        $this->assertNull($this->cache->get('key'));
    }

    public function testSetDefault(): void
    {
        $this->cache->registerBackend('other', $this->backend);
        $this->cache->setDefault('other');
        $this->cache->set('key', 'value');
        $this->assertSame('value', $this->cache->get('key'));
    }

    public function testSetDefaultThrowsOnMissing(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->cache->setDefault('nonexistent');
    }

    public function testTagInvalidation(): void
    {
        $this->cache->set('post:1', 'data1');
        $this->cache->set('post:2', 'data2');
        $this->cache->tag('post:1', 'posts');
        $this->cache->tag('post:2', 'posts');

        $this->cache->invalidateTag('posts');

        $this->assertNull($this->cache->get('post:1'));
        $this->assertNull($this->cache->get('post:2'));
    }
}
