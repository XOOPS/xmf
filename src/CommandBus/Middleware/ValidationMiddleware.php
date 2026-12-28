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
use Xmf\Validation\ValidationException;
use Xmf\Validation\ValidationResult;

/**
 * Validates commands that implement a validate() method.
 *
 * If the command has a public validate() method, it is called before
 * the handler. The method should return a ValidationResult. If the
 * result indicates failure, a ValidationException is thrown.
 *
 * Commands without a validate() method pass through unchanged.
 *
 * @tier core
 */
final class ValidationMiddleware implements MiddlewareInterface
{
    public function handle(object $command, callable $next): mixed
    {
        if (method_exists($command, 'validate')) {
            /** @var ValidationResult $result */
            $result = $command->validate();

            if ($result instanceof ValidationResult && $result->failed()) {
                throw new ValidationException($result);
            }
        }

        return $next($command);
    }
}
