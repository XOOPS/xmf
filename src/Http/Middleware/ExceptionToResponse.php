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
 * Outermost safety net (Pillar A-2 stock set): unexpected Throwables become a
 * controlled 500 with a correlation id — never a stack trace in the body, and
 * never a blanket friendly-page conversion (§13 rejection list). Expected
 * failures should travel as Payloads/Results long before they reach here.
 *
 * @tier extended
 */
final readonly class ExceptionToResponse implements MiddlewareInterface
{
    /**
     * @param null|\Closure(string $correlationId, \Throwable $e, HttpRequest $r): void $logger
     */
    public function __construct(private ?\Closure $logger = null)
    {
    }

    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        try {
            return $next($request);
        } catch (\Throwable $e) {
            $correlationId = bin2hex(random_bytes(8));

            if ($this->logger !== null) {
                ($this->logger)($correlationId, $e, $request);
            }

            return HttpResponse::json(
                ['error' => 'Internal server error', 'correlation_id' => $correlationId],
                500,
            );
        }
    }
}
