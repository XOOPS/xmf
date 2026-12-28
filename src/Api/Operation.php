<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class Operation
{
    /** @param list<string> $tags */
    public function __construct(
        public string $name,
        public HttpMethod $method,
        public string $uriTemplate,
        public AuthMode $auth = AuthMode::Public,
        public int $successStatus = 200,
        public ?string $provider = null,
        public ?string $processor = null,
        public ?string $input = null,
        public ?string $output = null,
        public array $tags = [],
        public bool $idempotent = false,
        public bool $deprecated = false,
    ) {
        if (preg_match('/^[a-z][a-z0-9_.-]*$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Operation names must be stable lowercase identifiers.');
        }
        if (!str_starts_with($uriTemplate, '/')) {
            throw new \InvalidArgumentException('Operation URI templates must start with a slash.');
        }
        if ($successStatus < 200 || $successStatus > 399) {
            throw new \InvalidArgumentException('Operation success status must be between 200 and 399.');
        }
        if ($provider === null && $processor === null) {
            throw new \InvalidArgumentException('An operation requires a state provider or processor.');
        }
        if ($method === HttpMethod::Get && $processor !== null) {
            throw new \InvalidArgumentException('GET operations cannot declare a state processor.');
        }
    }

    public function routeKey(): string
    {
        return $this->method->value . ' ' . (string) preg_replace('/\{[A-Za-z_][A-Za-z0-9_]*\}/', '{}', $this->uriTemplate);
    }
}
