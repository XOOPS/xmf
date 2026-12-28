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

namespace Xmf\CommandBus\Middleware;

use Xmf\CommandBus\MiddlewareInterface;

/**
 * Wraps command execution in a database transaction.
 *
 * Calls BEGIN before the handler, COMMIT on success, ROLLBACK on exception.
 * Accepts \XoopsDatabase via constructor (infrastructure dependency injected,
 * not imported from Xmf namespace — keeps CommandBus in Core tier).
 *
 * @tier core (interface is core; this concrete class accepts \XoopsDatabase)
 */
final class TransactionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly \XoopsDatabase $db,
    ) {
    }

    public function handle(object $command, callable $next): mixed
    {
        $this->db->exec('BEGIN');

        try {
            $result = $next($command);
            $this->db->exec('COMMIT');

            return $result;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');

            throw $e;
        }
    }
}
