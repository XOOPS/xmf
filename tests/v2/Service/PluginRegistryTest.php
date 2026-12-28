<?php

declare(strict_types=1);

namespace Xmf\Test\Service;

use PHPUnit\Framework\TestCase;
use Xmf\Service\PluginRegistry;

final class PluginRegistryTest extends TestCase
{
    public function testDiscoverNonexistentDirectory(): void
    {
        $registry = new PluginRegistry();
        $result = $registry->discover('/nonexistent/path');
        $this->assertSame([], $result);
    }

    public function testGetReturnsNull(): void
    {
        $registry = new PluginRegistry();
        $this->assertNull($registry->get('nonexistent'));
    }

    public function testInvalidateCache(): void
    {
        $registry = new PluginRegistry();
        $registry->invalidateCache();
        $this->assertNull($registry->get('anything'));
    }
}
