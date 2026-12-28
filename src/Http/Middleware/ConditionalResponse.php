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

namespace Xmf\Http\Middleware;

use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;

/**
 * Conditional response middleware (Pillar A-2 performance set) —
 * ETag/304 negotiation plus a Server-Timing header for downstream
 * application latency.
 *
 * @tier extended
 */
final readonly class ConditionalResponse implements MiddlewareInterface
{
    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        $t0 = hrtime(true);
        $response = $next($request);
        $appMs = (hrtime(true) - $t0) / 1e6;
        $response = $response->withHeader('Server-Timing', sprintf('app;dur=%.1f', $appMs));

        if (200 === $response->status && is_string($response->body)) {
            $etag = '"' . hash('xxh128', $response->body) . '"';
            if ($request->header('If-None-Match') === $etag) {
                return new HttpResponse(304, null, ['ETag' => $etag]);
            }
            return $response->withHeader('ETag', $etag);
        }

        return $response;
    }
}
