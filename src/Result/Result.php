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

namespace Xmf\Result;

/**
 * Result monad for operation outcomes.
 *
 * Replaces mixed return types and exception-based error handling with a
 * consistent, type-safe container. Every service operation returns a Result
 * that must be checked for success before accessing the payload.
 *
 * Usage:
 *   $result = Result::ok($article);
 *   $result = Result::fail('Validation failed', ['title' => 'Required']);
 *
 *   if ($result->isOk()) {
 *       $article = $result->value();
 *   } else {
 *       $errors = $result->errors();
 *   }
 *
 * Chaining:
 *   $result->andThen(fn($v) => Result::ok(transform($v)))
 *          ->map(fn($v) => $v->toArray());
 *
 * @template T
 */
final class Result
{
    /** @var T */
    private readonly mixed $data;
    private readonly bool $success;
    private readonly string $message;
    /** @var array<string, string|list<string>> */
    private readonly array $fieldErrors;

    /**
     * @param T $data
     * @param array<string, string|list<string>> $errors
     */
    private function __construct(bool $success, mixed $data, string $message, array $errors)
    {
        $this->success = $success;
        $this->data = $data;
        $this->message = $message;
        $this->fieldErrors = $errors;
    }

    /**
     * Create a success result with a payload.
     *
     * @template U
     * @param U $data
     * @return self<U>
     */
    public static function ok(mixed $data = null): self
    {
        return new self(true, $data, '', []);
    }

    /**
     * Create a failure result with a message and optional field-level errors.
     *
     * @param array<string, string|list<string>> $errors
     * @return self<null>
     */
    public static function fail(string $message, array $errors = []): self
    {
        return new self(false, null, $message, $errors);
    }

    /**
     * Check if the operation succeeded.
     */
    public function isOk(): bool
    {
        return $this->success;
    }

    /**
     * Check if the operation failed.
     */
    public function isFail(): bool
    {
        return !$this->success;
    }

    /**
     * Get the success payload.
     *
     * @return T
     * @throws \RuntimeException if the result is a failure
     */
    public function value(): mixed
    {
        if (!$this->success) {
            throw new \RuntimeException(
                'Cannot access value of a failed Result: ' . $this->message,
            );
        }

        return $this->data;
    }

    /**
     * Get the success payload, or a default if failed.
     *
     * @template D
     * @param D $default
     * @return T|D
     */
    public function valueOr(mixed $default): mixed
    {
        return $this->success ? $this->data : $default;
    }

    /**
     * Get the error message (empty string on success).
     */
    public function errorMessage(): string
    {
        return $this->message;
    }

    /**
     * Get field-level errors (empty array on success).
     *
     * @return array<string, string|list<string>>
     */
    public function errors(): array
    {
        return $this->fieldErrors;
    }

    /**
     * Monadic bind — chain a callback that returns a Result.
     *
     * If this result is a failure, the callback is skipped and the failure
     * propagates. If this result is ok, the callback receives the payload
     * and must return a new Result.
     *
     * @template U
     * @param callable(T): self<U> $callback
     * @return self<U>
     */
    public function andThen(callable $callback): self
    {
        if (!$this->success) {
            /** @var self<U> */
            return $this; // @phpstan-ignore varTag.nativeType
        }

        return $callback($this->data);
    }

    /**
     * Transform the success payload without changing the Result type.
     *
     * If this result is a failure, the transformation is skipped.
     *
     * @template U
     * @param callable(T): U $fn
     * @return self<U>
     */
    public function map(callable $fn): self
    {
        if (!$this->success) {
            /** @var self<U> */
            return $this; // @phpstan-ignore varTag.nativeType
        }

        return self::ok($fn($this->data));
    }

    // ---------------------------------------------------------------
    // Backward-compatible aliases
    // ---------------------------------------------------------------

    /**
     * Alias for isOk().
     */
    public function isSuccess(): bool
    {
        return $this->isOk();
    }

    /**
     * Alias for value().
     *
     * @return T
     */
    public function getData(): mixed
    {
        return $this->value();
    }

    /**
     * Alias for errorMessage().
     */
    public function getMessage(): string
    {
        return $this->errorMessage();
    }
}
