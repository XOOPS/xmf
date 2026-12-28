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
 * Default implementations for ModuleBootstrapInterface.
 *
 * Provides no-op defaults for all lifecycle methods so that modules
 * only need to override the hooks they actually use.
 *
 * Usage:
 *   class BlogModule implements ModuleBootstrapInterface {
 *       use ModuleBootstrapTrait;
 *
 *       public function getModuleDirname(): string { return 'xmfblog'; }
 *
 *       public function boot(Container $container): void {
 *           $container->singleton('post_handler', fn() => new PostHandler(...));
 *       }
 *
 *       public function onInstall(\XoopsModule $module): InstallResult {
 *           // Run migrations, seed data, etc.
 *           return InstallResult::success('Blog module installed.');
 *       }
 *   }
 */
trait ModuleBootstrapTrait
{
    public function boot(Container $container): void
    {
        // Override to register services, event listeners, middleware.
    }

    public function onInstall(\XoopsModule $module): InstallResult
    {
        return InstallResult::success();
    }

    public function onUpdate(\XoopsModule $module, string $previousVersion): InstallResult
    {
        return InstallResult::success();
    }

    public function onUninstall(\XoopsModule $module): InstallResult
    {
        return InstallResult::success();
    }
}
