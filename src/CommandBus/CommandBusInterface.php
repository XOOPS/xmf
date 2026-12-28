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
 * Dispatches a command object to its registered handler.
 *
 * Commands are simple DTOs that describe an intention (e.g., CreatePost,
 * ApproveComment). The bus resolves the appropriate handler and executes
 * it, optionally passing through a middleware pipeline.
 *
 * @tier core
 */
interface CommandBusInterface
{
    /**
     * Dispatch a command to its handler.
     *
     * @param object $command The command DTO to dispatch
     *
     * @return mixed The result from the handler
     */
    public function dispatch(object $command): mixed;
}
