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

namespace Xmf\ValueObject;

/**
 * Url — immutable value object for validated URLs.
 *
 * Wraps PHP's filter_var(FILTER_VALIDATE_URL) with decomposition methods
 * for scheme, host, path, query, and fragment.
 *
 * Usage:
 *   $url = new Url('https://xoops.org/modules/news/article.php?id=42');
 *   echo $url->host();    // 'xoops.org'
 *   echo $url->path();    // '/modules/news/article.php'
 *   echo $url->query();   // 'id=42'
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class Url implements \Stringable, \JsonSerializable
{
    /** @var array<string, string|int|null> Parsed URL components */
    private array $parts;

    /**
     * @throws \InvalidArgumentException if the URL is not valid
     */
    public function __construct(public string $value)
    {
        if (filter_var($value, \FILTER_VALIDATE_URL) === false) {
            throw new \InvalidArgumentException("Invalid URL: {$value}");
        }

        $parsed = parse_url($value);
        if ($parsed === false) {
            throw new \InvalidArgumentException("Cannot parse URL: {$value}");
        }

        $this->parts = $parsed;
    }

    /**
     * Create from string, returning null on invalid input instead of throwing.
     */
    public static function tryFrom(string $value): ?self
    {
        try {
            return new self($value);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public function scheme(): string
    {
        return (string) ($this->parts['scheme'] ?? '');
    }
    public function host(): string
    {
        return (string) ($this->parts['host'] ?? '');
    }
    public function port(): ?int
    {
        return isset($this->parts['port']) ? (int) $this->parts['port'] : null;
    }
    public function path(): string
    {
        return (string) ($this->parts['path'] ?? '');
    }
    public function query(): string
    {
        return (string) ($this->parts['query'] ?? '');
    }
    public function fragment(): string
    {
        return (string) ($this->parts['fragment'] ?? '');
    }

    /** Whether this URL uses HTTPS */
    public function isSecure(): bool
    {
        return strtolower($this->scheme()) === 'https';
    }

    /** Parse query string into an associative array */
    public function queryParams(): array
    {
        $params = [];
        parse_str($this->query(), $params);
        return $params;
    }

    /** Return a new Url with a different path */
    public function withPath(string $path): self
    {
        $parts = $this->parts;
        $parts['path'] = $path;
        return new self($this->rebuildUrl($parts));
    }

    /** Return a new Url with an additional/replaced query parameter */
    public function withQueryParam(string $key, string $value): self
    {
        $params = $this->queryParams();
        $params[$key] = $value;
        $parts = $this->parts;
        $parts['query'] = http_build_query($params);
        return new self($this->rebuildUrl($parts));
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /** @param array<string, string|int|null> $parts */
    private function rebuildUrl(array $parts): string
    {
        $url = '';
        if (isset($parts['scheme'])) {
            $url .= $parts['scheme'] . '://';
        }
        if (isset($parts['host'])) {
            $url .= $parts['host'];
        }
        if (isset($parts['port'])) {
            $url .= ':' . $parts['port'];
        }
        $url .= $parts['path'] ?? '';
        if (!empty($parts['query'])) {
            $url .= '?' . $parts['query'];
        }
        if (!empty($parts['fragment'])) {
            $url .= '#' . $parts['fragment'];
        }
        return $url;
    }
}
