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

namespace Xmf\Media;

/**
 * Registry of named image size definitions.
 *
 * Modules register sizes at boot time. MediaManager consults the
 * registry when generating derivatives via getDerivativeUrl().
 *
 * Singleton pattern (matches Container). Use clear() for test isolation.
 *
 * Usage:
 *   $registry = ImageSizeRegistry::getInstance();
 *   $registry->register(new ImageSizeConfig('card', 400, 300, 'crop'));
 *   $registry->register(new ImageSizeConfig('hero', 1200, null, 'fit', null, 'webp'));
 *   $config = $registry->get('card');
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
class ImageSizeRegistry
{
    private static ?self $instance = null;
/** @var array<string, ImageSizeConfig> */
    private array $sizes = [];
    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Register a named image size.
     *
     * @throws \RuntimeException if a size with the same name is already registered
     */
    public function register(ImageSizeConfig $config): void
    {
        if (isset($this->sizes[$config->name])) {
            throw new \RuntimeException("Image size '{$config->name}' is already registered");
        }

        $this->sizes[$config->name] = $config;
    }

    /**
     * Get a size config by name.
     */
    public function get(string $name): ?ImageSizeConfig
    {
        return $this->sizes[$name] ?? null;
    }

    /**
     * Check whether a named size is registered.
     */
    public function has(string $name): bool
    {
        return isset($this->sizes[$name]);
    }

    /**
     * Get all registered size names.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->sizes);
    }

    /**
     * Remove all registered sizes. Used for test isolation.
     */
    public function clear(): void
    {
        $this->sizes = [];
    }
}
