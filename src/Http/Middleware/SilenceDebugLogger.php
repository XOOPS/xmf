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
 * SilenceDebugLogger — always first in a fragment pipeline. The XOOPS debug
 * logger appends its HTML/JS panel to the response at shutdown; left active,
 * it corrupts theme-less fragment responses (htmx swaps, Alpine partials,
 * plain JSON/HTML AJAX) by tacking markup onto the end of the body.
 *
 * @tier extended
 */
final readonly class SilenceDebugLogger implements MiddlewareInterface
{
    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        if (isset($GLOBALS['xoopsLogger'])) {
            $GLOBALS['xoopsLogger']->activated = false;
        }

        return $next($request);
    }
}
