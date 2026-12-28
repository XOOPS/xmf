<?php

declare(strict_types=1);

namespace Xmf\Test\Scheduler;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Scheduler\CronMatcher;
use Xmf\Scheduler\Event\TaskCompleted;
use Xmf\Scheduler\Event\TaskFailed;
use Xmf\Scheduler\Event\TaskStarted;
use Xmf\Scheduler\ScheduledTaskInterface;
use Xmf\Scheduler\TaskRegistry;
use Xmf\Scheduler\TaskRunner;

final class TaskRunnerTest extends TestCase
{
    private TaskRegistry $registry;
    private ListenerProvider $provider;
    private EventBus $eventBus;
    private TaskRunner $runner;

    protected function setUp(): void
    {
        $this->registry = new TaskRegistry(new CronMatcher());
        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);
        // No lock dir — skip file locking for tests
        $this->runner = new TaskRunner($this->registry, $this->eventBus);
    }

    public function testRunDueTasksExecutesMatchingTasks(): void
    {
        $task = $this->createTask('every_minute', '* * * * *');
        $this->registry->add($task);

        $results = $this->runner->runDueTasks(new \DateTimeImmutable());

        self::assertCount(1, $results);
        self::assertTrue($results[0]->success);
        self::assertSame('every_minute', $results[0]->taskName);
        self::assertTrue($task->executed);
    }

    public function testRunDueTasksSkipsNonDueTasks(): void
    {
        // Only due at minute 59
        $task = $this->createTask('late', '59 23 31 12 *');
        $this->registry->add($task);

        // Current time is not minute 59 of hour 23 on Dec 31
        $results = $this->runner->runDueTasks(new \DateTimeImmutable('2026-03-03 14:00:00'));

        self::assertCount(0, $results);
        self::assertFalse($task->executed);
    }

    public function testRunDueTasksReturnsEmptyForNoTasks(): void
    {
        $results = $this->runner->runDueTasks(new \DateTimeImmutable());
        self::assertSame([], $results);
    }

    public function testRunTaskDispatchesStartedAndCompletedEvents(): void
    {
        $task = $this->createTask('simple', '* * * * *');
        $this->registry->add($task);

        $events = [];
        $this->provider->addListener(TaskStarted::class, function (TaskStarted $e) use (&$events): void {
            $events[] = $e;
        });
        $this->provider->addListener(TaskCompleted::class, function (TaskCompleted $e) use (&$events): void {
            $events[] = $e;
        });

        $this->runner->runTask($task);

        self::assertCount(2, $events);
        self::assertInstanceOf(TaskStarted::class, $events[0]);
        self::assertSame('simple', $events[0]->taskName);
        self::assertInstanceOf(TaskCompleted::class, $events[1]);
        self::assertSame('simple', $events[1]->taskName);
        self::assertGreaterThan(0.0, $events[1]->duration);
    }

    public function testRunTaskDispatchesFailedEventOnException(): void
    {
        $task = $this->createFailingTask('broken', '* * * * *', 'Something went wrong');
        $this->registry->add($task);

        $failedEvent = null;
        $this->provider->addListener(TaskFailed::class, function (TaskFailed $e) use (&$failedEvent): void {
            $failedEvent = $e;
        });

        $result = $this->runner->runTask($task);

        self::assertFalse($result->success);
        self::assertSame('Something went wrong', $result->message);
        self::assertInstanceOf(TaskFailed::class, $failedEvent);
        self::assertSame('broken', $failedEvent->taskName);
        self::assertSame('Something went wrong', $failedEvent->exception->getMessage());
    }

    public function testRunTaskWithoutEventBus(): void
    {
        $registry = new TaskRegistry(new CronMatcher());
        $runner = new TaskRunner($registry);

        $task = $this->createTask('solo', '* * * * *');
        $registry->add($task);

        $result = $runner->runTask($task);

        self::assertTrue($result->success);
        self::assertTrue($task->executed);
    }

    public function testRunTaskWithFileLocking(): void
    {
        $lockDir = sys_get_temp_dir() . '/xmf_scheduler_test_' . uniqid();
        $runner = new TaskRunner($this->registry, $this->eventBus, $lockDir);

        $task = $this->createTask('locked', '* * * * *');
        $this->registry->add($task);

        $result = $runner->runTask($task);

        self::assertTrue($result->success);
        self::assertTrue($task->executed);

        // Lock file should be cleaned up
        $lockFile = $lockDir . '/locked.lock';
        self::assertFileDoesNotExist($lockFile);

        // Clean up lock directory
        @rmdir($lockDir);
    }

    public function testMultipleDueTasksAllExecute(): void
    {
        $task1 = $this->createTask('t1', '* * * * *');
        $task2 = $this->createTask('t2', '* * * * *');
        $task3 = $this->createFailingTask('t3', '* * * * *', 'fail');

        $this->registry->add($task1);
        $this->registry->add($task2);
        $this->registry->add($task3);

        $results = $this->runner->runDueTasks(new \DateTimeImmutable());

        self::assertCount(3, $results);
        self::assertTrue($results[0]->success);
        self::assertTrue($results[1]->success);
        self::assertFalse($results[2]->success);

        // First two should have executed; third attempted but failed
        self::assertTrue($task1->executed);
        self::assertTrue($task2->executed);
    }

    public function testRunResultMessage(): void
    {
        $task = $this->createTask('fast', '* * * * *');
        $this->registry->add($task);

        $result = $this->runner->runTask($task);
        self::assertStringContainsString('Completed in', $result->message);
    }

    private function createTask(string $name, string $schedule): ScheduledTaskInterface&HasExecutedFlag
    {
        return new class ($name, $schedule) implements ScheduledTaskInterface, HasExecutedFlag {
            public bool $executed = false;

            public function __construct(
                private readonly string $name,
                private readonly string $schedule,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getSchedule(): string
            {
                return $this->schedule;
            }

            public function execute(): void
            {
                $this->executed = true;
            }
        };
    }

    private function createFailingTask(string $name, string $schedule, string $message): ScheduledTaskInterface
    {
        return new class ($name, $schedule, $message) implements ScheduledTaskInterface {
            public function __construct(
                private readonly string $name,
                private readonly string $schedule,
                private readonly string $message,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getSchedule(): string
            {
                return $this->schedule;
            }

            public function execute(): void
            {
                throw new \RuntimeException($this->message);
            }
        };
    }
}

interface HasExecutedFlag
{
    // Marker to access $executed property in tests
}
