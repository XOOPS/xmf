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

namespace Xmf\Module\Discovery;

use Xmf\Module\Bootstrap\ModuleBootstrapInterface;

/**
 * Discovers modules that implement ModuleBootstrapInterface.
 *
 * Scans the modules directory for bootstrap classes following the convention:
 *   modules/{dirname}/src/{Dirname}Module.php
 *
 * The class must implement ModuleBootstrapInterface.
 *
 * Usage:
 *   $discovery = new ModuleDiscovery('/path/to/modules');
 *   $modules = $discovery->discover();
 *   // Returns: ['xmfblog' => XmfBlog\BlogModule instance, ...]
 *
 * @tier 3 (infrastructure — filesystem I/O)
 */
final class ModuleDiscovery
{
    public function __construct(
        private readonly string $modulesPath,
    ) {
    }

    /**
     * Discover all modules with bootstrap classes.
     *
     * @return array<string, ModuleBootstrapInterface> dirname => bootstrap instance
     */
    public function discover(): array
    {
        $modules = [];

        if (!is_dir($this->modulesPath)) {
            return $modules;
        }

        $dirs = @scandir($this->modulesPath);
        if ($dirs === false) {
            return $modules;
        }

        foreach ($dirs as $dirname) {
            if ($dirname === '.' || $dirname === '..') {
                continue;
            }

            $dirPath = $this->modulesPath . '/' . $dirname;
            if (!is_dir($dirPath)) {
                continue;
            }

            $bootstrap = $this->findBootstrapClass($dirname, $dirPath);
            if ($bootstrap !== null) {
                $modules[$dirname] = $bootstrap;
            }
        }

        return $modules;
    }

    /**
     * Try to find and instantiate a bootstrap class for a module.
     */
    private function findBootstrapClass(string $dirname, string $dirPath): ?ModuleBootstrapInterface
    {
        // Convention: {Dirname}Module.php in src/
        $className = ucfirst($dirname) . 'Module';
        $namespace = ucfirst($dirname);
        $fqcn = $namespace . '\\' . $className;

        $filePath = $dirPath . '/src/' . $className . '.php';
        if (!file_exists($filePath)) {
            return null;
        }

        // Load the autoloader if present
        $autoloader = $dirPath . '/autoload.php';
        if (file_exists($autoloader)) {
            require_once $autoloader;
        }

        // Check if class exists after autoloading
        if (!class_exists($fqcn, true)) {
            return null;
        }

        $ref = new \ReflectionClass($fqcn);
        if (!$ref->implementsInterface(ModuleBootstrapInterface::class)) {
            return null;
        }

        if (!$ref->isInstantiable()) {
            return null;
        }

        /** @var ModuleBootstrapInterface $instance */
        $instance = $ref->newInstance();

        return $instance;
    }
}
