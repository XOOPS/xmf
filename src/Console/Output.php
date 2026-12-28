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
 * CLI output helper with formatting support.
 *
 * Provides write, writeln, error, success, warning, and table formatting.
 * Captures output in a buffer for testability.
 *
 * @tier 1 (core)
 */
final class Output
{
    private string $buffer = '';
    private string $errorBuffer = '';

    /**
     * Write text (no newline).
     */
    public function write(string $text): void
    {
        $this->buffer .= $text;
    }

    /**
     * Write a line of text.
     */
    public function writeln(string $text = ''): void
    {
        $this->buffer .= $text . "\n";
    }

    /**
     * Write an error message.
     */
    public function error(string $text): void
    {
        $this->errorBuffer .= "[ERROR] {$text}\n";
    }

    /**
     * Write a success message.
     */
    public function success(string $text): void
    {
        $this->buffer .= "[OK] {$text}\n";
    }

    /**
     * Write a warning message.
     */
    public function warning(string $text): void
    {
        $this->buffer .= "[WARNING] {$text}\n";
    }

    /**
     * Render a table.
     *
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    public function table(array $headers, array $rows): void
    {
        // Calculate column widths
        $widths = array_map('strlen', $headers);
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $widths[$i] = max($widths[$i] ?? 0, strlen($cell));
            }
        }

        // Build separator
        $sep = '+';
        foreach ($widths as $w) {
            $sep .= str_repeat('-', $w + 2) . '+';
        }

        // Header
        $this->writeln($sep);
        $line = '|';
        foreach ($headers as $i => $header) {
            $line .= ' ' . str_pad($header, $widths[$i]) . ' |';
        }
        $this->writeln($line);
        $this->writeln($sep);

        // Rows
        foreach ($rows as $row) {
            $line = '|';
            foreach ($row as $i => $cell) {
                $line .= ' ' . str_pad($cell, $widths[$i] ?? 0) . ' |';
            }
            $this->writeln($line);
        }
        $this->writeln($sep);
    }

    /**
     * Get all captured standard output.
     */
    public function getBuffer(): string
    {
        return $this->buffer;
    }

    /**
     * Get all captured error output.
     */
    public function getErrorBuffer(): string
    {
        return $this->errorBuffer;
    }

    /**
     * Flush output to STDOUT/STDERR and clear buffers.
     */
    public function flush(): void
    {
        if ($this->buffer !== '') {
            fwrite(\STDOUT, $this->buffer);
            $this->buffer = '';
        }
        if ($this->errorBuffer !== '') {
            fwrite(\STDERR, $this->errorBuffer);
            $this->errorBuffer = '';
        }
    }
}
