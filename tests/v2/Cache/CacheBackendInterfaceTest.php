<?php

declare(strict_types=1);

namespace Xmf\Test\Cache;

use PHPUnit\Framework\TestCase;
use Xmf\Cache\CacheBackendInterface;

final class CacheBackendInterfaceTest extends TestCase
{
    public function testInterfaceContractCanBeImplemented(): void
    {
        $backend = new class implements CacheBackendInterface {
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

        $this->assertTrue($backend->set('a', 123));
        $this->assertTrue($backend->has('a'));
        $this->assertSame(123, $backend->get('a'));
        $this->assertTrue($backend->delete('a'));
        $this->assertFalse($backend->has('a'));
        $this->assertTrue($backend->clear());
    }
}
