<?php

declare(strict_types=1);

namespace Xmf\Test\Cache;

use PHPUnit\Framework\TestCase;
use Xmf\Cache\CacheBackendInterface;
use Xmf\Cache\InvalidCacheKeyException;
use Xmf\Cache\Psr16CacheAdapter;

final class Psr16CacheAdapterTest extends TestCase
{
    private ArrayBackend $backend;
    private Psr16CacheAdapter $cache;

    protected function setUp(): void
    {
        $this->backend = new ArrayBackend();
        $this->cache = new Psr16CacheAdapter($this->backend);
    }

    public function testAdapterImplementsPsr16(): void
    {
        self::assertInstanceOf(\Psr\SimpleCache\CacheInterface::class, $this->cache);
    }

    public function testGetSetDeleteHasClearDelegate(): void
    {
        self::assertTrue($this->cache->set('answer', 42));
        self::assertSame(42, $this->cache->get('answer'));
        self::assertTrue($this->cache->has('answer'));
        self::assertSame('fallback', $this->cache->get('missing', 'fallback'));

        self::assertTrue($this->cache->delete('answer'));
        self::assertFalse($this->cache->has('answer'));

        $this->cache->set('a', 1);
        self::assertTrue($this->cache->clear());
        self::assertFalse($this->cache->has('a'));
    }

    public function testDateIntervalTtlConvertsToSeconds(): void
    {
        $this->cache->set('k', 'v', new \DateInterval('PT2M'));
        self::assertSame(120, $this->backend->lastTtl);

        $this->cache->set('k', 'v', 45);
        self::assertSame(45, $this->backend->lastTtl);

        $this->cache->set('k', 'v');
        self::assertNull($this->backend->lastTtl);
    }

    public function testMultiOperations(): void
    {
        self::assertTrue($this->cache->setMultiple(['a' => 1, 'b' => 2]));
        self::assertSame(['a' => 1, 'b' => 2, 'c' => null], (array) $this->cache->getMultiple(['a', 'b', 'c']));
        self::assertTrue($this->cache->deleteMultiple(['a', 'b']));
        self::assertFalse($this->cache->has('a'));
    }

    public function testReservedCharactersRejectedPerPsr16(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->cache->get('bad{key}');
    }

    public function testEmptyKeyRejected(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->cache->set('', 'x');
    }
}

final class ArrayBackend implements CacheBackendInterface
{
    /** @var array<string, mixed> */
    private array $store = [];
    public ?int $lastTtl = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store[$key] ?? $default;
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        $this->lastTtl = $ttl;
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
}
