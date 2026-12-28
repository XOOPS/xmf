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
 * Resolves a command object to its handler callable.
 *
 * Implementations may use a simple map, convention-based resolution,
 * or container-based auto-wiring.
 *
 * @tier core
 */
interface HandlerResolverInterface
{
    /**
     * Resolve the handler for the given command.
     *
     * @param object $command The command to resolve a handler for
     *
     * @return callable(object): mixed The handler callable
     *
     * @throws HandlerNotFoundException When no handler is registered for the command
     */
    public function resolve(object $command): callable;
}
