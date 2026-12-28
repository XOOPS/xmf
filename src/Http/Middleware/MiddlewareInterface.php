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
 * Typed HTTP middleware (Pillar A-2) — replaces the array-based
 * `Xmf\Http\MiddlewareInterface`, which is deprecated.
 *
 * Return a response to short-circuit, or `$next($request)` to continue —
 * pass an amended request via `$request->with(...)` for downstream state
 * (auth context, route params).
 *
 * @tier extended
 */
interface MiddlewareInterface
{
    public function process(HttpRequest $request, \Closure $next): HttpResponse;
}
