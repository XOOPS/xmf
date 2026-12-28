<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class ProblemDetails implements \JsonSerializable
{
    /** @param array<string, mixed> $extensions */
    public function __construct(
        public int $status,
        public string $title,
        public string $type = 'about:blank',
        public ?string $detail = null,
        public ?string $instance = null,
        public array $extensions = [],
    ) {
        if ($status < 400 || $status > 599) {
            throw new \InvalidArgumentException('Problem status must be between 400 and 599.');
        }
        foreach (['type', 'title', 'status', 'detail', 'instance'] as $reserved) {
            if (array_key_exists($reserved, $extensions)) {
                throw new \InvalidArgumentException("Problem extension '{$reserved}' is reserved.");
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return array_filter(
            [
                'type' => $this->type,
                'title' => $this->title,
                'status' => $this->status,
                'detail' => $this->detail,
                'instance' => $this->instance,
                ...$this->extensions,
            ],
            static fn(mixed $value): bool => $value !== null,
        );
    }
}
