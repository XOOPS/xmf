<?php

declare(strict_types=1);

namespace Xmf\Test\Http;

use PHPUnit\Framework\TestCase;
use Xmf\Http\MiddlewareInterface;
use Xmf\Http\Pipeline;

final class PipelineTest extends TestCase
{
    public function testHandleWithNoMiddleware(): void
    {
        $pipeline = new Pipeline();
        $result = $pipeline->handle(['test' => true], fn(array $req): array => ['handled' => true]);
        $this->assertSame(['handled' => true], $result);
    }

    public function testPipeReturnsSelf(): void
    {
        $pipeline = new Pipeline();
        $mw = new class implements MiddlewareInterface {
            public function process(array $request, callable $next): array
            {
                return $next($request);
            }
        };
        $this->assertSame($pipeline, $pipeline->pipe($mw));
    }

    public function testMiddlewareExecutedInOrder(): void
    {
        $pipeline = new Pipeline();

        $mw1 = new class implements MiddlewareInterface {
            public function process(array $request, callable $next): array
            {
                $request['log'][] = 'mw1-before';
                $response = $next($request);
                $response['log'][] = 'mw1-after';
                return $response;
            }
        };

        $mw2 = new class implements MiddlewareInterface {
            public function process(array $request, callable $next): array
            {
                $request['log'][] = 'mw2-before';
                $response = $next($request);
                $response['log'][] = 'mw2-after';
                return $response;
            }
        };

        $pipeline->pipe($mw1)->pipe($mw2);

        $result = $pipeline->handle(
            ['log' => []],
            fn(array $req): array => ['log' => array_merge($req['log'], ['handler'])],
        );

        $this->assertSame(['mw1-before', 'mw2-before', 'handler', 'mw2-after', 'mw1-after'], $result['log']);
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $pipeline = new Pipeline();

        $mw = new class implements MiddlewareInterface {
            public function process(array $request, callable $next): array
            {
                return ['short-circuited' => true];
            }
        };

        $pipeline->pipe($mw);
        $result = $pipeline->handle([], fn(array $req): array => ['should-not-reach' => true]);
        $this->assertSame(['short-circuited' => true], $result);
    }
}
