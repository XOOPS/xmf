<?php

declare(strict_types=1);

namespace Xmf\Test\Routing\Xoops;

use PHPUnit\Framework\TestCase;
use Xmf\Cache\CacheBackendInterface;
use Xmf\Cache\CacheManager;
use Xmf\Container\Container;
use Xmf\Routing\Dispatch\ControllerDispatcher;
use Xmf\Routing\RouteRegistrarInterface;
use Xmf\Routing\RouterInterface;
use Xmf\Routing\SlugResolver\SlugResolverInterface;
use Xmf\Routing\UrlGeneratorInterface;
use Xmf\Routing\Xoops\XoopsFrontController;
use Xmf\Routing\Xoops\XoopsServiceProvider;

final class XoopsServiceProviderTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $this->container = Container::getInstance();
        $this->container->singleton('db', static fn() => \XoopsSqliteDatabase::create());
        $this->container->singleton('cache_manager', function (): CacheManager {
            $cache = new CacheManager();
            $cache->registerBackend('memory', new class implements CacheBackendInterface {
                /** @var array<string, mixed> */
                private array $store = [];

                public function get(string $key, mixed $default = null): mixed
                {
                    return array_key_exists($key, $this->store) ? $this->store[$key] : $default;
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
            });

            return $cache;
        });
    }

    public function testRegisterWiresRoutingServicesAsSingletons(): void
    {
        XoopsServiceProvider::register($this->container);

        $this->assertTrue($this->container->has(RouteRegistrarInterface::class));
        $this->assertTrue($this->container->has(RouterInterface::class));
        $this->assertTrue($this->container->has(UrlGeneratorInterface::class));
        $this->assertTrue($this->container->has(SlugResolverInterface::class));
        $this->assertTrue($this->container->has(ControllerDispatcher::class));
        $this->assertTrue($this->container->has(XoopsFrontController::class));

        $routerA = $this->container->get(RouterInterface::class);
        $routerB = $this->container->get(UrlGeneratorInterface::class);
        $slugA = $this->container->get(SlugResolverInterface::class);
        $slugB = $this->container->get(SlugResolverInterface::class);

        $this->assertSame($routerA, $routerB);
        $this->assertSame($slugA, $slugB);
    }
}
