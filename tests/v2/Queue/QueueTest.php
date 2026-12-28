<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Queue\Event\JobDispatched;
use Xmf\Queue\JobInterface;
use Xmf\Queue\Queue;

final class QueueTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private Queue $queue;
    private EventBus $eventBus;
    private ListenerProvider $provider;

    /** @var list<JobDispatched> */
    private array $dispatched = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(Queue::createTableSql());

        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);

        $this->provider->addListener(JobDispatched::class, function (JobDispatched $e): void {
            $this->dispatched[] = $e;
        });

        $this->queue = new Queue($this->db, $this->eventBus);
        $this->dispatched = [];
    }

    public function testPushInsertsJobAndReturnsId(): void
    {
        $job = $this->createJob('test-123');

        $id = $this->queue->push($job);

        $this->assertSame('test-123', $id);
        $this->assertSame(1, $this->queue->pending());
    }

    public function testPushDispatchesEvent(): void
    {
        $job = $this->createJob('evt-1');

        $this->queue->push($job);

        $this->assertCount(1, $this->dispatched);
        $this->assertSame('evt-1', $this->dispatched[0]->jobId);
        $this->assertSame('default', $this->dispatched[0]->queue);
    }

    public function testPushOnUsesSpecificQueue(): void
    {
        $job = $this->createJob('q-1');

        $this->queue->pushOn('email', $job);

        $this->assertSame(0, $this->queue->pending('default'));
        $this->assertSame(1, $this->queue->pending('email'));
        $this->assertSame('email', $this->dispatched[0]->queue);
    }

    public function testLaterSetsDelayedAvailability(): void
    {
        $job = $this->createJob('delay-1');

        $this->queue->later(300, $job);

        // Job is pending but not yet available (available_at is in the future)
        $this->assertSame(1, $this->queue->pending());
        $this->assertGreaterThan(0, $this->dispatched[0]->availableAt);
    }

    public function testPendingCountsCorrectly(): void
    {
        $this->assertSame(0, $this->queue->pending());

        $this->queue->push($this->createJob('a'));
        $this->queue->push($this->createJob('b'));
        $this->queue->pushOn('email', $this->createJob('c'));

        $this->assertSame(3, $this->queue->pending());
        $this->assertSame(2, $this->queue->pending('default'));
        $this->assertSame(1, $this->queue->pending('email'));
    }

    public function testPruneRemovesOldCompletedJobs(): void
    {
        $this->queue->push($this->createJob('p-1'));

        // Manually mark as completed with an old timestamp
        $table = $this->db->prefix('xmf_queue_jobs');
        $old = time() - 200000;
        $this->db->exec("UPDATE `{$table}` SET `status` = 'completed', `created_at` = {$old}");

        $pruned = $this->queue->prune(86400);
        $this->assertSame(1, $pruned);
        $this->assertSame(0, $this->queue->pending());
    }

    public function testPruneDoesNotRemovePendingJobs(): void
    {
        $this->queue->push($this->createJob('keep'));

        // Even with old created_at, pending jobs should not be pruned
        $table = $this->db->prefix('xmf_queue_jobs');
        $old = time() - 200000;
        $this->db->exec("UPDATE `{$table}` SET `created_at` = {$old}");

        $pruned = $this->queue->prune(86400);
        $this->assertSame(0, $pruned);
        $this->assertSame(1, $this->queue->pending());
    }

    public function testCreateTableSqlGeneratesValidDDL(): void
    {
        $sql = Queue::createTableSql('myprefix');

        $this->assertStringContainsString('myprefix_xmf_queue_jobs', $sql);
        $this->assertStringContainsString('job_id', $sql);
        $this->assertStringContainsString('payload', $sql);
        $this->assertStringContainsString('status', $sql);
        $this->assertStringContainsString('PRIMARY KEY', $sql);
    }

    public function testQueuedJobAttributeIsUsedForMaxRetries(): void
    {
        $job = $this->createAttributedJob('attr-1');

        $this->queue->push($job);

        // Verify the job was inserted with the attribute's retry count
        $table = $this->db->prefix('xmf_queue_jobs');
        $result = $this->db->query("SELECT `max_retries` FROM `{$table}` WHERE `job_id` = 'attr-1'");
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        $this->assertSame(5, (int) $row['max_retries']);
    }

    public function testQueueWithoutEventBus(): void
    {
        $queue = new Queue($this->db);

        $id = $queue->push($this->createJob('no-bus'));

        $this->assertSame('no-bus', $id);
        $this->assertSame(1, $queue->pending());
    }

    private function createJob(string $id): JobInterface
    {
        return new TestSuccessJob($id);
    }

    private function createAttributedJob(string $id): JobInterface
    {
        return new TestAttributedJob($id);
    }
}
