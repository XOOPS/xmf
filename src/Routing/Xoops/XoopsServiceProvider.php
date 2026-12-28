<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Routing\Xoops;

use Xmf\Cache\CacheManager;
use Xmf\Container\Container;
use Xmf\Routing\Dispatch\ArgumentResolverInterface;
use Xmf\Routing\Dispatch\ControllerDispatcher;
use Xmf\Routing\Dispatch\NamedArgumentResolver;
use Xmf\Routing\Matcher\ArrayRouter;
use Xmf\Routing\RouteContext;
use Xmf\Routing\RouteRegistrarInterface;
use Xmf\Routing\RouterInterface;
use Xmf\Routing\SlugResolver\CachedSlugResolver;
use Xmf\Routing\SlugResolver\DbSlugResolver;
use Xmf\Routing\SlugResolver\SlugResolverInterface;
use Xmf\Routing\Support\ReservedPathRegistry;
use Xmf\Routing\UrlGeneratorInterface;

final class XoopsServiceProvider
{
    public static function register(Container $container): void
    {
        if (!$container->has('routing.reserved_paths')) {
            $container->singleton('routing.reserved_paths', static fn(): ReservedPathRegistry => new ReservedPathRegistry());
        }

        if (!$container->has('routing.context')) {
            $container->singleton('routing.context', static fn(): RouteContext => self::buildContext());
        }

        if (!$container->has('routing.router')) {
            $container->singleton('routing.router', static function (Container $c): ArrayRouter {
                return new ArrayRouter(
                    $c->get('routing.reserved_paths'),
                    $c->get('routing.context'),
                );
            });
        }

        if (!$container->has(RouteRegistrarInterface::class)) {
            $container->singleton(RouteRegistrarInterface::class, static fn(Container $c): RouteRegistrarInterface => $c->get('routing.router'));
        }
        if (!$container->has(RouterInterface::class)) {
            $container->singleton(RouterInterface::class, static fn(Container $c): RouterInterface => $c->get('routing.router'));
        }
        if (!$container->has(UrlGeneratorInterface::class)) {
            $container->singleton(UrlGeneratorInterface::class, static fn(Container $c): UrlGeneratorInterface => $c->get('routing.router'));
        }

        if (!$container->has(ArgumentResolverInterface::class)) {
            $container->singleton(ArgumentResolverInterface::class, static fn(): ArgumentResolverInterface => new NamedArgumentResolver());
        }

        if (!$container->has(ControllerDispatcher::class)) {
            $container->singleton(ControllerDispatcher::class, static function (Container $c): ControllerDispatcher {
                return new ControllerDispatcher($c, $c->get(ArgumentResolverInterface::class));
            });
        }

        if (!$container->has('routing.slug_resolver')) {
            $container->singleton('routing.slug_resolver', static function (Container $c): SlugResolverInterface {
                $cache = self::resolveCache($c);

                return new CachedSlugResolver(
                    new DbSlugResolver($c->get('db')),
                    $cache,
                );
            });
        }
        if (!$container->has(SlugResolverInterface::class)) {
            $container->singleton(SlugResolverInterface::class, static fn(Container $c): SlugResolverInterface => $c->get('routing.slug_resolver'));
        }

        if (!$container->has(XoopsFrontController::class)) {
            $container->singleton(XoopsFrontController::class, static function (Container $c): XoopsFrontController {
                return new XoopsFrontController(
                    $c->get(RouterInterface::class),
                    $c->get(ControllerDispatcher::class),
                );
            });
        }
    }

    private static function buildContext(): RouteContext
    {
        $url = defined('XOOPS_URL') ? (string) XOOPS_URL : '';
        $parsed = $url !== '' ? parse_url($url) : false;

        return new RouteContext(
            basePath: is_array($parsed) ? rtrim((string) ($parsed['path'] ?? ''), '/') : '',
            host: is_array($parsed) ? (string) ($parsed['host'] ?? '') : '',
            scheme: is_array($parsed) ? (string) ($parsed['scheme'] ?? 'https') : 'https',
        );
    }

    private static function resolveCache(Container $container): ?CacheManager
    {
        $cache = null;
        if ($container->has('cache_manager')) {
            $cache = $container->get('cache_manager');
        } elseif ($container->has('cache')) {
            $cache = $container->get('cache');
        }

        if (!$cache instanceof CacheManager) {
            return null;
        }

        return $cache->forModule('routing');
    }
}
