<?php

declare(strict_types=1);

namespace Xmf\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\ConditionalResponse;
use Xmf\Http\Middleware\GuestFragmentCache;
use Xmf\Http\Middleware\GuestPageCache;

final class PerformanceMiddlewareTest extends TestCase
{
    private function request(
        string $method = 'GET',
        string $path = '/api/things',
        array $headers = [],
        array $attributes = [],
    ): HttpRequest {
        return new HttpRequest($method, $path, headers: $headers, attributes: $attributes);
    }

    private function inMemoryCache(): CacheInterface
    {
        return new class implements CacheInterface {
            /** @var array<string, mixed> */
            private array $store = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->store[$key] ?? $default;
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                $this->store[$key] = $value;
                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->store[$key]);
                return true;
            }

            public function clear(): bool
            {
                $this->store = [];
                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                $result = [];
                foreach ($keys as $key) {
                    $result[$key] = $this->get($key, $default);
                }
                return $result;
            }

            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                foreach ($values as $key => $value) {
                    $this->set((string) $key, $value, $ttl);
                }
                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                foreach ($keys as $key) {
                    $this->delete($key);
                }
                return true;
            }

            public function has(string $key): bool
            {
                return array_key_exists($key, $this->store);
            }
        };
    }

    // ── Answers for one visitor ──────────────────────────────────

    /** @return iterable<string, array{array<string, string>, bool}> */
    public static function answers(): iterable
    {
        yield 'no header' => [[], false];
        yield 'public' => [['Cache-Control' => 'public, max-age=60'], false];
        yield 'another word' => [['Cache-Control' => 'max-age=60, x-private-hint'], false];
        yield 'word inside a value' => [['Cache-Control' => 'public, note="a, private \\" b, no-store"'], false];
        yield 'cookie' => [['Set-Cookie' => 'cart=1'], true];
        yield 'cookie, small letters' => [['set-cookie' => 'cart=1'], true];
        yield 'private' => [['Cache-Control' => 'private'], true];
        yield 'private for one field' => [['Cache-Control' => 'max-age=60, private="X-Name"'], true];
        yield 'no-store' => [['cache-control' => 'max-age=0,No-Store'], true];
        yield 'no-cache' => [['Cache-Control' => 'no-cache, must-revalidate'], true];
    }

    /**
     * @param array<string, string> $headers
     * @param bool                  $isPrivate what the headers mean
     */
    #[DataProvider('answers')]
    public function testGuestCachesSkipPrivateAnswers(array $headers, bool $isPrivate): void
    {
        self::assertSame($isPrivate, (new HttpResponse(200, 'x', $headers))->isPrivate());

        $request = $this->request(attributes: ['is_guest' => true]);
        foreach ([new GuestPageCache($this->inMemoryCache()), new GuestFragmentCache($this->inMemoryCache())] as $middleware) {
            $calls = 0;
            $next = static function () use (&$calls, $headers): HttpResponse {
                return new HttpResponse(200, 'answer ' . ++$calls, $headers);
            };
            $middleware->process($request, $next);
            self::assertSame($isPrivate ? 'answer 2' : 'answer 1', $middleware->process($request, $next)->body);
        }
    }

    public function testGuestCachesDoNotServeAPrivateAnswerOfAnEarlierVersion(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturn(['status' => 200, 'body' => 'old', 'headers' => ['Set-Cookie' => 'cart=1']]);
        $request = $this->request(attributes: ['is_guest' => true]);

        foreach ([new GuestPageCache($cache), new GuestFragmentCache($cache)] as $middleware) {
            $response = $middleware->process($request, static fn(): HttpResponse => new HttpResponse(200, 'new'));
            self::assertSame('new', $response->body);
        }
    }

    // ── GuestPageCache ───────────────────────────────────────────

    public function testGuestPageCacheMissStoresAndReturnsMissHeader(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestPageCache($cache);
        $calls = 0;

        $response = $middleware->process(
            $this->request(attributes: ['is_guest' => true, 'uri' => '/hello']),
            function (HttpRequest $r) use (&$calls) {
                $calls++;
                return HttpResponse::text('hello world');
            },
        );

        self::assertSame(1, $calls);
        self::assertSame('MISS', $response->headers['X-Cache']);
        self::assertSame('hello world', $response->body);
    }

    public function testGuestPageCacheSecondIdenticalGuestGetIsHitWithoutCallingNext(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestPageCache($cache);
        $calls = 0;
        $next = function (HttpRequest $r) use (&$calls) {
            $calls++;
            return HttpResponse::text('hello world');
        };

        $request = $this->request(attributes: ['is_guest' => true, 'uri' => '/hello']);
        $middleware->process($request, $next);
        $response = $middleware->process($request, $next);

        self::assertSame(1, $calls, 'second request must not invoke $next');
        self::assertSame('HIT', $response->headers['X-Cache']);
        self::assertSame('hello world', $response->body);
    }

    /**
     * @param class-string<GuestPageCache|GuestFragmentCache> $class
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('guestCaches')]
    public function testEveryAddressHasItsOwnEntryWithoutTheUriAttribute(string $class): void
    {
        $middleware = new $class($this->inMemoryCache());
        $next = static fn(HttpRequest $r): HttpResponse => HttpResponse::text($r->uri());
        $guest = ['is_guest' => true];

        $first = new HttpRequest('GET', '/modules/news/', ['topic' => '5', 'page' => '1'], attributes: $guest);
        $second = new HttpRequest('GET', '/modules/news/', ['topic' => '5', 'page' => '2'], attributes: $guest);
        $other = new HttpRequest('GET', '/modules/faq/', ['topic' => '5', 'page' => '1'], attributes: $guest);
        $sameAsFirst = new HttpRequest('GET', '/modules/news/', ['page' => '1', 'topic' => '5'], attributes: $guest);

        self::assertSame('/modules/news/?page=1&topic=5', $middleware->process($first, $next)->body);
        self::assertSame('/modules/news/?page=2&topic=5', $middleware->process($second, $next)->body);
        self::assertSame('/modules/faq/?page=1&topic=5', $middleware->process($other, $next)->body);
        self::assertSame('HIT', $middleware->process($sameAsFirst, $next)->headers['X-Cache']);
    }

    /**
     * @param class-string<GuestPageCache|GuestFragmentCache> $class
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('guestCaches')]
    public function testHostNamesAndSimilarAddressesAreKeptApart(string $class): void
    {
        $middleware = new $class($this->inMemoryCache());
        $calls = 0;
        $next = static function (HttpRequest $r) use (&$calls): HttpResponse {
            $calls++;

            return HttpResponse::text((string) $calls);
        };
        $page = static fn(string $path, array $headers): HttpRequest
            => new HttpRequest('GET', $path, headers: $headers, attributes: ['is_guest' => true]);

        $middleware->process($page('/', ['host' => 'one.example']), $next);
        $middleware->process($page('/', ['host' => 'two.example']), $next);
        $middleware->process($page('/a|b', ['accept-language' => 'c']), $next);
        $middleware->process($page('/a', ['accept-language' => 'b|c']), $next);

        self::assertSame(4, $calls);
    }

    public function testUriSortsNamesOnEveryLevelButNotLists(): void
    {
        $one = new HttpRequest('GET', '/', ['f' => ['b' => '1', 'a' => '2'], 'ids' => ['9', '3']]);
        $two = new HttpRequest('GET', '/', ['ids' => ['9', '3'], 'f' => ['a' => '2', 'b' => '1']]);

        self::assertSame($one->uri(), $two->uri());
        self::assertSame('/?f%5Ba%5D=2&f%5Bb%5D=1&ids%5B0%5D=9&ids%5B1%5D=3', $one->uri());
    }

    /** @return iterable<string, array{class-string}> */
    public static function guestCaches(): iterable
    {
        yield 'page' => [GuestPageCache::class];
        yield 'fragment' => [GuestFragmentCache::class];
    }

    public function testGuestPageCacheNonGuestPassesThroughWithoutCaching(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestPageCache($cache);
        $calls = 0;

        $response = $middleware->process(
            $this->request(attributes: ['is_guest' => false, 'uri' => '/hello']),
            function (HttpRequest $r) use (&$calls) {
                $calls++;
                return HttpResponse::text('hello world');
            },
        );

        self::assertSame(1, $calls);
        self::assertArrayNotHasKey('X-Cache', $response->headers);
    }

    public function testGuestPageCachePostPassesThroughWithoutCaching(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestPageCache($cache);
        $calls = 0;

        $response = $middleware->process(
            $this->request('POST', attributes: ['is_guest' => true, 'uri' => '/hello']),
            function (HttpRequest $r) use (&$calls) {
                $calls++;
                return HttpResponse::text('hello world');
            },
        );

        self::assertSame(1, $calls);
        self::assertArrayNotHasKey('X-Cache', $response->headers);
    }

    public function testGuestPageCacheNonTwoHundredResponseIsNotCached(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestPageCache($cache);
        $request = $this->request(attributes: ['is_guest' => true, 'uri' => '/missing']);

        $middleware->process($request, fn(HttpRequest $r) => new HttpResponse(404, 'nope'));

        $calls = 0;
        $middleware->process($request, function (HttpRequest $r) use (&$calls) {
            $calls++;
            return new HttpResponse(404, 'nope');
        });

        self::assertSame(1, $calls, 'a non-200 response must not be cached');
    }

    // ── GuestFragmentCache ───────────────────────────────────────

    public function testGuestFragmentCacheSingleTargetGuestGetCaches(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestFragmentCache($cache);
        $calls = 0;
        $next = function (HttpRequest $r) use (&$calls) {
            $calls++;
            return HttpResponse::text('fragment body');
        };

        $request = $this->request(
            headers: ['x-alpine-target' => 'panel'],
            attributes: ['is_guest' => true, 'uri' => '/frag'],
        );

        $first = $middleware->process($request, $next);
        $second = $middleware->process($request, $next);

        self::assertSame(1, $calls, 'second request must be served from cache');
        self::assertSame('MISS', $first->headers['X-Cache']);
        self::assertSame('HIT', $second->headers['X-Cache']);
    }

    public function testGuestFragmentCacheMultiTargetPassesThroughUncached(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestFragmentCache($cache);
        $calls = 0;
        $next = function (HttpRequest $r) use (&$calls) {
            $calls++;
            return HttpResponse::text('fragment body');
        };

        $request = $this->request(
            headers: ['x-alpine-target' => 'panel sidebar'],
            attributes: ['is_guest' => true, 'uri' => '/frag'],
        );

        $middleware->process($request, $next);
        $middleware->process($request, $next);

        self::assertSame(2, $calls, 'multi-target fragments must never be cached');
    }

    public function testGuestFragmentCacheDifferentTargetsGetDifferentKeys(): void
    {
        $cache = $this->inMemoryCache();
        $middleware = new GuestFragmentCache($cache);
        $calls = [];
        $next = function (HttpRequest $r) use (&$calls) {
            $target = $r->header('X-Alpine-Target', '');
            $calls[$target] = ($calls[$target] ?? 0) + 1;
            return HttpResponse::text('body:' . $target);
        };

        $panelRequest = $this->request(
            headers: ['x-alpine-target' => 'panel'],
            attributes: ['is_guest' => true, 'uri' => '/frag'],
        );
        $sidebarRequest = $this->request(
            headers: ['x-alpine-target' => 'sidebar'],
            attributes: ['is_guest' => true, 'uri' => '/frag'],
        );

        $middleware->process($panelRequest, $next);
        $middleware->process($sidebarRequest, $next);
        $panelHit = $middleware->process($panelRequest, $next);
        $sidebarHit = $middleware->process($sidebarRequest, $next);

        self::assertSame(1, $calls['panel']);
        self::assertSame(1, $calls['sidebar']);
        self::assertSame('HIT', $panelHit->headers['X-Cache']);
        self::assertSame('HIT', $sidebarHit->headers['X-Cache']);
        self::assertSame('body:panel', $panelHit->body);
        self::assertSame('body:sidebar', $sidebarHit->body);
    }

    // ── ConditionalResponse ──────────────────────────────────────

    public function testConditionalResponseAddsServerTimingAndEtagOnTwoHundred(): void
    {
        $middleware = new ConditionalResponse();

        $response = $middleware->process(
            $this->request(),
            fn(HttpRequest $r) => HttpResponse::text('stable body'),
        );

        self::assertArrayHasKey('Server-Timing', $response->headers);
        self::assertStringStartsWith('app;dur=', $response->headers['Server-Timing']);
        self::assertArrayHasKey('ETag', $response->headers);
        self::assertSame('"' . hash('xxh128', 'stable body') . '"', $response->headers['ETag']);
    }

    public function testConditionalResponseReturnsNotModifiedWhenEtagMatches(): void
    {
        $middleware = new ConditionalResponse();
        $etag = '"' . hash('xxh128', 'stable body') . '"';

        $response = $middleware->process(
            $this->request(headers: ['if-none-match' => $etag]),
            fn(HttpRequest $r) => HttpResponse::text('stable body'),
        );

        self::assertSame(304, $response->status);
        self::assertNull($response->body);
        self::assertSame($etag, $response->headers['ETag']);
    }

    public function testConditionalResponsePassthroughNonTwoHundredKeepsServerTimingOnly(): void
    {
        $middleware = new ConditionalResponse();

        $response = $middleware->process(
            $this->request(),
            fn(HttpRequest $r) => new HttpResponse(404, ['error' => 'nope']),
        );

        self::assertSame(404, $response->status);
        self::assertArrayHasKey('Server-Timing', $response->headers);
        self::assertArrayNotHasKey('ETag', $response->headers);
    }
}
