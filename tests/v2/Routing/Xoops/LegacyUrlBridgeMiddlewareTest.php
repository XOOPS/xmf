<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\Xoops;

use PHPUnit\Framework\TestCase;
use Xmf\Routing\Matcher\ArrayRouter;
use Xmf\Routing\Route;
use Xmf\Routing\RouteScope;
use Xmf\Routing\SlugResolver\ResolvedSlug;
use Xmf\Routing\SlugResolver\SlugResolverInterface;
use Xmf\Routing\Xoops\LegacyUrlBridgeMiddleware;

final class LegacyUrlBridgeMiddlewareTest extends TestCase
{
    public function testDetermineRedirectReturnsCanonicalPrettyUrl(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'xmfportal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
            scope: RouteScope::Site,
        ));

        $resolver = new StaticSlugResolver([
            'legacy-slug' => new ResolvedSlug('legacy-slug', 'xmfportal', 'page', 1, false, 'canonical-slug'),
        ]);

        $middleware = new LegacyUrlBridgeMiddleware(
            $resolver,
            $router,
            'xmfportal',
            'page',
            '/modules/xmfportal/page.php',
            'xmfportal.page.show',
        );

        $this->assertSame(
            '/canonical-slug',
            $middleware->determineRedirect('/modules/xmfportal/page.php?slug=legacy-slug'),
        );
    }

    public function testDetermineRedirectReturnsNullForWrongModuleOrMethod(): void
    {
        $router = new ArrayRouter();
        $router->add(new Route(
            name: 'xmfportal.page.show',
            path: '/{slug}',
            methods: ['GET'],
            handler: static fn(string $slug): string => $slug,
            scope: RouteScope::Site,
        ));

        $resolver = new StaticSlugResolver([
            'blog-integration' => new ResolvedSlug('blog-integration', 'xmfblog', 'post', 9, true, null),
        ]);

        $middleware = new LegacyUrlBridgeMiddleware(
            $resolver,
            $router,
            'xmfportal',
            'page',
            '/modules/xmfportal/page.php',
            'xmfportal.page.show',
        );

        $this->assertNull($middleware->determineRedirect('/modules/xmfportal/page.php?slug=blog-integration'));
        $this->assertNull($middleware->determineRedirect('/modules/xmfportal/page.php?slug=blog-integration', 'POST'));
    }
}

final class StaticSlugResolver implements SlugResolverInterface
{
    /**
     * @param array<string, ResolvedSlug> $slugs
     */
    public function __construct(private readonly array $slugs)
    {
    }

    public function resolve(string $slug): ?ResolvedSlug
    {
        return $this->slugs[$slug] ?? null;
    }

    public function publish(string $module, string $entityType, int $entityId, string $slug): void
    {
    }

    public function forget(string $module, string $entityType, int $entityId): void
    {
    }
}
