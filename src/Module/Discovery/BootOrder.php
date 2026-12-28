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

/**
 * Topological sort of module dependencies.
 *
 * Given a dependency graph (module → list of required modules),
 * produces a safe boot order. Detects circular dependencies.
 *
 * Usage:
 *   $order = BootOrder::resolve([
 *       'invoicing' => ['core'],
 *       'core' => [],
 *       'reports' => ['invoicing', 'core'],
 *   ]);
 *   // Returns: ['core', 'invoicing', 'reports']
 *
 * @tier 1 (core — pure algorithm, zero deps)
 */
final class BootOrder
{
    /**
     * Resolve module boot order via topological sort.
     *
     * @param array<string, list<string>> $dependencies module => required modules
     * @return list<string> Modules in safe boot order
     *
     * @throws \RuntimeException on circular dependency
     */
    public static function resolve(array $dependencies): array
    {
        $sorted = [];
        $visited = [];
        $inStack = [];

        foreach (array_keys($dependencies) as $module) {
            if (!isset($visited[$module])) {
                self::visit($module, $dependencies, $visited, $inStack, $sorted);
            }
        }

        return $sorted;
    }

    /**
     * DFS visit for topological sort.
     *
     * @param array<string, list<string>> $dependencies
     * @param array<string, bool> $visited
     * @param array<string, bool> $inStack
     * @param list<string> $sorted
     *
     * @throws \RuntimeException on cycle detection
     */
    private static function visit(
        string $module,
        array $dependencies,
        array &$visited,
        array &$inStack,
        array &$sorted,
    ): void {
        if (isset($inStack[$module])) {
            throw new \RuntimeException(
                "Circular dependency detected involving module '{$module}'.",
            );
        }

        if (isset($visited[$module])) {
            return;
        }

        $inStack[$module] = true;

        foreach ($dependencies[$module] ?? [] as $dep) {
            self::visit($dep, $dependencies, $visited, $inStack, $sorted);
        }

        unset($inStack[$module]);
        $visited[$module] = true;
        $sorted[] = $module;
    }
}
