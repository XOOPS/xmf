<?php

declare(strict_types=1);

namespace Xmf\Test\Routing;

use PHPUnit\Framework\TestCase;
use Xmf\Routing\Exception\MethodNotAllowed;
use Xmf\Routing\Exception\MissingRouteParameter;
use Xmf\Routing\Exception\RouteConflict;
use Xmf\Routing\Exception\RouteNotFound;
use Xmf\Routing\Matcher\ArrayRouter;
use Xmf\Routing\Route;
use Xmf\Routing\RouteContext;
use Xmf\Routing\RouteScope;
use Xmf\Routing\Support\ReservedPathRegistry;

final class ArrayRouterTest extends TestCase
{
    public function testMatchReturnsNamedParameters(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
            requirements: ['slug' => '[a-z0-9-]+'],
        ));

        $match = $router->match('GET', '/blog-integration');

        $this->assertSame('portal.page.show', $match->route->name);
        $this->assertSame('blog-integration', $match->parameters['slug']);
    }

    public function testMethodNotAllowedCollectsAllowedMethods(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
        ));

        $this->expectException(MethodNotAllowed::class);
        $this->expectExceptionMessage('Allowed: GET');

        $router->match('POST', '/blog-integration');
    }

    public function testGenerateUsesDefaultsAndAbsoluteContext(): void
    {
        $router = new ArrayRouter(defaultContext: new RouteContext(
            basePath: '',
            host: 'example.com',
            scheme: 'https',
        ));
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
            defaults: ['slug' => 'welcome'],
        ));

        $this->assertSame('/welcome', $router->generate('portal.page.show'));
        $this->assertSame('https://example.com/welcome', $router->generate('portal.page.show', absolute: true));
    }

    public function testGenerateThrowsForMissingParameter(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
        ));

        $this->expectException(MissingRouteParameter::class);

        $router->generate('portal.page.show');
    }

    public function testRejectsRouteConflicts(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
        ));

        $this->expectException(RouteConflict::class);

        $router->add(new Route(
            name: 'portal.page.show.duplicate',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
        ));
    }

    public function testReservedPathsDoNotMatchDynamicSiteRoutes(): void
    {
        $router = new ArrayRouter(new ReservedPathRegistry());
        $router->add(new Route(
            name: 'portal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
            scope: RouteScope::Site,
        ));

        $this->expectException(RouteNotFound::class);

        $router->match('GET', '/modules');
    }

    public function testRejectsStaticReservedSiteRouteRegistration(): void
    {
        $router = new ArrayRouter(new ReservedPathRegistry());

        $this->expectException(RouteConflict::class);

        $router->add(new Route(
            name: 'portal.modules.bad',
            path: '/modules',
            methods: ['GET'],
            handler: static fn(): string => 'bad',
            scope: RouteScope::Site,
        ));
    }
}
