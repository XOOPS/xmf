<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;
use Xmf\Webhook\SendWebhookJob;

final class SendWebhookJobTest extends TestCase
{
    private function makeJob(): SendWebhookJob
    {
        return new SendWebhookJob(
            webhookId: 1,
            url: 'https://hooks.example.com/xoops',
            secret: 'test-secret',
            eventType: 'ArticlePublished',
            payload: '{"id":42,"title":"Hello"}',
        );
    }

    public function testImplementsJobInterface(): void
    {
        $job = $this->makeJob();
        $this->assertInstanceOf(JobInterface::class, $job);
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

        $this->assertSame(1, $job->webhookId);
        $this->assertSame('https://hooks.example.com/xoops', $job->url);
        $this->assertSame('test-secret', $job->secret);
        $this->assertSame('ArticlePublished', $job->eventType);
        $this->assertSame('{"id":42,"title":"Hello"}', $job->payload);
    }

    public function testQueuedJobAttribute(): void
    {
        $ref = new \ReflectionClass(SendWebhookJob::class);
        $attrs = $ref->getAttributes(QueuedJob::class);

        $this->assertCount(1, $attrs);
        $instance = $attrs[0]->newInstance();
        $this->assertSame('webhooks', $instance->queue);
        $this->assertSame(3, $instance->retries);
        $this->assertSame(30, $instance->backoff);
        $this->assertSame(15, $instance->timeout);
    }

    public function testIsSerializable(): void
    {
        $job = $this->makeJob();
        $originalId = $job->getId();

        $serialized = serialize($job);
        /** @var SendWebhookJob $restored */
        $restored = unserialize($serialized);

        $this->assertSame($originalId, $restored->getId());
        $this->assertSame(1, $restored->webhookId);
        $this->assertSame('https://hooks.example.com/xoops', $restored->url);
        $this->assertSame('test-secret', $restored->secret);
        $this->assertSame('ArticlePublished', $restored->eventType);
        $this->assertSame('{"id":42,"title":"Hello"}', $restored->payload);
    }

    public function testAnAddressInTheOwnNetworkIsNotCalled(): void
    {
        $job = new SendWebhookJob(1, 'http://127.0.0.1:1/hook', '', 'Test', '{}');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('private_address');
        $job->handle(\Xmf\Container\Container::getInstance());
    }
}
