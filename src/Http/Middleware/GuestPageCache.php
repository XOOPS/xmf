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

use Psr\SimpleCache\CacheInterface;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;

/**
 * Guest full-page cache (Pillar A-2 performance set) — the flagship
 * full-page cache for anonymous traffic.
 *
 * Caches only guest (anonymous) GET requests: the real bootstrap gates this
 * by setting the `is_guest` request attribute, so this middleware never
 * caches when a session cookie is present — it stays pure and testable by
 * depending on that attribute rather than inspecting cookies itself.
 * Every address has its own entry, separate for each host name. A module can set the `uri` attribute to
 * choose another name for the page, for example without tracking parameters.
 * An answer for one visitor only is never kept, see HttpResponse::isPrivate().
 * Invalidation rides the EventBus (see PurgePageCache convention).
 *
 * @tier extended
 */
final readonly class GuestPageCache implements MiddlewareInterface
{
    public function __construct(
        private CacheInterface $cache,
        private int $ttl = 300,
    ) {
    }

    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        if (!$request->isMethod('GET') || true !== $request->attribute('is_guest', false)) {
            return $next($request);
        }

        $key = $this->cacheKey($request);
        $hit = $this->cache->get($key);

        if (is_array($hit) && isset($hit['body'], $hit['headers'], $hit['status'])) {
            return new HttpResponse($hit['status'], $hit['body'], $hit['headers'] + ['X-Cache' => 'HIT']);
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

    private function cacheKey(HttpRequest $request): string
    {
        return 'page.' . hash('xxh128', serialize([
            (string) $request->header('Host', ''),
            (string) $request->attribute('uri', $request->uri()),
            (string) $request->header('Accept-Language', ''),
            (string) $request->attribute('theme', ''),
        ]));
    }
}
