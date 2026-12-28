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

namespace Xmf\Routing\Dispatch;

use Xmf\Container\Container;
use Xmf\Routing\RouteMatch;

final class ControllerDispatcher
{
    public function __construct(
        private readonly Container $container,
        private readonly ArgumentResolverInterface $arguments,
    ) {
    }

    public function dispatch(RouteMatch $match): mixed
    {
        $callable = $this->resolveHandler($match);
        $arguments = $this->arguments->resolve($callable, $match);

        return $callable(...$arguments);
    }

    private function resolveHandler(RouteMatch $match): callable
    {
        $handler = $match->route->handler;

        if (is_array($handler)
            && count($handler) === 2
            && is_string($handler[0])
            && is_string($handler[1])
        ) {
            $controller = $this->container->has($handler[0])
                ? $this->container->get($handler[0])
                : new $handler[0]();

            return [$controller, $handler[1]];
        }

        if (is_callable($handler)) {
            return $handler;
        }

        throw new \RuntimeException(sprintf(
            'Unsupported route handler for "%s"',
            $match->route->name,
        ));
    }
}
