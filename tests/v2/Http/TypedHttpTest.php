<?php

declare(strict_types=1);

namespace Xmf\Test\Http;

use PHPUnit\Framework\TestCase;
use Xmf\Http\Adr\JsonResponder;
use Xmf\Http\Adr\Payload;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\Cors;
use Xmf\Http\Middleware\ExceptionToResponse;
use Xmf\Http\Middleware\MiddlewareInterface;
use Xmf\Http\Middleware\Pipeline;

final class TypedHttpTest extends TestCase
{
    private function request(string $method = 'GET', string $path = '/api/things', array $headers = []): HttpRequest
    {
        return new HttpRequest($method, $path, headers: $headers);
    }

    // ── HttpRequest ───────────────────────────────────────────────

    public function testRequestWithIsImmutableCloneWith(): void
    {
        $request = $this->request();
        $decorated = $request->with('auth', 'user:7');

        self::assertNotSame($request, $decorated);
        self::assertNull($request->attribute('auth'));
        self::assertSame('user:7', $decorated->attribute('auth'));
        self::assertSame('fallback', $decorated->attribute('missing', 'fallback'));
    }

    public function testRequestHeaderLookupIsCaseInsensitive(): void
    {
        $request = $this->request(headers: ['authorization' => 'Token abc']);
        self::assertSame('Token abc', $request->header('Authorization'));
        self::assertSame('Token abc', $request->header('AUTHORIZATION'));
        self::assertNull($request->header('X-Missing'));
    }

    // ── HttpResponse ──────────────────────────────────────────────

    public function testResponseFactories(): void
    {
        $json = HttpResponse::json(['a' => 1], 201);
        self::assertSame(201, $json->status);
        self::assertSame('application/json', $json->headers['Content-Type']);

        self::assertSame(404, HttpResponse::notFound()->status);
        self::assertSame(204, HttpResponse::noContent()->status);
        self::assertSame('/target', HttpResponse::redirect('/target')->headers['Location']);
    }

    public function testResponseWithersAreImmutable(): void
    {
        $base = HttpResponse::json([]);
        $decorated = $base->withHeader('X-Trace', 'abc')->withStatus(202);

        self::assertArrayNotHasKey('X-Trace', $base->headers);
        self::assertSame(202, $decorated->status);
        self::assertSame('abc', $decorated->headers['X-Trace']);
    }

    // ── Pipeline ──────────────────────────────────────────────────

    public function testPipelineRunsMiddlewareOutermostFirst(): void
    {
        $log = new \ArrayObject();
        $tag = static function (string $name) use ($log): MiddlewareInterface {
            return new class($name, $log) implements MiddlewareInterface {
                public function __construct(private readonly string $name, private readonly \ArrayObject $log)
                {
                }

                public function process(HttpRequest $request, \Closure $next): HttpResponse
                {
                    $this->log->append("pre:{$this->name}");
                    $response = $next($request);
                    $this->log->append("post:{$this->name}");
                    return $response;
                }
            };
        };

        $pipeline = new Pipeline([$tag('outer'), $tag('inner')]);
        $pipeline->handle($this->request(), function (HttpRequest $r) use ($log) {
            $log->append('handler');
            return HttpResponse::json([]);
        });

        self::assertSame(
            ['pre:outer', 'pre:inner', 'handler', 'post:inner', 'post:outer'],
            iterator_to_array($log),
        );
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $blocker = new class implements MiddlewareInterface {
            public function process(HttpRequest $request, \Closure $next): HttpResponse
            {
                return HttpResponse::json(['blocked' => true], 403);
            }
        };

        $handlerRan = false;
        $response = (new Pipeline([$blocker]))->handle($this->request(), function () use (&$handlerRan) {
            $handlerRan = true;
            return HttpResponse::json([]);
        });

        self::assertSame(403, $response->status);
        self::assertFalse($handlerRan);
    }

    public function testAttributesFlowDownstreamViaWith(): void
    {
        $auth = new class implements MiddlewareInterface {
            public function process(HttpRequest $request, \Closure $next): HttpResponse
            {
                return $next($request->with('user_id', 7));
            }
        };

        $response = (new Pipeline([$auth]))->handle(
            $this->request(),
            fn(HttpRequest $r) => HttpResponse::json(['uid' => $r->attribute('user_id')]),
        );

        self::assertSame(['uid' => 7], $response->body);
    }

