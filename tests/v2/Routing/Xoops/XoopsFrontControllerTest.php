<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\Xoops;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Routing\Dispatch\ControllerDispatcher;
use Xmf\Routing\Dispatch\NamedArgumentResolver;
use Xmf\Routing\Matcher\ArrayRouter;
use Xmf\Routing\Route;
use Xmf\Routing\Xoops\XoopsFrontController;

final class XoopsFrontControllerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $this->container = Container::getInstance();
        $this->container->singleton(TestRouteController::class, static fn(): TestRouteController => new TestRouteController());
    }

    public function testRunDispatchesMatchingRoute(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: [TestRouteController::class, 'show'],
        ));

        $frontController = new XoopsFrontController(
            $router,
            new ControllerDispatcher($this->container, new NamedArgumentResolver()),
        );

        ob_start();
        $handled = $frontController->run('GET', '/blog-integration');
        $output = ob_get_clean();

        $this->assertTrue($handled);
        $this->assertSame('handled:blog-integration', $output);
    }

    public function testRunFailsOpenWhenNoRouteMatches(): void
    {
        $frontController = new XoopsFrontController(
            new ArrayRouter(),
            new ControllerDispatcher($this->container, new NamedArgumentResolver()),
        );

        ob_start();
        $handled = $frontController->run('GET', '/missing');
        $output = ob_get_clean();

        $this->assertFalse($handled);
        $this->assertSame('', $output);
    }
}

final class TestRouteController
{
    public function show(string $slug): string
    {
        return 'handled:' . $slug;
    }
}
