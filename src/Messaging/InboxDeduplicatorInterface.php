<?php

declare(strict_types=1);

namespace Xmf\Messaging;

interface InboxDeduplicatorInterface
{
    public function claim(string $consumer, string $messageId, \DateTimeImmutable $receivedAt): bool;

    public function complete(string $consumer, string $messageId, \DateTimeImmutable $completedAt): void;

    public function release(string $consumer, string $messageId): void;
}
