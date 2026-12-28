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

namespace Xmf\Http;

/**
 * @tier extended  @requires PHP 8.1+
 *
 * @deprecated since 2.0 — the array envelope (and its undocumented
 *             `['response' => …]` short-circuit convention) is replaced by
 *             the typed {@see \Xmf\Http\Middleware\MiddlewareInterface}
 *             over {@see \Xmf\Http\Message\HttpRequest} /
 *             {@see \Xmf\Http\Message\HttpResponse}.
 */
interface MiddlewareInterface
{
    public function process(array $request, callable $next): array;
}
