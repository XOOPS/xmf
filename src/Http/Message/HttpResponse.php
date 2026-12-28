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
 * HttpResponse — typed, immutable response envelope (Pillar A-2).
 *
 * The middleware short-circuit is now the type system: middleware either
 * returns an HttpResponse or calls $next — no `['response' => …]` array
 * convention to remember.
 *
 * @tier extended
 */
final readonly class HttpResponse
{
    /**
     * @param array<mixed>|string|null $body    array → JSON on emit; string → raw
     * @param array<string, string>    $headers
     */
    public function __construct(
        public int $status = 200,
        public array|string|null $body = null,
        public array $headers = [],
    ) {
    }

    public static function json(array $data, int $status = 200, array $headers = []): self
    {
        return new self($status, $data, ['Content-Type' => 'application/json'] + $headers);
    }

    public static function text(string $body, int $status = 200, array $headers = []): self
    {
        return new self($status, $body, ['Content-Type' => 'text/plain; charset=UTF-8'] + $headers);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public static function notFound(string $message = 'Not found'): self
    {
        return self::json(['error' => $message], 404);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self($status, null, ['Location' => $location]);
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;

        return new self($this->status, $this->body, $headers);
    }

    public function withStatus(int $status): self
    {
        return new self($status, $this->body, $this->headers);
    }

    /**
     * Emit to the SAPI: status line, headers, encoded body. Kept here (the
     * response-emission half of the front-interop boundary) so entry scripts
     * stay one-liners and json_encode() failure is handled once.
     */
    public function emit(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->body === null) {
            return;
        }

        if (is_string($this->body)) {
            echo $this->body;
            return;
        }

        $json = json_encode($this->body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            http_response_code(500);
            echo '{"error":"Response encoding failed"}';
            return;
        }
        echo $json;
    }
}
