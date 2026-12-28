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
 * CORS middleware (Pillar A-2 stock set) — the launch blocker nobody writes
 * down because it isn't a feature (RealWorld lesson, improvements.md S-11).
 *
 * Configured origins are matched exactly; `*` allows any origin (only valid
 * without credentials). OPTIONS preflights are answered here and never reach
 * the terminal handler; actual responses get the CORS headers appended.
 *
 * @tier extended
 */
final readonly class Cors implements MiddlewareInterface
{
    /**
     * @param list<string> $allowedOrigins exact origins, or ['*']
     * @param list<string> $allowedMethods
     * @param list<string> $allowedHeaders
     */
    public function __construct(
        private array $allowedOrigins,
        private array $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        private array $allowedHeaders = ['Content-Type', 'Authorization'],
        private bool $allowCredentials = false,
        private int $maxAge = 600,
    ) {
    }

    public function process(HttpRequest $request, \Closure $next): HttpResponse
    {
        $origin = $request->header('origin');
        $allowed = $origin !== null ? $this->resolveOrigin($origin) : null;

        if ($request->isMethod('OPTIONS') && $request->header('access-control-request-method') !== null) {
            // Preflight: answer without invoking the handler.
            if ($allowed === null) {
                return HttpResponse::noContent();
            }

            return $this->decorate(HttpResponse::noContent(), $allowed)
                ->withHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods))
                ->withHeader('Access-Control-Allow-Headers', implode(', ', $this->allowedHeaders))
                ->withHeader('Access-Control-Max-Age', (string) $this->maxAge);
        }

        $response = $next($request);

        return $allowed === null ? $response : $this->decorate($response, $allowed);
    }

    private function resolveOrigin(string $origin): ?string
    {
        if (in_array('*', $this->allowedOrigins, true)) {
            return $this->allowCredentials ? null : '*'; // '*' + credentials is invalid per spec
        }
        return in_array($origin, $this->allowedOrigins, true) ? $origin : null;
    }

    private function decorate(HttpResponse $response, string $origin): HttpResponse
    {
        $response = $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Vary', 'Origin');

        if ($this->allowCredentials) {
            $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
        }

        return $response;
    }
}
