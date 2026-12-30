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
 * Guest fragment cache (Pillar A-2 performance set) — caches public,
 * single-target HTML fragments for anonymous traffic.
 *
 * Same guest+GET gate as GuestPageCache (see the `is_guest` attribute
 * convention there). The cache key additionally folds in the fragment
 * target headers so distinct regions cache independently.
 *
 * Vary-cardinality caveat (proposal §10): a fragment response can target
 * more than one Alpine/HTMX region at once (space-separated target list).
 * Caching those would explode the key space for little reuse, so this
 * middleware only caches single-target requests — any multi-target
 * request passes straight through, uncached.
 *
 * An answer for one visitor only is never kept, see HttpResponse::isPrivate().
 *
 * @tier extended
 */
final readonly class GuestFragmentCache implements MiddlewareInterface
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

        $target = (string) $request->header('X-Alpine-Target', '');
        $targets = array_filter(preg_split('/\s+/', trim($target)) ?: [], static fn(string $t): bool => $t !== '');
        if (count($targets) > 1) {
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
        return 'frag.' . hash('xxh128', serialize([
            (string) $request->header('Host', ''),
            (string) $request->attribute('uri', $request->uri()),
            (string) $request->header('Accept-Language', ''),
            (string) $request->attribute('theme', ''),
            (string) $request->header('X-Requested-Fragment', ''),
            (string) $request->header('X-Alpine-Target', ''),
        ]));
    }
}
