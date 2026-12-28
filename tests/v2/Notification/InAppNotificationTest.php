<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Notification\InAppNotification;

final class InAppNotificationTest extends TestCase
{
    public function testConstructionAndProperties(): void
    {
        $notif = new InAppNotification(
            id: 1,
            userId: 42,
            type: 'article.published',
            subject: 'New Article',
            body: 'An article was published.',
            read: false,
            createdAt: 1700000000,
            readAt: null,
        );

        $this->assertSame(1, $notif->id);
        $this->assertSame(42, $notif->userId);
        $this->assertSame('article.published', $notif->type);
        $this->assertSame('New Article', $notif->subject);
        $this->assertSame('An article was published.', $notif->body);
        $this->assertFalse($notif->read);
        $this->assertSame(1700000000, $notif->createdAt);
        $this->assertNull($notif->readAt);
    }

    public function testReadNotification(): void
    {
        $notif = new InAppNotification(
            id: 2,
            userId: 7,
            type: 'general',
            subject: 'Read',
            body: 'Already read.',
            read: true,
            createdAt: 1700000000,
            readAt: 1700001000,
        );

        $this->assertTrue($notif->read);
        $this->assertSame(1700001000, $notif->readAt);
    }

    public function testJsonSerializeReturnsAllFields(): void
    {
        $notif = new InAppNotification(
            id: 3,
            userId: 10,
            type: 'comment',
            subject: 'Reply',
            body: 'Someone replied.',
            read: false,
            createdAt: 1700000000,
            readAt: null,
        );

        $json = $notif->jsonSerialize();

        $this->assertSame(3, $json['id']);
        $this->assertSame(10, $json['userId']);
        $this->assertSame('comment', $json['type']);
        $this->assertSame('Reply', $json['subject']);
        $this->assertSame('Someone replied.', $json['body']);
        $this->assertFalse($json['read']);
        $this->assertSame(1700000000, $json['createdAt']);
        $this->assertNull($json['readAt']);
    }

    public function testJsonEncodeProducesValidJson(): void
    {
        $notif = new InAppNotification(
            id: 1,
            userId: 1,
            type: 'test',
            subject: 'S',
            body: 'B',
            read: true,
            createdAt: 1000,
            readAt: 2000,
        );

        $encoded = json_encode($notif);
        $this->assertIsString($encoded);

        $decoded = json_decode($encoded, true);
        $this->assertIsArray($decoded);
        $this->assertSame(1, $decoded['id']);
        $this->assertTrue($decoded['read']);
        $this->assertSame(2000, $decoded['readAt']);
    }

    public function testIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(InAppNotification::class);
        $this->assertTrue($ref->isFinal());
        $this->assertTrue($ref->isReadOnly());
    }

    public function testImplementsJsonSerializable(): void
    {
        $notif = new InAppNotification(1, 1, 'x', 'x', 'x', false, 0, null);
        $this->assertInstanceOf(\JsonSerializable::class, $notif);
    }
}
