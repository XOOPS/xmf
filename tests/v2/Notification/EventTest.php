<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Notification\Event\NotificationFailed;
use Xmf\Notification\Event\NotificationSent;

final class EventTest extends TestCase
{
    public function testNotificationSentProperties(): void
    {
        $event = new NotificationSent(
            userId: 42,
            channel: 'email',
            type: 'article.published',
            subject: 'New Article',
        );

        $this->assertSame(42, $event->userId);
        $this->assertSame('email', $event->channel);
        $this->assertSame('article.published', $event->type);
        $this->assertSame('New Article', $event->subject);
    }

    public function testNotificationFailedProperties(): void
    {
        $event = new NotificationFailed(
            userId: 7,
            channel: 'inapp',
            type: 'comment.replied',
            subject: 'Reply',
            errorMessage: 'DB connection lost',
        );

        $this->assertSame(7, $event->userId);
        $this->assertSame('inapp', $event->channel);
        $this->assertSame('comment.replied', $event->type);
        $this->assertSame('Reply', $event->subject);
        $this->assertSame('DB connection lost', $event->errorMessage);
    }

    public function testNotificationSentIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(NotificationSent::class);
        $this->assertTrue($ref->isFinal());
        $this->assertTrue($ref->isReadOnly());
    }

    public function testNotificationFailedIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(NotificationFailed::class);
        $this->assertTrue($ref->isFinal());
        $this->assertTrue($ref->isReadOnly());
    }
}
