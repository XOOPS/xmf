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

/** @tier extended  @requires PHP 8.1+ */
final class Pipeline
{
    /** @var list<MiddlewareInterface> */
    private array $middleware = [];

    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middleware[] = $middleware;

        return $this;
    }

    public function handle(array $request, callable $handler): array
    {
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            static fn(callable $next, MiddlewareInterface $mw): \Closure =>
                static fn(array $req): array => $mw->process($req, $next),
            $handler,
        );

        return $pipeline($request);
    }
}
