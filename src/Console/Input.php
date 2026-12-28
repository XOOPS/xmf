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
 * Parsed CLI arguments and options.
 *
 * Extracts positional arguments and --option=value pairs from argv.
 *
 * Usage:
 *   $input = Input::fromArgv(['bin/console', 'scheduler:run', '--force', '--limit=10']);
 *   $input->getCommand();          // 'scheduler:run'
 *   $input->getOption('force');     // 'true'
 *   $input->getOption('limit');     // '10'
 *   $input->getArgument(0);        // 'scheduler:run'
 *
 * @tier 1 (core)
 */
final class Input
{
    /**
     * @param list<string> $arguments Positional arguments (after script name)
     * @param array<string, string> $options Parsed --key=value options
     */
    public function __construct(
        private readonly array $arguments = [],
        private readonly array $options = [],
    ) {
    }

    /**
     * Parse from raw argv array.
     *
     * @param list<string> $argv
     */
    public static function fromArgv(array $argv): self
    {
        // Remove script name
        array_shift($argv);

        $arguments = [];
        $options = [];

        foreach ($argv as $token) {
            if (str_starts_with($token, '--')) {
                $stripped = substr($token, 2);
                if (str_contains($stripped, '=')) {
                    [$key, $value] = explode('=', $stripped, 2);
                    $options[$key] = $value;
                } else {
                    $options[$stripped] = 'true';
                }
            } elseif (str_starts_with($token, '-') && strlen($token) > 1) {
                // Short flags: -v, -f
                $options[substr($token, 1)] = 'true';
            } else {
                $arguments[] = $token;
            }
        }

        return new self($arguments, $options);
    }

    /**
     * Get the command name (first positional argument).
     */
    public function getCommand(): string
    {
        return $this->arguments[0] ?? '';
    }

    /**
     * Get a positional argument by index (0-based, excluding command).
     */
    public function getArgument(int $index): ?string
    {
        // Index 0 = first arg after command
        return $this->arguments[$index + 1] ?? null;
    }

    /**
     * Get all positional arguments (excluding command).
     *
     * @return list<string>
     */
    public function getArguments(): array
    {
        return array_slice($this->arguments, 1);
    }

    /**
     * Get an option value.
     */
    public function getOption(string $name, ?string $default = null): ?string
    {
        return $this->options[$name] ?? $default;
    }

    /**
     * Check if an option was provided.
     */
    public function hasOption(string $name): bool
    {
        return isset($this->options[$name]);
    }

    /**
     * Get all options.
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        return $this->options;
    }
}
