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

namespace Xmf\Module\Bootstrap;

/**
 * Result of a module install/update/uninstall operation.
 *
 * Wraps success/failure with messages for the XOOPS module lifecycle.
 * All errors are captured as messages — no exceptions leak to XOOPS core.
 *
 * Usage:
 *   return InstallResult::success('Tables created successfully.');
 *   return InstallResult::failure('Migration 003 failed: column exists.');
 *   return InstallResult::success()->withMessage('Migrated to v1.2');
 */
final class InstallResult
{
    /** @var list<string> */
    private array $messages;

    /**
     * @param list<string> $messages
     */
    private function __construct(
        private readonly bool $success,
        array $messages = [],
    ) {
        $this->messages = $messages;
    }

    /**
     * Create a success result with optional message.
     */
    public static function success(string $message = ''): self
    {
        return new self(true, $message !== '' ? [$message] : []);
    }

    /**
     * Create a failure result with an error message.
     */
    public static function failure(string $message): self
    {
        return new self(false, [$message]);
    }

    /**
     * Whether the operation succeeded.
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Add a message to the result (returns new instance for immutability).
     */
    public function withMessage(string $message): self
    {
        $clone = clone $this;
        $clone->messages[] = $message;
        return $clone;
    }

    /**
     * All messages (informational on success, errors on failure).
     *
     * @return list<string>
     */
    public function messages(): array
    {
        return $this->messages;
    }

    /**
     * First message, or empty string.
     */
    public function firstMessage(): string
    {
        return $this->messages[0] ?? '';
    }
}
