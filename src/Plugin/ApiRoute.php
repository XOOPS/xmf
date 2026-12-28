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

/** @tier api  @requires PHP 8.4+ */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ApiRoute
{
    public function __construct(public readonly string $path, public readonly string $method = 'GET', public readonly ?string $middleware = null)
    {
    }
}
