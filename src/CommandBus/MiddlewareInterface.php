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
 * Middleware that wraps command dispatch with cross-cutting concerns.
 *
 * Examples: logging, transaction management, validation, authorization.
 * Middleware receives the command and a $next callable. It MUST call
 * $next($command) to continue the pipeline (or short-circuit by not calling it).
 *
 * @tier core
 */
interface MiddlewareInterface
{
    /**
     * Process the command through this middleware.
     *
     * @param object   $command The command being dispatched
     * @param callable $next    The next handler in the pipeline
     *
     * @return mixed The result from the handler chain
     */
    public function handle(object $command, callable $next): mixed;
}
