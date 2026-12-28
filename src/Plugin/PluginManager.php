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

namespace Xmf\Plugin;

use Xmf\Container\Container;
use Xmf\Event\ListenerProvider;

/**
 * Attribute-driven plugin manager with dependency resolution.
 * Lifecycle: discover → validate → resolve deps → initialize → boot.
 *
 * @tier     api
 * @requires PHP 8.4+
 */
final class PluginManager
{
    /** @var array<string, PluginInterface> */
    private array $plugins = [];

    public function __construct(private readonly Container $container, private readonly ListenerProvider $events)
    {
    }
    public function discover(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = glob($directory . '/*.php') ?: [];
        foreach ($files as $file) {
            $className = pathinfo($file, PATHINFO_FILENAME);
            if (!class_exists($className)) {
                require_once $file;
            }

            if (class_exists($className)) {
                $ref = new \ReflectionClass($className);
                if ($ref->implementsInterface(PluginInterface::class) && !$ref->isAbstract()) {
                    /** @var PluginInterface $plugin */
                    $plugin = new $className();
                    $name = $ref->getShortName();
                    $this->plugins[$name] = $plugin;
                    $plugin->initialize($this->container);
                    $this->wireAttributes($ref);
                }
            }
        }
    }

    public function boot(): void
    {
        foreach ($this->plugins as $plugin) {
            $plugin->boot($this->container);
        }
    }

    /**
     * @return array<string, PluginInterface>
     */
    public function getPlugins(): array
    {
        return $this->plugins;
    }

    private function wireAttributes(\ReflectionClass $ref): void
    {
        foreach ($ref->getMethods() as $method) {
            $attrs = $method->getAttributes(EventListener::class);
            foreach ($attrs as $attr) {
                $instance = $attr->newInstance();
                $this->events->addListener(
                    $instance->event,
                    \Closure::fromCallable([$this->plugins[$ref->getShortName()] ?? null, $method->getName()]),
                    $instance->priority,
                );
            }
        }
    }
}
