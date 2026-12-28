<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Scheduler;

/**
 * Collects scheduled tasks and resolves which are due at a given time.
 *
 * Tasks are registered via add(), then getDueTasks() filters by cron schedule.
 *
 * Usage:
 *   $registry = new TaskRegistry(new CronMatcher());
 *   $registry->add($pruneTask);
 *   $registry->add($reportTask);
 *
 *   $dueTasks = $registry->getDueTasks(new \DateTimeImmutable());
 *
 * @tier 2 (extended — uses CronMatcher)
 */
final class TaskRegistry
{
    /** @var array<string, array{task: ScheduledTaskInterface, definition: TaskDefinition}> */
    private array $tasks = [];

    public function __construct(
        private readonly CronMatcher $cronMatcher,
    ) {
    }

    /**
     * Register a scheduled task.
     *
     * @throws \InvalidArgumentException if a task with the same name is already registered
     */
    public function add(ScheduledTaskInterface $task, string $description = '', bool $enabled = true): void
    {
        $name = $task->getName();
        if (isset($this->tasks[$name])) {
            throw new \InvalidArgumentException("Task '{$name}' is already registered.");
        }

        $this->tasks[$name] = [
            'task' => $task,
            'definition' => new TaskDefinition(
                name: $name,
                schedule: $task->getSchedule(),
                description: $description,
                enabled: $enabled,
            ),
        ];
    }

    /**
     * Remove a task by name.
     */
    public function remove(string $name): void
    {
        unset($this->tasks[$name]);
    }

    /**
     * Get all tasks that are due at the given time and enabled.
     *
     * @return list<ScheduledTaskInterface>
     */
    public function getDueTasks(\DateTimeImmutable $now): array
    {
        $due = [];
        foreach ($this->tasks as $entry) {
            if (!$entry['definition']->enabled) {
                continue;
            }
            if ($this->cronMatcher->isDue($entry['definition']->schedule, $now)) {
                $due[] = $entry['task'];
            }
        }

        return $due;
    }

    /**
     * Get the definition for a named task.
     */
    public function getDefinition(string $name): ?TaskDefinition
    {
        return $this->tasks[$name]['definition'] ?? null;
    }

    /**
     * Get all registered task definitions.
     *
     * @return list<TaskDefinition>
     */
    public function getAllDefinitions(): array
    {
        return array_values(array_map(
            static fn(array $entry): TaskDefinition => $entry['definition'],
            $this->tasks,
        ));
    }

    /**
     * Check if a task is registered.
     */
    public function has(string $name): bool
    {
        return isset($this->tasks[$name]);
    }

    /**
     * Enable or disable a task.
     */
    public function setEnabled(string $name, bool $enabled): void
    {
        if (!isset($this->tasks[$name])) {
            return;
        }

        $old = $this->tasks[$name]['definition'];
        $this->tasks[$name]['definition'] = new TaskDefinition(
            name: $old->name,
            schedule: $old->schedule,
            description: $old->description,
            enabled: $enabled,
        );
    }
}
