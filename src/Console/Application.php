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

namespace Xmf\Console;

/**
 * Minimal CLI application that routes commands.
 *
 * Usage:
 *   $app = new Application('XMF Console', '1.0.0');
 *   $app->add(new SchedulerRunCommand($registry, $runner));
 *   $app->add(new CacheClearCommand($cache));
 *   exit($app->run(Input::fromArgv($argv)));
 *
 * @tier 2 (extended)
 */
final class Application
{
    /** @var array<string, CommandInterface> */
    private array $commands = [];

    public function __construct(
        private readonly string $name = 'XMF Console',
        private readonly string $version = '1.0.0',
    ) {
    }

    /**
     * Register a command.
     */
    public function add(CommandInterface $command): self
    {
        $this->commands[$command->getName()] = $command;
        return $this;
    }

    /**
     * Run the application.
     *
     * @return int Exit code (0 = success)
     */
    public function run(?Input $input = null, ?Output $output = null): int
    {
        /** @var list<string> $argv */
        $argv = $_SERVER['argv'] ?? [];
        $input ??= Input::fromArgv($argv);
        $output ??= new Output();

        $commandName = $input->getCommand();

        if ($commandName === '' || $commandName === 'help' || $input->hasOption('help')) {
            $this->showHelp($output);
            // Caller controls flush
            return 0;
        }

        if ($commandName === 'list') {
            $this->showHelp($output);
            // Caller controls flush
            return 0;
        }

        if (!isset($this->commands[$commandName])) {
            $output->error("Unknown command: '{$commandName}'");
            $output->writeln();
            $this->showHelp($output);
            // Caller controls flush
            return 1;
        }

        try {
            $exitCode = $this->commands[$commandName]->execute($input, $output);
            // Caller controls flush
            return $exitCode;
        } catch (\Throwable $e) {
            $output->error($e->getMessage());
            // Caller controls flush
            return 1;
        }
    }

    /**
     * Get a registered command by name.
     */
    public function get(string $name): ?CommandInterface
    {
        return $this->commands[$name] ?? null;
    }

    /**
     * Check if a command is registered.
     */
    public function has(string $name): bool
    {
        return isset($this->commands[$name]);
    }

    /**
     * Get all registered commands.
     *
     * @return array<string, CommandInterface>
     */
    public function getCommands(): array
    {
        return $this->commands;
    }

    /**
     * Display help listing.
     */
    private function showHelp(Output $output): void
    {
        $output->writeln("{$this->name} v{$this->version}");
        $output->writeln();
        $output->writeln('Available commands:');

        if (empty($this->commands)) {
            $output->writeln('  (none)');
            return;
        }

        $maxLen = max(array_map('strlen', array_keys($this->commands)));
        foreach ($this->commands as $name => $command) {
            $output->writeln('  ' . str_pad($name, $maxLen + 2) . $command->getDescription());
        }
    }
}
