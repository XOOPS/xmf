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
 * What GuestPageCache and GuestFragmentCache have in common: give the answer that was kept, or keep a new one.
 *
 * An answer for one visitor only is never kept and never given to others, see HttpResponse::isPrivate().
 *
 * @internal
 */
trait AnswersGuestsFromCache
{
    private function answer(string $key, HttpRequest $request, \Closure $next): HttpResponse
    {
        $kept = $this->cache->get($key);
        if (is_array($kept) && is_int($kept['status'] ?? null) && is_string($kept['body'] ?? null) && is_array($kept['headers'] ?? null)) {
            /** @var array<string, string> $headers */
            $headers  = $kept['headers'];
            $response = new HttpResponse($kept['status'], $kept['body'], $headers + ['X-Cache' => 'HIT']);
            if (!$response->isPrivate()) {
                return $response;
            }
        }

        /** @var HttpResponse $response */
        $response = $next($request);

        if (200 === $response->status && is_string($response->body) && !$response->isPrivate()) {
            $this->cache->set($key, [
                'status' => 200,
                'body' => $response->body,
                'headers' => $response->headers,
            ], $this->ttl);
        }

        return $response->withHeader('X-Cache', 'MISS');
    }
}
