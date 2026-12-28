<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\Xoops\Smarty;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Routing\Matcher\ArrayRouter;
use Xmf\Routing\Route;
use Xmf\Routing\RouteContext;
use Xmf\Routing\RouteScope;
use Xmf\Routing\UrlGeneratorInterface;
use Xmf\Routing\Xoops\Smarty\SmartyRoutePlugin;

final class SmartyRoutePluginTest extends TestCase
{
    protected function setUp(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $container = Container::getInstance();
        $container->singleton(UrlGeneratorInterface::class, static function (): UrlGeneratorInterface {
            $router = new ArrayRouter(defaultContext: new RouteContext('', 'example.com', 'https'));
            $router->add(new Route(
                name: 'xmfportal.page.show',
                path: '/{slug}',
                methods: ['GET'],
                handler: static fn(string $slug): string => $slug,
                scope: RouteScope::Site,
            ));

            return $router;
        });
    }

    public function testRenderBuildsRelativeAndAbsoluteUrls(): void
    {
        $this->assertSame(
            '/blog-integration',
            SmartyRoutePlugin::render(['name' => 'xmfportal.page.show', 'slug' => 'blog-integration'], new \stdClass()),
        );

        $this->assertSame(
            'https://example.com/blog-integration',
            SmartyRoutePlugin::render(['name' => 'xmfportal.page.show', 'slug' => 'blog-integration', 'absolute' => true], new \stdClass()),
        );
    }
}
