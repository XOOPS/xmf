<?php

declare(strict_types=1);

namespace Xmf\Test\Routing;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Routing\Dispatch\ControllerDispatcher;
use Xmf\Routing\Dispatch\NamedArgumentResolver;
use Xmf\Routing\Route;
use Xmf\Routing\RouteMatch;

final class ControllerDispatcherTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);
        $this->container = Container::getInstance();
    }

    public function testDispatchesContainerBackedControllerByNamedArguments(): void
    {
        $this->container->singleton(TestDispatchController::class, static fn(Container $c): TestDispatchController => new TestDispatchController());
        $dispatcher = new ControllerDispatcher($this->container, new NamedArgumentResolver());

        $result = $dispatcher->dispatch(new RouteMatch(
            new Route(
                name: 'portal.page.show',
                path: '/{slug}',
                methods: ['GET'],
                handler: [TestDispatchController::class, 'show'],
            ),
            ['slug' => 'welcome'],
        ));

        $this->assertSame('portal.page.show:welcome', $result);
    }

    public function testDispatchesClosureHandlers(): void
    {
        $dispatcher = new ControllerDispatcher($this->container, new NamedArgumentResolver());

        $result = $dispatcher->dispatch(new RouteMatch(
            new Route(
                name: 'portal.page.echo',
                path: '/{slug}',
                methods: ['GET'],
                handler: static fn(string $slug): string => 'closure:' . $slug,
            ),
            ['slug' => 'blog-integration'],
        ));

        $this->assertSame('closure:blog-integration', $result);
    }
}

final class TestDispatchController
{
    public function show(string $slug, RouteMatch $match): string
    {
        return $match->route->name . ':' . $slug;
    }
}
