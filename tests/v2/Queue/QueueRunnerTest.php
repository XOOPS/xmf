<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Queue\Event\JobCompleted;
use Xmf\Queue\Event\JobFailed;
use Xmf\Queue\Event\JobRetrying;
use Xmf\Queue\JobInterface;
use Xmf\Queue\Queue;
use Xmf\Queue\QueueRunner;
use Xmf\Security\Serializer;

final class QueueRunnerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private Queue $queue;
    private QueueRunner $runner;
    private Container $container;
    private ListenerProvider $provider;
    private EventBus $eventBus;

    /** @var list<object> */
    private array $events = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(Queue::createTableSql());

        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);
        $this->container = Container::getInstance();

        $this->queue = new Queue($this->db, $this->eventBus);
        $this->runner = new QueueRunner($this->db, $this->container, $this->eventBus);

        $this->events = [];

        $this->provider->addListener(JobCompleted::class, function (JobCompleted $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(JobFailed::class, function (JobFailed $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(JobRetrying::class, function (JobRetrying $e): void {
            $this->events[] = $e;
        });
    }

    public function testProcessNextReturnsFalseOnEmptyQueue(): void
    {
        $this->assertFalse($this->runner->processNext());
    }

    public function testDeserializerRejectsPayloadWhoseClassDoesNotMatchTheRecordedClass(): void
    {
        $method = (new \ReflectionClass(QueueRunner::class))->getMethod('deserialize');
        $payload = Serializer::toLegacy($this->createSuccessJob('mismatch'));

        $this->assertNull($method->invoke($this->runner, $payload, \stdClass::class));
    }

    public function testProcessNextExecutesJobSuccessfully(): void
    {
        $this->queue->push($this->createSuccessJob('ok-1'));

        $result = $this->runner->processNext();

        $this->assertTrue($result);
        $this->assertSame(0, $this->queue->pending());

        // Verify JobCompleted event
        $this->assertCount(1, $this->filterEvents(JobCompleted::class));
        /** @var JobCompleted $event */
        $event = $this->filterEvents(JobCompleted::class)[0];
        $this->assertSame('ok-1', $event->jobId);
        $this->assertSame('default', $event->queue);
        $this->assertGreaterThanOrEqual(0.0, $event->duration);
    }

    public function testProcessNextHandlesFailedJobWithRetries(): void
    {
        $this->queue->push(new TestFailingJob('fail-1'));

        // First attempt — should retry (retries=3, attempts goes from 0 to 1)
        $this->runner->processNext();

        $retryEvents = $this->filterEvents(JobRetrying::class);
        $this->assertCount(1, $retryEvents);
        /** @var JobRetrying $retry */
        $retry = $retryEvents[0];
        $this->assertSame('fail-1', $retry->jobId);
        $this->assertSame(1, $retry->attempt);
        $this->assertSame(3, $retry->maxRetries);
        $this->assertSame(10, $retry->backoffSeconds);
    }

    public function testProcessNextMarksJobFailedAfterExhaustingRetries(): void
    {
        // Create a job with retries=1, so first failure is final
        $this->queue->push($this->createFailingJobNoRetries('fatal-1'));

        $this->runner->processNext();

        $failEvents = $this->filterEvents(JobFailed::class);
        $this->assertCount(1, $failEvents);
        /** @var JobFailed $fail */
        $fail = $failEvents[0];
        $this->assertSame('fatal-1', $fail->jobId);
        $this->assertSame('Job exploded', $fail->errorMessage);
        $this->assertSame(1, $fail->attempts);
    }

    public function testRunProcessesMultipleJobs(): void
    {
        $this->queue->push($this->createSuccessJob('r-1'));
        $this->queue->push($this->createSuccessJob('r-2'));
        $this->queue->push($this->createSuccessJob('r-3'));

        $processed = $this->runner->run(limit: 2);

        $this->assertSame(2, $processed);
        $this->assertSame(1, $this->queue->pending());
    }

    public function testRunWithZeroLimitProcessesAll(): void
    {
        $this->queue->push($this->createSuccessJob('all-1'));
        $this->queue->push($this->createSuccessJob('all-2'));

        $processed = $this->runner->run(limit: 0);

        $this->assertSame(2, $processed);
        $this->assertSame(0, $this->queue->pending());
    }

    public function testRunRespectsQueueFilter(): void
    {
        $this->queue->push($this->createSuccessJob('def-1'));
        $this->queue->pushOn('email', $this->createSuccessJob('em-1'));

        $processed = $this->runner->run(limit: 10, queue: 'email');

        $this->assertSame(1, $processed);
        $this->assertSame(1, $this->queue->pending('default'));
        $this->assertSame(0, $this->queue->pending('email'));
    }

    public function testStopBreaksRunLoop(): void
    {
        $this->queue->push($this->createSuccessJob('s-1'));
        $this->queue->push($this->createSuccessJob('s-2'));
        $this->queue->push($this->createSuccessJob('s-3'));

        // Trigger stop after first completed event
        $this->provider->addListener(JobCompleted::class, function () {
            $this->runner->stop();
        });

        $processed = $this->runner->run();

        $this->assertSame(1, $processed);
    }

    public function testRetryResetsFailedJob(): void
    {
        // Push a job that will fail with no retries
        $this->queue->push($this->createFailingJobNoRetries('retry-me'));

        // Process it — it will fail
        $this->runner->processNext();
        $this->assertSame(0, $this->queue->pending());

        // Retry it
        $result = $this->runner->retry('retry-me');
        $this->assertTrue($result);
        $this->assertSame(1, $this->queue->pending());
    }

    public function testRetryReturnsFalseForNonFailedJob(): void
    {
        $this->queue->push($this->createSuccessJob('not-failed'));

        // Job is pending, not failed
        $result = $this->runner->retry('not-failed');
        $this->assertFalse($result);
    }

    public function testRetryReturnsFalseForNonexistentJob(): void
    {
        $result = $this->runner->retry('nonexistent');
        $this->assertFalse($result);
    }

    public function testProcessNextWithoutEventBus(): void
    {
        $runner = new QueueRunner($this->db, $this->container);
        $this->queue->push($this->createSuccessJob('no-bus'));

        $result = $runner->processNext();
        $this->assertTrue($result);
        $this->assertSame(0, $this->queue->pending());
    }

    public function testLaterJobNotProcessedBeforeDelay(): void
    {
        $this->queue->later(9999, $this->createSuccessJob('delayed'));

        // Should not process because available_at is in the future
        $result = $this->runner->processNext();
        $this->assertFalse($result);
        $this->assertSame(1, $this->queue->pending());
    }

    public function testJobStatusTransitions(): void
    {
        $this->queue->push($this->createSuccessJob('status-1'));

        $table = $this->db->prefix('xmf_queue_jobs');

        // Initially pending
        $result = $this->db->query("SELECT `status` FROM `{$table}` WHERE `job_id` = 'status-1'");
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);
        $this->assertSame('pending', $row['status']);

        // After processing, completed
        $this->runner->processNext();
        $result = $this->db->query("SELECT `status`, `completed_at` FROM `{$table}` WHERE `job_id` = 'status-1'");
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);
        $this->assertSame('completed', $row['status']);
        $this->assertNotNull($row['completed_at']);
    }

    /**
     * @param class-string $class
     * @return list<object>
     */
    private function filterEvents(string $class): array
    {
        return array_values(array_filter($this->events, static fn(object $e): bool => $e instanceof $class));
    }

    private function createSuccessJob(string $id): JobInterface
    {
        return new TestSuccessJob($id);
    }

    private function createFailingJobNoRetries(string $id): JobInterface
    {
        return new TestFailingJobNoRetries($id);
    }
}
