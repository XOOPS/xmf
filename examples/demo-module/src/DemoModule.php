<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Cache\CacheBackendInterface;
use Xmf\Cache\CacheManager;
use Xmf\Config\ConfigManager;
use Xmf\Config\ConfigSchema;
use Xmf\Container\Container;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Http\Middleware\Pipeline;
use Xmf\Legacy\Event\PreloadEventBridge;
use Xmf\Permissions\ItemPermission;
use Xmf\Repository\Repository;
use Xmf\Service\ServiceManager;

/**
 * Module bootstrap — wires all XMF components into the DI container.
 *
 * Demonstrates: Container (factory/singleton/get/has), ListenerProvider,
 * EventBus, ConfigManager, CacheManager, Repository, Pipeline,
 * ItemPermission, ServiceManager, PreloadEventBridge.
 *
 * Call DemoModule::boot() to initialize the full application stack.
 */
class DemoModule
{
    /**
     * Bootstrap the module: reset the Container and register all services.
     */
    public static function boot(): Container
    {
        // Reset the Container singleton for clean state
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);

        $container = Container::getInstance();

        // --- Database ---
        $container->singleton('db', function () {
            return \XoopsDatabaseFactory::getDatabaseConnection();
        });

        // --- Event System ---
        $container->singleton('events', function () {
            return new ListenerProvider();
        });
        $container->singleton('event_bus', function (Container $c) {
            return new EventBus($c->get('events'));
        });

        // --- Configuration ---
        $container->singleton('config', function () {
            $config = new ConfigManager();
            $config->defineSchema(
                new ConfigSchema('module.name', 'string', 'Demo Articles'),
                new ConfigSchema('articles.per_page', 'int', 10),
                new ConfigSchema('cache.ttl', 'int', 3600),
                new ConfigSchema('api.enabled', 'bool', true),
            );
            $config->load([
                'module.name' => 'Demo Articles',
                'module' => ['name' => 'Demo Articles'],
                'articles.per_page' => 15,
                'cache.ttl' => 1800,
                'api.enabled' => true,
            ]);
            return $config;
        });

        // --- Cache ---
        $container->singleton('cache', function () {
            $cache = new CacheManager();
            $cache->registerBackend('memory', new InMemoryCache());
            $cache->setDefault('memory');
            return $cache->forModule('demo');
        });

        // --- Handlers ---
        $container->singleton('article_handler', function (Container $c) {
            return new ArticleHandler($c->get('db'));
        });
        $container->singleton('category_handler', function (Container $c) {
            return new CategoryHandler($c->get('db'));
        });

        // --- Repository ---
        $container->singleton('article_repo', function (Container $c) {
            return new Repository($c->get('article_handler'), $c->get('db'));
        });

        // --- Permissions ---
        $container->singleton('permission', function () {
            return new ItemPermission('demo', 'article_view');
        });

        // --- Service Manager ---
        $container->singleton('service_manager', function () {
            return new ServiceManager();
        });

        // --- HTTP Pipeline ---
        $container->singleton('pipeline', function () {
            $pipeline = new Pipeline();
            $pipeline->pipe(new AuthMiddleware());
            return $pipeline;
        });

        // --- API Controller ---
        $container->singleton('api_controller', function (Container $c) {
            return new ArticleApiController($c->get('article_repo'), $c->get('pipeline'));
        });

        // --- Legacy Event Bridge ---
        $container->singleton('preload_bridge', function (Container $c) {
            return new PreloadEventBridge($c->get('events'));
        });

        return $container;
    }
}

/**
 * Simple in-memory cache backend for testing and demos.
 *
 * Demonstrates: CacheBackendInterface implementation.
 */
class InMemoryCache implements CacheBackendInterface
{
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
}
