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

use Xmf\Routing\RouteMatch;

final class NamedArgumentResolver implements ArgumentResolverInterface
{
    public function resolve(callable $callable, RouteMatch $match): array
    {
        $reflection = $this->reflectCallable($callable);
        $arguments = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof \ReflectionNamedType && $type->getName() === RouteMatch::class) {
                $arguments[] = $match;
                continue;
            }

            $name = $parameter->getName();
            if (array_key_exists($name, $match->parameters)) {
                $arguments[] = $match->parameters[$name];
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new \RuntimeException(sprintf(
                'Cannot resolve argument "%s" for route "%s"',
                $name,
                $match->route->name,
            ));
        }

        return $arguments;
    }

    private function reflectCallable(callable $callable): \ReflectionFunctionAbstract
    {
        if (is_array($callable)) {
            return new \ReflectionMethod($callable[0], $callable[1]);
        }

        if (is_string($callable) && str_contains($callable, '::')) {
            return new \ReflectionMethod($callable);
        }

        return new \ReflectionFunction(\Closure::fromCallable($callable));
    }
}
