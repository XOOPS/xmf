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

namespace Xmf\Module\Bootstrap;

use Xmf\Container\Container;

/**
 * Contract for XMF-powered module lifecycle management.
 *
 * Every XMF module should implement this interface to formalize its boot,
 * install, update, and uninstall lifecycle. The trait provides sensible
 * defaults so modules only need to override what they customize.
 *
 * Usage:
 *   class BlogModule implements ModuleBootstrapInterface {
 *       use ModuleBootstrapTrait;
 *       public function getModuleDirname(): string { return 'xmfblog'; }
 *       public function boot(Container $container): void { ... }
 *   }
 */
interface ModuleBootstrapInterface
{
    /**
     * Module directory name (e.g., 'xmfblog', 'simantz').
     */
    public function getModuleDirname(): string;

    /**
     * Register services, event listeners, and middleware.
     *
     * Called on every page load when the module is active.
     */
    public function boot(Container $container): void;

    /**
     * Run during module installation.
     *
     * Typical actions: create tables, seed defaults, register permissions.
     */
    public function onInstall(\XoopsModule $module): InstallResult;

    /**
     * Run during module update from a previous version.
     *
     * Typical actions: run migrations, update config, data transforms.
     */
    public function onUpdate(\XoopsModule $module, string $previousVersion): InstallResult;

    /**
     * Run during module uninstall.
     *
     * Typical actions: drop tables, clean up files, remove permissions.
     */
    public function onUninstall(\XoopsModule $module): InstallResult;
}
