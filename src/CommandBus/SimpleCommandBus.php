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
 * Command bus with middleware pipeline support.
 *
 * Middleware is executed in registration order (first registered = outermost).
 * The innermost callable resolves the command handler and invokes it.
 *
 * Pipeline pattern mirrors Xmf\Http\Pipeline: array_reduce over array_reverse.
 *
 * @tier core
 */
final class SimpleCommandBus implements CommandBusInterface
{
    /** @var list<MiddlewareInterface> */
    private readonly array $middleware;

    public function __construct(
        private readonly HandlerResolverInterface $resolver,
        MiddlewareInterface ...$middleware,
    ) {
        $this->middleware = array_values($middleware);
    }

    /**
     * Dispatch a command through the middleware pipeline to its handler.
     */
    public function dispatch(object $command): mixed
    {
        // The innermost callable resolves and invokes the handler
        $core = fn(object $cmd): mixed => ($this->resolver->resolve($cmd))($cmd);

        // Build the pipeline: middleware wraps core, outermost first
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            static fn(callable $next, MiddlewareInterface $mw): \Closure =>
                static fn(object $cmd): mixed => $mw->handle($cmd, $next),
            $core,
        );

        return $pipeline($command);
    }
}
