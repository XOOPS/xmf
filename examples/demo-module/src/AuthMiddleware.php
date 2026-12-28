<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Http\MiddlewareInterface;

/**
 * Simple authentication middleware.
 *
 * Demonstrates: MiddlewareInterface, Pipeline middleware chain.
 * Checks for a 'user' key in the request; returns an error if missing.
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(array $request, callable $next): array
    {
        if (!isset($request['user'])) {
            return ['error' => 'Unauthorized', 'status' => 401];
        }

        return $next($request);
    }
}
