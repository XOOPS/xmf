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

namespace Xmf\Routing;

final readonly class Route
{
    /**
     * @param list<string>            $methods
     * @param array<string, mixed>    $defaults
     * @param array<string, string>   $requirements
     * @param list<string>            $middleware
     * @param array<string, mixed>    $options
     */
    public function __construct(
        public string $name,
        public string $path,
        public array $methods,
        public mixed $handler,
        public RouteScope $scope = RouteScope::Module,
        public array $defaults = [],
        public array $requirements = [],
        public array $middleware = [],
        public array $options = [],
    ) {
    }
}
