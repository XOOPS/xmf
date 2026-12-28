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

namespace Xmf\Convention;

/**
 * Registry of module naming and discovery conventions.
 *
 * Provides centralized access to NamingConvention and DiscoveryConvention
 * instances for registered modules. Avoids repeated construction and
 * ensures consistent naming across the application.
 *
 * Usage:
 *   $registry = new ConventionRegistry('/path/to/modules');
 *   $registry->register('xmfblog');
 *
 *   $naming = $registry->naming('xmfblog');
 *   $discovery = $registry->discovery('xmfblog');
 */
final class ConventionRegistry
{
    /** @var array<string, NamingConvention> */
    private array $namingCache = [];

    /** @var array<string, DiscoveryConvention> */
    private array $discoveryCache = [];

    /** @var list<string> */
    private array $registered = [];

    public function __construct(
        private readonly string $modulesBasePath,
    ) {
    }

    /**
     * Register a module dirname.
     */
    public function register(string $dirname): void
    {
        $dirname = strtolower($dirname);
        if (!in_array($dirname, $this->registered, true)) {
            $this->registered[] = $dirname;
        }
    }

    /**
     * Check if a module is registered.
     */
    public function isRegistered(string $dirname): bool
    {
        return in_array(strtolower($dirname), $this->registered, true);
    }

    /**
     * Get all registered module dirnames.
     *
     * @return list<string>
     */
    public function all(): array
    {
        return $this->registered;
    }

    /**
     * Get naming conventions for a module.
     */
    public function naming(string $dirname): NamingConvention
    {
        $dirname = strtolower($dirname);

        return $this->namingCache[$dirname] ??= new NamingConvention($dirname);
    }

    /**
     * Get discovery conventions for a module.
     */
    public function discovery(string $dirname): DiscoveryConvention
    {
        $dirname = strtolower($dirname);
        $modulePath = $this->modulesBasePath . '/' . $dirname;

        return $this->discoveryCache[$dirname] ??= new DiscoveryConvention(
            $modulePath,
            $this->naming($dirname),
        );
    }
}
