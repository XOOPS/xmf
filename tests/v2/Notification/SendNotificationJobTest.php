<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;
use Xmf\Notification\SendNotificationJob;

final class SendNotificationJobTest extends TestCase
{
    private function makeJob(): SendNotificationJob
    {
        return new SendNotificationJob(
            userId: 42,
            channelNames: ['email', 'inapp'],
            subject: 'Test Subject',
            body: 'Test body',
            htmlBody: '<p>Test body</p>',
            type: 'article.published',
            data: '{"articleId":1}',
        );
    }

    public function testImplementsJobInterface(): void
    {
        $this->assertInstanceOf(JobInterface::class, $this->makeJob());
    }

    public function testGetIdReturnsUniqueString(): void
    {
        $job1 = $this->makeJob();
        $job2 = $this->makeJob();

        $this->assertNotSame($job1->getId(), $job2->getId());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $job1->getId());
    }

    public function testPropertiesAreAccessible(): void
    {
        $job = $this->makeJob();

        $this->assertSame(42, $job->userId);
        $this->assertSame(['email', 'inapp'], $job->channelNames);
        $this->assertSame('Test Subject', $job->subject);
        $this->assertSame('Test body', $job->body);
        $this->assertSame('<p>Test body</p>', $job->htmlBody);
        $this->assertSame('article.published', $job->type);
        $this->assertSame('{"articleId":1}', $job->data);
    }

    public function testQueuedJobAttribute(): void
    {
        $ref = new \ReflectionClass(SendNotificationJob::class);
        $attrs = $ref->getAttributes(QueuedJob::class);

        $this->assertCount(1, $attrs);
        $instance = $attrs[0]->newInstance();
        $this->assertSame('notifications', $instance->queue);
        $this->assertSame(3, $instance->retries);
        $this->assertSame(30, $instance->backoff);
        $this->assertSame(30, $instance->timeout);
    }

    public function testIsSerializable(): void
    {
        $job = $this->makeJob();
        $originalId = $job->getId();

        $serialized = serialize($job);
        /** @var SendNotificationJob $restored */
        $restored = unserialize($serialized);

        $this->assertSame($originalId, $restored->getId());
        $this->assertSame(42, $restored->userId);
        $this->assertSame(['email', 'inapp'], $restored->channelNames);
        $this->assertSame('Test Subject', $restored->subject);
        $this->assertSame('article.published', $restored->type);
    }

    public function testIsFinal(): void
    {
        $ref = new \ReflectionClass(SendNotificationJob::class);
        $this->assertTrue($ref->isFinal());
    }
}
