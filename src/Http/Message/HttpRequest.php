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
    /** Attribute that is true when the body should be JSON, but is no JSON object or list. */
    public const string INVALID_BODY = 'invalid_body';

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

    /**
     * Build from PHP superglobals (the default front-controller entry). A body with a JSON
     * content type is decoded, for every method.
     *
     * @param string|null $rawBody null = what the browser has sent
     */
    public static function fromGlobals(?string $rawBody = null): self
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

        $body = $_POST;
        $attributes = [];
        if (preg_match('#^application/(?:[a-z0-9.+-]+\+)?json\s*(?:;|$)#i', trim($headers['content-type'] ?? '')) === 1) {
            $rawBody ??= (string) file_get_contents('php://input');
            $json = $rawBody === '' ? [] : json_decode($rawBody, true);
            $body = is_array($json) ? $json : [];
            $attributes = is_array($json) ? [] : [self::INVALID_BODY => true];
        }

        return new self(
            method: strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            path: parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/',
            query: $_GET,
            body: $body,
            headers: $headers,
            attributes: $attributes,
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

    /**
     * Path and query, with the parameters in a fixed order: the address of one page.
     *
     *     /modules/news/?page=2&topic=5
     *
     * @return string never empty
     */
    public function uri(): string
    {
        $text = http_build_query(self::inOrder($this->query), '', '&', PHP_QUERY_RFC3986);

        return $text === '' ? $this->path : $this->path . '?' . $text;
    }

    /**
     * @param array<array-key, mixed> $query
     *
     * @return array<array-key, mixed> the same parameters, sorted by name on every level. Lists keep their order.
     */
    private static function inOrder(array $query): array
    {
        if (!array_is_list($query)) {
            ksort($query);
        }

        return array_map(static fn(mixed $value): mixed => is_array($value) ? self::inOrder($value) : $value, $query);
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
