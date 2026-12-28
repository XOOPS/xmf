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

namespace Xmf\Routing\Matcher;

use Xmf\Routing\Exception\MethodNotAllowed;
use Xmf\Routing\Exception\MissingRouteParameter;
use Xmf\Routing\Exception\RouteConflict;
use Xmf\Routing\Exception\RouteNotFound;
use Xmf\Routing\Route;
use Xmf\Routing\RouteContext;
use Xmf\Routing\RouteMatch;
use Xmf\Routing\RouteRegistrarInterface;
use Xmf\Routing\RouterInterface;
use Xmf\Routing\RouteScope;
use Xmf\Routing\Support\ReservedPathRegistry;
use Xmf\Routing\UrlGeneratorInterface;

final class ArrayRouter implements RouterInterface, UrlGeneratorInterface, RouteRegistrarInterface
{
    /**
     * @var array<string, Route>
     */
    private array $routesByName = [];

    /**
     * @var list<array{route: Route, regex: string}>
     */
    private array $compiledRoutes = [];

    public function __construct(
        private readonly ?ReservedPathRegistry $reservedPaths = null,
        private readonly ?RouteContext $defaultContext = null,
    ) {
    }

    public function add(Route $route): void
    {
        $normalized = $this->normalizeRoute($route);

        if (isset($this->routesByName[$normalized->name])) {
            throw new RouteConflict(sprintf('Route name already registered: %s', $normalized->name));
        }

        if ($normalized->scope === RouteScope::Site
            && !$this->containsPlaceholder($normalized->path)
            && $this->reservedPaths?->isReserved($normalized->path)
        ) {
            throw new RouteConflict(sprintf('Route path is reserved: %s', $normalized->path));
        }

        foreach ($this->compiledRoutes as $compiled) {
            $existing = $compiled['route'];
            if ($existing->path !== $normalized->path) {
                continue;
            }

            if (array_intersect($existing->methods, $normalized->methods) !== []) {
                throw new RouteConflict(sprintf(
                    'Route path/method conflict for %s on %s',
                    $normalized->path,
                    implode(', ', array_values(array_intersect($existing->methods, $normalized->methods))),
                ));
            }
        }

        $this->routesByName[$normalized->name] = $normalized;
        $this->compiledRoutes[] = [
            'route' => $normalized,
            'regex' => $this->compilePath($normalized),
        ];
    }

    public function match(string $method, string $path, ?RouteContext $context = null): RouteMatch
    {
        $normalizedMethod = strtoupper($method);
        $normalizedPath = $this->normalizeRequestPath($path, $context ?? $this->defaultContext);
        $allowedMethods = [];

        foreach ($this->compiledRoutes as $compiled) {
            $route = $compiled['route'];

            if ($route->scope === RouteScope::Site && $this->reservedPaths?->isReserved($normalizedPath)) {
                continue;
            }

            if (!preg_match($compiled['regex'], $normalizedPath, $matches)) {
                continue;
            }

            if (!in_array($normalizedMethod, $route->methods, true)) {
                $allowedMethods = [...$allowedMethods, ...$route->methods];
                continue;
            }

            $parameters = $route->defaults;
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $parameters[$key] = rawurldecode($value);
                }
            }

            return new RouteMatch($route, $parameters);
        }

        if ($allowedMethods !== []) {
            $allowedMethods = array_values(array_unique($allowedMethods));
            sort($allowedMethods);
            throw new MethodNotAllowed($normalizedPath, $allowedMethods);
        }

        throw new RouteNotFound($normalizedPath);
    }

    public function generate(string $name, array $parameters = [], bool $absolute = false): string
    {
        if (!isset($this->routesByName[$name])) {
            throw new RouteNotFound($name);
        }

        $route = $this->routesByName[$name];
        $path = preg_replace_callback(
            '#\{([A-Za-z_][A-Za-z0-9_]*)\}#',
            static function (array $matches) use ($parameters, $route): string {
                $parameterName = $matches[1];

                if (array_key_exists($parameterName, $parameters)) {
                    return rawurlencode((string) $parameters[$parameterName]);
                }

                if (array_key_exists($parameterName, $route->defaults)) {
                    return rawurlencode((string) $route->defaults[$parameterName]);
                }

                throw new MissingRouteParameter($route->name, $parameterName);
            },
            $route->path,
        );

        if (!is_string($path)) {
            throw new \RuntimeException(sprintf('Could not generate route "%s"', $name));
        }

        if ($absolute && $this->defaultContext !== null && $this->defaultContext->host !== '') {
            $basePath = $this->normalizeBasePath($this->defaultContext->basePath);

            return sprintf(
                '%s://%s%s%s',
                $this->defaultContext->scheme,
                $this->defaultContext->host,
                $basePath,
                $path,
            );
        }

        return $path;
    }

    private function normalizeRoute(Route $route): Route
    {
        $methods = array_values(array_unique(array_map(
            static fn(string $method): string => strtoupper($method),
            $route->methods,
        )));

        sort($methods);

        $path = $this->normalizePath($route->path);

        return new Route(
            name: $route->name,
            path: $path,
            methods: $methods,
            handler: $route->handler,
            scope: $route->scope,
            defaults: $route->defaults,
            requirements: $route->requirements,
            middleware: $route->middleware,
            options: $route->options,
        );
    }

    private function normalizeRequestPath(string $path, ?RouteContext $context): string
    {
        $normalized = $this->normalizePath($path);
        $basePath = $context !== null ? $this->normalizeBasePath($context->basePath) : '';

        if ($basePath !== '' && $normalized === $basePath) {
            return '/';
        }

        if ($basePath !== '' && str_starts_with($normalized, $basePath . '/')) {
            $normalized = substr($normalized, strlen($basePath));
            $normalized = $normalized === '' ? '/' : $normalized;
        }

        return $normalized;
    }

    private function normalizePath(string $path): string
    {
        $normalized = parse_url($path, PHP_URL_PATH);
        $normalized = is_string($normalized) && $normalized !== '' ? $normalized : '/';
        $normalized = '/' . ltrim($normalized, '/');

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        return $normalized;
    }

    private function normalizeBasePath(string $basePath): string
    {
        if ($basePath === '' || $basePath === '/') {
            return '';
        }

        return rtrim('/' . trim($basePath, '/'), '/');
    }

    private function containsPlaceholder(string $path): bool
    {
        return preg_match('#\{[A-Za-z_][A-Za-z0-9_]*\}#', $path) === 1;
    }

    private function compilePath(Route $route): string
    {
        $parts = preg_split(
            '#(\{[A-Za-z_][A-Za-z0-9_]*\})#',
            $route->path,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        $regex = '';
        foreach ($parts === false ? [] : $parts as $part) {
            if (preg_match('#^\{([A-Za-z_][A-Za-z0-9_]*)\}$#', $part, $matches) === 1) {
                $parameterName = $matches[1];
                $requirement = $route->requirements[$parameterName] ?? '[^/]+';
                $regex .= sprintf('(?P<%s>%s)', $parameterName, $requirement);
                continue;
            }

            $regex .= preg_quote($part, '#');
        }

        return '#^' . $regex . '$#';
    }
}
