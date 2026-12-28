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
 * Typed middleware pipeline (Pillar A-2): middleware run in registration
 * order, outermost first, around a terminal handler that produces the
 * response.
 *
 *     $pipeline = new Pipeline([
 *         new ExceptionToResponse($logger),
 *         new Cors(['https://app.example.org']),
 *     ]);
 *     $response = $pipeline->handle($request, fn(HttpRequest $r) => $router->dispatch($r));
 *
 * @tier extended
 */
final class Pipeline
{
    /** @var list<MiddlewareInterface> */
    private array $middleware = [];

    /**
     * @param iterable<MiddlewareInterface> $middleware
     */
    public function __construct(iterable $middleware = [])
    {
        foreach ($middleware as $m) {
            $this->pipe($m);
        }
    }

    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    /**
     * @param \Closure(HttpRequest): HttpResponse $handler terminal handler
     */
    public function handle(HttpRequest $request, \Closure $handler): HttpResponse
    {
        $pipeline = $handler;

        foreach (array_reverse($this->middleware) as $middleware) {
            $next = $pipeline;
            $pipeline = static fn (HttpRequest $r): HttpResponse => $middleware->process($r, $next);
        }

        return $pipeline($request);
    }
}
