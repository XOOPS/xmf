<?php

declare(strict_types=1);

namespace Xmf\Test\Messaging;

use PHPUnit\Framework\TestCase;
use Xmf\Messaging\OutboxMessage;

final class OutboxMessageTest extends TestCase
{
    public function testMessageHasSortablePublicIdentityAndJsonSafeEnvelope(): void
    {
        $message = OutboxMessage::record(
            'article.created',
            ['slug' => 'hello-xoops'],
            ['correlation_id' => 'request-1'],
            'article',
            '01JZZZZZZZZZZZZZZZZZZZZZZZ',
            new \DateTimeImmutable('2026-07-14T12:00:00+00:00'),
        );
        $payload = $message->jsonSerialize();

        self::assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', (string) $payload['id']);
        self::assertSame('article.created', $payload['topic']);
        self::assertSame('hello-xoops', $payload['payload']['slug']);
        self::assertSame('request-1', $payload['headers']['correlation_id']);
    }

    public function testTopicMustBeAStableMachineIdentifier(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OutboxMessage::record('Article Created', []);
    }
}
