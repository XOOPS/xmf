<?php

declare(strict_types=1);

namespace Xmf\Test\Plugin;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Event\ListenerProvider;
use Xmf\Plugin\PluginManager;

final class PluginManagerTest extends TestCase
{
    public function testDiscoverNonexistentDirectory(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $container = Container::getInstance();
        $events = new ListenerProvider();
        $manager = new PluginManager($container, $events);

        $manager->discover('/nonexistent/path');
        // No exception
        $this->assertTrue(true);
    }

    public function testBootWithNoPlugins(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $container = Container::getInstance();
        $events = new ListenerProvider();
        $manager = new PluginManager($container, $events);

        $manager->boot();
        // No exception
        $this->assertTrue(true);
    }
}
