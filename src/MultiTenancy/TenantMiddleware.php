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

namespace Xmf\MultiTenancy;

/**
 * Command middleware that validates tenant-scoped commands.
 *
 * If the command implements TenantScopedCommand, this middleware checks that
 * its tenant matches the current TenantContext. Non-tenant-scoped commands
 * pass through unchanged.
 *
 * Usage as a callable middleware in a pipeline:
 *   $middleware = new TenantMiddleware($context);
 *   $result = $middleware->handle($command, fn($cmd) => $handler->execute($cmd));
 *
 * @tier extended
 */
final readonly class TenantMiddleware
{
    public function __construct(
        private TenantContext $context,
    ) {
    }

    /**
     * Validate tenant scope and delegate to the next handler.
     *
     * @param object   $command The command to validate
     * @param callable $next    The next handler in the chain: fn(object): mixed
     *
     * @throws TenantMismatchException if command tenant does not match context
     */
    public function handle(object $command, callable $next): mixed
    {
        if ($command instanceof TenantScopedCommand && $this->context->isMultiTenant()) {
            $expected = $this->context->current();
            $actual = $command->getTenantId();

            if (!$expected->equals($actual)) {
                throw TenantMismatchException::create($expected, $actual);
            }
        }

        return $next($command);
    }
}