    // ── Cors ──────────────────────────────────────────────────────

    public function testCorsAnswersPreflightWithoutInvokingHandler(): void
    {
        $cors = new Cors(['https://app.example.org']);
        $handlerRan = false;

        $response = (new Pipeline([$cors]))->handle(
            $this->request('OPTIONS', '/api/things', [
                'origin' => 'https://app.example.org',
                'access-control-request-method' => 'POST',
            ]),
            function () use (&$handlerRan) {
                $handlerRan = true;
                return HttpResponse::json([]);
            },
        );

        self::assertFalse($handlerRan, 'preflight must not reach the handler');
        self::assertSame(204, $response->status);
        self::assertSame('https://app.example.org', $response->headers['Access-Control-Allow-Origin']);
        self::assertStringContainsString('Authorization', $response->headers['Access-Control-Allow-Headers']);
    }

    public function testCorsDecoratesActualResponseForAllowedOrigin(): void
    {
        $cors = new Cors(['https://app.example.org']);

        $response = (new Pipeline([$cors]))->handle(
            $this->request(headers: ['origin' => 'https://app.example.org']),
            fn() => HttpResponse::json(['ok' => true]),
        );

        self::assertSame('https://app.example.org', $response->headers['Access-Control-Allow-Origin']);
        self::assertSame('Origin', $response->headers['Vary']);
    }

    public function testCorsIgnoresDisallowedOrigin(): void
    {
        $cors = new Cors(['https://app.example.org']);

        $response = (new Pipeline([$cors]))->handle(
            $this->request(headers: ['origin' => 'https://evil.example.net']),
            fn() => HttpResponse::json(['ok' => true]),
        );

        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $response->headers);
    }

    public function testCorsWildcardRefusedWithCredentials(): void
    {
        $cors = new Cors(['*'], allowCredentials: true);

        $response = (new Pipeline([$cors]))->handle(
            $this->request(headers: ['origin' => 'https://anywhere.example']),
            fn() => HttpResponse::json([]),
        );

        // '*' + credentials is invalid per spec — origin must NOT be allowed.
        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $response->headers);
    }

    // ── ExceptionToResponse ───────────────────────────────────────

    public function testUnexpectedThrowableBecomesControlled500(): void
    {
        $logged = null;
        $shield = new ExceptionToResponse(function (string $cid, \Throwable $e) use (&$logged) {
            $logged = [$cid, $e->getMessage()];
        });

        $response = (new Pipeline([$shield]))->handle($this->request(), function (): never {
            throw new \RuntimeException('secret internals');
        });

        self::assertSame(500, $response->status);
        self::assertSame('Internal server error', $response->body['error']);
        self::assertArrayHasKey('correlation_id', $response->body);
        self::assertStringNotContainsString('secret internals', json_encode($response->body));
        self::assertSame($response->body['correlation_id'], $logged[0]);
        self::assertSame('secret internals', $logged[1]);
    }

    // ── Payload + JsonResponder (A-3) ─────────────────────────────

    public function testPayloadFactoriesAndCustomStatus(): void
    {
        self::assertTrue(Payload::success(['id' => 1])->is(Payload::SUCCESS));
        self::assertSame(['title' => ['required']], Payload::notValid(['title' => ['required']])->errors);
        self::assertSame('exported', Payload::of('exported', ['file' => 'x.csv'])->status);

        $forwarded = Payload::success()->forward('App\\ShowAction');
        self::assertSame('App\\ShowAction', $forwarded->forwardTo);
    }

    public function testPayloadRejectsBlankCustomStatus(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Payload::of('  ');
    }

    public function testJsonResponderMapsApplicationStatusesToHttp(): void
    {
        $responder = new JsonResponder();
        $request = $this->request();

        self::assertSame(200, $responder->respond($request, Payload::success(['a' => 1]))->status);
        self::assertSame(201, $responder->respond($request, Payload::created())->status);
        self::assertSame(404, $responder->respond($request, Payload::notFound('gone'))->status);
        self::assertSame(204, $responder->respond($request, Payload::none())->status);

        $invalid = $responder->respond($request, Payload::notValid(['title' => ['required']]));
        self::assertSame(422, $invalid->status);
        self::assertSame(['errors' => ['title' => ['required']]], $invalid->body);
    }
}
