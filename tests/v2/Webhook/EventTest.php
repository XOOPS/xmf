<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Webhook\Event\WebhookFailed;
use Xmf\Webhook\Event\WebhookSent;

final class EventTest extends TestCase
{
    public function testWebhookSentProperties(): void
    {
        $event = new WebhookSent(
            webhookId: 5,
            url: 'https://hooks.example.com/xoops',
            eventType: 'ArticlePublished',
            statusCode: 200,
            duration: 0.532,
        );

        $this->assertSame(5, $event->webhookId);
        $this->assertSame('https://hooks.example.com/xoops', $event->url);
        $this->assertSame('ArticlePublished', $event->eventType);
        $this->assertSame(200, $event->statusCode);
        $this->assertSame(0.532, $event->duration);
    }

    public function testWebhookFailedProperties(): void
    {
        $event = new WebhookFailed(
            webhookId: 3,
            url: 'https://hooks.example.com/fail',
            eventType: 'UserRegistered',
            errorMessage: 'Connection timeout',
            statusCode: 0,
        );

        $this->assertSame(3, $event->webhookId);
        $this->assertSame('https://hooks.example.com/fail', $event->url);
        $this->assertSame('UserRegistered', $event->eventType);
        $this->assertSame('Connection timeout', $event->errorMessage);
        $this->assertSame(0, $event->statusCode);
    }

    public function testWebhookSentIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(WebhookSent::class);
        $this->assertTrue($ref->isFinal());
        $this->assertTrue($ref->isReadOnly());
    }

    public function testWebhookFailedIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(WebhookFailed::class);
        $this->assertTrue($ref->isFinal());
        $this->assertTrue($ref->isReadOnly());
    }
}
