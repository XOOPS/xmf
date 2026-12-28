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

namespace Xmf\Http\Message;

/**
 * HttpRequest — typed, immutable request envelope (Pillar A-2).
 *
 * Deliberately lighter than PSR-7: value semantics, no streams, no mutable
 * bodies. The front-interop boundary (request creation / response emission)
 * never leaks these types outward, so a later PSR-7 upgrade stays contained.
 *
 * Attributes carry per-request derived state (auth context, route params)
 * through the middleware chain via with().
 *
 * @tier extended
 */
final readonly class HttpRequest
{
    /**
     * @param array<string, mixed>  $query
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers lower-cased names
     * @param array<string, mixed>  $attributes
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $body = [],
        public array $headers = [],
        public array $attributes = [],
    ) {
    }

    /** Build from PHP superglobals (the default front-controller entry). */
    public static function fromGlobals(): self
    {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (str_starts_with($name, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($name, 5)))] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        return new self(
            method: strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            path: parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/',
            query: $_GET,
            body: $_POST,
            headers: $headers,
            attributes: [],
        );
    }

    /** Clone with one attribute set (auth context, route params, …). */
    public function with(string $key, mixed $value): self
    {
        $attributes = $this->attributes;
        $attributes[$key] = $value;

        return new self($this->method, $this->path, $this->query, $this->body, $this->headers, $attributes);
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    /** Case-insensitive header lookup. */
    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function isMethod(string $method): bool
    {
        return strcasecmp($this->method, $method) === 0;
    }
}
