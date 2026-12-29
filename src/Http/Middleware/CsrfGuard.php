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
 * CsrfGuard — rejects any non-GET request that fails the injected token
 * check. GET requests are never mutating, so they pass through untouched.
 * The token comes from the header `X-XOOPS-TOKEN`, or from the field
 * `XOOPS_TOKEN_REQUEST` that every form of XOOPS has.
 *
 * @tier extended
 */
final readonly class CsrfGuard implements MiddlewareInterface
{
    public function __construct(
        private CsrfCheckerInterface $security,
    ) {
    }

    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        if (!$request->isMethod('GET') && !$this->security->check(true, $this->token($request))) {
            return new HttpResponse(403, 'Invalid token', ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        return $next($request);
    }

    private function token(HttpRequest $request): string
    {
        $token = $request->header('X-XOOPS-TOKEN') ?? $request->body['XOOPS_TOKEN_REQUEST'] ?? '';

        return is_string($token) ? $token : '';
    }
}
