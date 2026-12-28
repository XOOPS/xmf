<?php

declare(strict_types=1);

namespace Xmf\Test\Scheduler;

use PHPUnit\Framework\TestCase;
use Xmf\Scheduler\CronMatcher;
use Xmf\Scheduler\ScheduledTaskInterface;
use Xmf\Scheduler\TaskDefinition;
use Xmf\Scheduler\TaskRegistry;

final class TaskRegistryTest extends TestCase
{
    private TaskRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new TaskRegistry(new CronMatcher());
    }

    public function testAddAndHas(): void
    {
        $task = $this->createTask('cleanup', '* * * * *');
        $this->registry->add($task);

        self::assertTrue($this->registry->has('cleanup'));
        self::assertFalse($this->registry->has('nonexistent'));
    }

    public function testAddDuplicateThrows(): void
    {
        $task = $this->createTask('cleanup', '* * * * *');
        $this->registry->add($task);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Task 'cleanup' is already registered.");
        $this->registry->add($task);
    }

    public function testRemove(): void
    {
        $task = $this->createTask('cleanup', '* * * * *');
        $this->registry->add($task);

        $this->registry->remove('cleanup');
        self::assertFalse($this->registry->has('cleanup'));
    }

    public function testRemoveNonexistentIsNoOp(): void
    {
        $this->registry->remove('ghost');
        self::assertFalse($this->registry->has('ghost'));
    }

    public function testGetDefinition(): void
    {
        $task = $this->createTask('report', '0 3 * * *');
        $this->registry->add($task, 'Daily report', true);

        $def = $this->registry->getDefinition('report');
        self::assertInstanceOf(TaskDefinition::class, $def);
        self::assertSame('report', $def->name);
        self::assertSame('0 3 * * *', $def->schedule);
        self::assertSame('Daily report', $def->description);
        self::assertTrue($def->enabled);
    }

    public function testGetDefinitionReturnsNullForMissing(): void
    {
        self::assertNull($this->registry->getDefinition('missing'));
    }

    public function testGetAllDefinitions(): void
    {
        $this->registry->add($this->createTask('a', '* * * * *'));
        $this->registry->add($this->createTask('b', '0 * * * *'));

        $defs = $this->registry->getAllDefinitions();
        self::assertCount(2, $defs);
        self::assertSame('a', $defs[0]->name);
        self::assertSame('b', $defs[1]->name);
    }

    public function testGetDueTasksMatchesCron(): void
    {
        // Task due at minute 0 of every hour
        $this->registry->add($this->createTask('hourly', '0 * * * *'));
        // Task due every minute
        $this->registry->add($this->createTask('always', '* * * * *'));

        $atMinuteZero = new \DateTimeImmutable('2026-03-03 14:00:00');
        $due = $this->registry->getDueTasks($atMinuteZero);
        self::assertCount(2, $due);

        $atMinuteFive = new \DateTimeImmutable('2026-03-03 14:05:00');
        $due = $this->registry->getDueTasks($atMinuteFive);
        self::assertCount(1, $due);
        self::assertSame('always', $due[0]->getName());
    }

    public function testGetDueTasksSkipsDisabled(): void
    {
        $this->registry->add($this->createTask('active', '* * * * *'), '', true);
        $this->registry->add($this->createTask('inactive', '* * * * *'), '', false);

        $due = $this->registry->getDueTasks(new \DateTimeImmutable());
        self::assertCount(1, $due);
        self::assertSame('active', $due[0]->getName());
    }

    public function testSetEnabled(): void
    {
        $this->registry->add($this->createTask('task1', '* * * * *'), '', true);

        // Disable
        $this->registry->setEnabled('task1', false);
        $def = $this->registry->getDefinition('task1');
        self::assertFalse($def->enabled);

        // Re-enable
        $this->registry->setEnabled('task1', true);
        $def = $this->registry->getDefinition('task1');
        self::assertTrue($def->enabled);
    }

    public function testSetEnabledNonexistentIsNoOp(): void
    {
        $this->registry->setEnabled('ghost', true);
        self::assertFalse($this->registry->has('ghost'));
    }

    public function testGetDueTasksReturnsEmptyWhenNoneRegistered(): void
    {
        $due = $this->registry->getDueTasks(new \DateTimeImmutable());
        self::assertSame([], $due);
    }

    private function createTask(string $name, string $schedule): ScheduledTaskInterface
    {
        return new class ($name, $schedule) implements ScheduledTaskInterface {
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
}
