<?php

declare(strict_types=1);

namespace Xmf\Test\Http;

use PHPUnit\Framework\TestCase;
use Xmf\Http\Adr\HtmlResponder;
use Xmf\Http\Adr\Payload;
use Xmf\Http\FragmentNegotiator;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\CsrfCheckerInterface;
use Xmf\Http\Middleware\CsrfGuard;
use Xmf\Http\Middleware\SilenceDebugLogger;

final class FragmentContractTest extends TestCase
{
    private function request(string $method = 'GET', string $path = '/api/things', array $headers = []): HttpRequest
    {
        return new HttpRequest($method, $path, headers: $headers);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['xoopsLogger']);
        parent::tearDown();
    }

    // ── FragmentNegotiator ────────────────────────────────────────

    public function testWantsFragmentTrueForEachSupportedHeader(): void
    {
        self::assertTrue(FragmentNegotiator::wantsFragment($this->request(headers: ['hx-request' => 'true'])));
        self::assertTrue(FragmentNegotiator::wantsFragment(
            $this->request(headers: ['x-requested-fragment' => 'panel']),
        ));
        self::assertTrue(FragmentNegotiator::wantsFragment(
            $this->request(headers: ['x-alpine-request' => 'true']),
        ));
        self::assertTrue(FragmentNegotiator::wantsFragment(
            $this->request(headers: ['x-requested-with' => 'XMLHttpRequest']),
        ));
    }

    public function testWantsFragmentFalseForPlainRequest(): void
    {
        self::assertFalse(FragmentNegotiator::wantsFragment($this->request()));
    }

    public function testIsHistoryRestoreOnlyTrueWithItsOwnHeader(): void
    {
        self::assertFalse(FragmentNegotiator::isHistoryRestore($this->request()));
        self::assertFalse(FragmentNegotiator::isHistoryRestore(
            $this->request(headers: ['hx-request' => 'true']),
        ));
        self::assertTrue(FragmentNegotiator::isHistoryRestore(
            $this->request(headers: ['hx-history-restore-request' => 'true']),
        ));
    }

    public function testTargetsIntersectsWithAllowlistAndExcludesUnknownValues(): void
    {
        $request = $this->request(headers: ['x-alpine-target' => 'a c evil']);
        self::assertSame(['a', 'c'], FragmentNegotiator::targets($request, ['a', 'b', 'c']));
    }

    public function testTargetsFallsBackToRequestedFragmentHeader(): void
    {
        $request = $this->request(headers: ['x-requested-fragment' => 'b']);
        self::assertSame(['b'], FragmentNegotiator::targets($request, ['a', 'b', 'c']));
    }

    public function testTargetsEmptyHeaderReturnsEmptyArray(): void
    {
        self::assertSame([], FragmentNegotiator::targets($this->request(), ['a', 'b', 'c']));
    }

    // ── HtmlResponder ────────────────────────────────────────────

    public function testHtmlResponderSuccessMapsTo200WithHtmlBody(): void
    {
        $responder = new HtmlResponder();
        $response = $responder->respond($this->request(), Payload::success(['html' => '<div>ok</div>']));

        self::assertSame(200, $response->status);
        self::assertSame('<div>ok</div>', $response->body);
        self::assertSame('text/html; charset=utf-8', $response->headers['Content-Type']);
        self::assertSame('private, no-store', $response->headers['Cache-Control']);
        self::assertSame('HX-Request, X-Requested-Fragment, X-Alpine-Target', $response->headers['Vary']);
    }

    public function testHtmlResponderNotFoundMapsTo404(): void
    {
        $responder = new HtmlResponder();
        $response = $responder->respond($this->request(), Payload::notFound('gone'));

        self::assertSame(404, $response->status);
    }

    public function testHtmlResponderNotValidMapsTo422(): void
    {
        $responder = new HtmlResponder();
        $response = $responder->respond($this->request(), Payload::notValid(['title' => ['required']]));

        self::assertSame(422, $response->status);
    }

    public function testHtmlResponderForwardToMapsTo303WithLocation(): void
    {
        $responder = new HtmlResponder();
        $response = $responder->respond($this->request(), Payload::success()->forward('/other'));

        self::assertSame(303, $response->status);
        self::assertSame('/other', $response->headers['Location']);
    }

    public function testHtmlResponderCacheOverrideIsRespected(): void
    {
        $responder = new HtmlResponder();
        $response = $responder->respond(
            $this->request(),
            Payload::success(['html' => 'x', 'cache' => 'public, max-age=60']),
        );

        self::assertSame('public, max-age=60', $response->headers['Cache-Control']);
    }

    // ── SilenceDebugLogger ───────────────────────────────────────

    public function testSilenceDebugLoggerDeactivatesLoggerAndCallsNext(): void
    {
        $GLOBALS['xoopsLogger'] = new class {
            public bool $activated = true;
        };

        $middleware = new SilenceDebugLogger();
        $nextCalled = false;
        $sentinel = new \Xmf\Http\Message\HttpResponse(204);

        $response = $middleware->process($this->request(), function (HttpRequest $r) use (&$nextCalled, $sentinel) {
            $nextCalled = true;
            return $sentinel;
        });

        self::assertFalse($GLOBALS['xoopsLogger']->activated);
        self::assertTrue($nextCalled);
        self::assertSame($sentinel, $response);
    }

    // ── CsrfGuard ────────────────────────────────────────────────

    public function testCsrfGuardRejectsPostWhenCheckerReturnsFalse(): void
    {
        $checker = new class implements CsrfCheckerInterface {
            public function check(bool $post, string $token): bool
            {
                return false;
            }
        };

        $guard = new CsrfGuard($checker);
        $response = $guard->process(
            $this->request('POST'),
            fn(HttpRequest $r) => new \Xmf\Http\Message\HttpResponse(200),
        );

        self::assertSame(403, $response->status);
    }

    public function testCsrfGuardTakesTheTokenFromHeaderOrForm(): void
    {
        $checker = new class implements CsrfCheckerInterface {
            /** @var list<string> */
            public array $tokens = [];

            public function check(bool $post, string $token): bool
            {
                $this->tokens[] = $token;

                return $token !== '';
            }
        };
        $guard = new CsrfGuard($checker);
        $next = static fn(HttpRequest $r): HttpResponse => HttpResponse::text('done');
        $form = ['XOOPS_TOKEN_REQUEST' => 'from-form'];

        self::assertSame(200, $guard->process(new HttpRequest('POST', '/', body: $form), $next)->status);
        self::assertSame(200, $guard->process(
            new HttpRequest('POST', '/', body: $form, headers: ['x-xoops-token' => 'from-header']),
            $next,
        )->status);
        self::assertSame(403, $guard->process(
            new HttpRequest('POST', '/', body: ['XOOPS_TOKEN_REQUEST' => ['x']]),
            $next,
        )->status);
        self::assertSame(['from-form', 'from-header', ''], $checker->tokens);
    }

    public function testCsrfGuardAllowsGetRequestsThrough(): void
    {
        $checker = new class implements CsrfCheckerInterface {
            public function check(bool $post, string $token): bool
            {
                return false;
            }
        };

        $guard = new CsrfGuard($checker);
        $nextCalled = false;
        $response = $guard->process($this->request('GET'), function (HttpRequest $r) use (&$nextCalled) {
            $nextCalled = true;
            return new \Xmf\Http\Message\HttpResponse(200);
        });

        self::assertTrue($nextCalled);
        self::assertSame(200, $response->status);
    }

    public function testCsrfGuardAllowsPostThroughWhenCheckerReturnsTrue(): void
    {
        $checker = new class implements CsrfCheckerInterface {
            public function check(bool $post, string $token): bool
            {
                return true;
            }
        };

        $guard = new CsrfGuard($checker);
        $nextCalled = false;
        $response = $guard->process($this->request('POST'), function (HttpRequest $r) use (&$nextCalled) {
            $nextCalled = true;
            return new \Xmf\Http\Message\HttpResponse(200);
        });

        self::assertTrue($nextCalled);
        self::assertSame(200, $response->status);
    }
}
