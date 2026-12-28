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
 * Logs command dispatch timing and outcome.
 *
 * Records the command class name, execution time in milliseconds,
 * and whether it succeeded or threw an exception.
 *
 * @tier core
 */
final class LoggingMiddleware implements MiddlewareInterface
{
    private readonly \Closure $logger;

    /**
     * @param (callable(string): void)|null $logger Custom logger, defaults to error_log()
     */
    public function __construct(?callable $logger = null)
    {
        if ($logger !== null) {
            $wrapped = $logger;
            $this->logger = static function (string $message) use ($wrapped): void {
                $wrapped($message);
            };
        } else {
            $this->logger = static function (string $message): void {
                error_log($message);
            };
        }
    }

    public function handle(object $command, callable $next): mixed
    {
        $class = get_class($command);

        ($this->logger)(sprintf('[CommandBus] Dispatching: %s', $class));

        $start = hrtime(true);

        try {
            $result = $next($command);
            $elapsed = (hrtime(true) - $start) / 1_000_000;

            ($this->logger)(sprintf(
                '[CommandBus] Completed: %s (%.2fms)',
                $class,
                $elapsed,
            ));

            return $result;
        } catch (\Throwable $e) {
            $elapsed = (hrtime(true) - $start) / 1_000_000;

            ($this->logger)(sprintf(
                '[CommandBus] Failed: %s (%.2fms) — %s: %s',
                $class,
                $elapsed,
                get_class($e),
                $e->getMessage(),
            ));

            throw $e;
        }
    }
}
