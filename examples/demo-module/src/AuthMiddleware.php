<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\MiddlewareInterface;

/**
 * Simple authentication middleware.
 *
 * Demonstrates: MiddlewareInterface, Pipeline middleware chain.
 * Checks for a 'user' attribute of the request; returns an error if missing.
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        if ($request->attribute('user') === null) {
            return HttpResponse::json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
