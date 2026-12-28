<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Notification\ChannelInterface;
use Xmf\Notification\EmailChannel;
use Xmf\Notification\NotificationPayload;

final class EmailChannelTest extends TestCase
{
    public function testImplementsChannelInterface(): void
    {
        $channel = new EmailChannel(fn(int $uid) => "user{$uid}@example.com");
        $this->assertInstanceOf(ChannelInterface::class, $channel);
    }

    public function testNameReturnsEmail(): void
    {
        $channel = new EmailChannel(fn(int $uid) => "user{$uid}@example.com");
        $this->assertSame('email', $channel->name());
    }

    public function testSendSkipsWhenResolverReturnsNull(): void
    {
        $called = false;
        $channel = new EmailChannel(
            emailResolver: function (int $uid) use (&$called): ?string {
                $called = true;
                return null;
            },
        );

        // Should not throw — silently skips
        $channel->send(1, new NotificationPayload(subject: 'Test', body: 'Body'));
        $this->assertTrue($called);
    }

    public function testSendSkipsWhenResolverReturnsEmpty(): void
    {
        $channel = new EmailChannel(
            emailResolver: fn(int $uid): string => '',
        );

        // Should not throw — silently skips
        $channel->send(1, new NotificationPayload(subject: 'Test', body: 'Body'));
        $this->assertTrue(true); // No exception = pass
    }
}
