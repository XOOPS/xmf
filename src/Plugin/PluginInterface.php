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

/** @tier api  @requires PHP 8.4+ */
interface PluginInterface
{
    public function initialize(Container $container): void;
    public function boot(Container $container): void;
}
