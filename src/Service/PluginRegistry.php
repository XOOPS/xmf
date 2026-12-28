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

namespace Xmf\Service;

/** @tier extended  @source Userlog  @requires PHP 8.2+ */
class PluginRegistry
{
    /** @var array<string, PluginInterface> */
    private array $plugins = [];

    /** @return list<PluginInterface> */
    public function discover(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $found = [];
        $files = glob($directory . '/*.php') ?: [];
        foreach ($files as $file) {
            $className = pathinfo($file, PATHINFO_FILENAME);
            if (!class_exists($className)) {
                require_once $file;
            }
            if (class_exists($className) && is_subclass_of($className, PluginInterface::class)) {
                /** @var PluginInterface $plugin */
                $plugin = new $className();
                $name = basename($file, '.php');
                $this->plugins[$name] = $plugin;
                $found[] = $plugin;
            }
        }

        return $found;
    }

    public function get(string $name): ?PluginInterface
    {
        return $this->plugins[$name] ?? null;
    }

    public function invalidateCache(): void
    {
        $this->plugins = [];
    }
}
