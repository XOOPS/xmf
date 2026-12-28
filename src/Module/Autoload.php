<?php

declare(strict_types=1);

namespace Xmf\Module;

/**
 * Minimal PSR-4-style autoloader registrar for a single module namespace.
 *
 * Replaces the ~20-line hand-rolled `spl_autoload_register` closure every
 * XOOPS module shipped in `include/autoload.php`:
 *
 *   \Xmf\Module\Autoload::register('XoopsModules\\Simbilling\\', dirname(__DIR__) . '/src');
 *
 * Load order: this class must be autoloadable (XMF is on the global classmap
 * during XOOPS bootstrap) before a module's `include/autoload.php` runs — which
 * is always the case, since that file is required from `include/common.php`
 * (or a test bootstrap) only after core/composer boot.
 */
final class Autoload
{
    /**
     * @param string $namespacePrefix fully-qualified prefix WITH trailing
     *                                 separator, e.g. 'XoopsModules\\Simbilling\\'
     * @param string $baseDir         directory mapped to the prefix, e.g.
     *                                 dirname(__DIR__) . '/src'
     */
    public static function register(string $namespacePrefix, string $baseDir): void
    {
        $baseDir = rtrim($baseDir, '/\\') . '/';

        spl_autoload_register(static function (string $class) use ($namespacePrefix, $baseDir): void {
            if (strncmp($class, $namespacePrefix, strlen($namespacePrefix)) !== 0) {
                return;
            }

            $relative = substr($class, strlen($namespacePrefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
