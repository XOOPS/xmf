<?php

declare(strict_types=1);

namespace Xmf\Messaging;

use Xmf\ValueObject\Identifier\UlidId;

final readonly class OutboxMessage implements \JsonSerializable
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, scalar|null> $headers
     */
    public function __construct(
        public UlidId $id,
        public string $topic,
        public array $payload,
        public \DateTimeImmutable $occurredAt,
        public array $headers = [],
        public ?string $aggregateType = null,
        public ?string $aggregateId = null,
        public ?\DateTimeImmutable $availableAt = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9_.-]*$/D', $topic) !== 1) {
            throw new \InvalidArgumentException('Outbox topics must be stable lowercase identifiers.');
        }
    }

    /** @param array<string, mixed> $payload @param array<string, scalar|null> $headers */
    public static function record(
        string $topic,
        array $payload,
        array $headers = [],
        ?string $aggregateType = null,
        ?string $aggregateId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ): self {
        return new self(
            UlidId::generate(),
            $topic,
            $payload,
            $occurredAt ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            $headers,
            $aggregateType,
            $aggregateId,
        );
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'id' => (string) $this->id,
            'topic' => $this->topic,
            'payload' => $this->payload,
            'headers' => $this->headers,
            'aggregateType' => $this->aggregateType,
            'aggregateId' => $this->aggregateId,
            'occurredAt' => $this->occurredAt->format(DATE_ATOM),
            'availableAt' => $this->availableAt?->format(DATE_ATOM),
        ];
    }
}
