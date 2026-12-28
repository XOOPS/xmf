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

namespace Xmf\CommandBus;

/**
 * Maps command class names to handler callables.
 *
 * Handlers can be:
 * - Direct callables: fn(CreatePost $cmd) => ...
 * - Zero-arg factory closures: fn() => new CreatePostHandler() (resolved + cached on first use)
 *
 * @tier core
 */
final class MapHandlerResolver implements HandlerResolverInterface
{
    /** @var array<class-string, callable> */
    private array $handlers;

    /** @var array<class-string, callable> Cache of resolved factory results */
    private array $resolved = [];

    /**
     * @param array<class-string, callable> $handlers Initial handler map
     */
    public function __construct(array $handlers = [])
    {
        $this->handlers = $handlers;
    }

    /**
     * Register a handler for a command class.
     *
     * @param class-string $commandClass The command FQCN
     * @param callable     $handler      Handler callable or zero-arg factory
     */
    public function register(string $commandClass, callable $handler): void
    {
        $this->handlers[$commandClass] = $handler;
        // Clear cached resolution if re-registering
        unset($this->resolved[$commandClass]);
    }

    /**
     * Resolve the handler for the given command.
     *
     * If the registered callable is a zero-argument Closure (factory pattern),
     * it is invoked once and the result is cached as the actual handler.
     *
     * @throws HandlerNotFoundException When no handler is registered
     */
    public function resolve(object $command): callable
    {
        $class = get_class($command);

        if (isset($this->resolved[$class])) {
            return $this->resolved[$class];
        }

        if (!isset($this->handlers[$class])) {
            throw HandlerNotFoundException::forCommand($command);
        }

        $handler = $this->handlers[$class];

        // Check if this is a zero-arg factory Closure
        if ($handler instanceof \Closure) {
            $ref = new \ReflectionFunction($handler);
            $params = $ref->getParameters();

            // Zero-arg closure = factory pattern: invoke to get the real handler
            if ($params === []) {
                $resolved = $handler();
                if (!is_callable($resolved)) {
                    throw new \LogicException(sprintf(
                        'Factory for command %s must return a callable, got %s',
                        $class,
                        get_debug_type($resolved),
                    ));
                }
                $this->resolved[$class] = $resolved;

                return $this->resolved[$class];
            }
        }

        // Direct callable — cache and return
        $this->resolved[$class] = $handler;

        return $handler;
    }
}
