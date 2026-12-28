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

namespace Xmf\Http\Adr;

/**
 * Payload — the typed outcome between Action and Responder (Pillar A-3;
 * Xadr's ResponseSelector reconciled with the status-enum camp).
 *
 * Status is APPLICATION vocabulary — the HTTP mapping lives in responders,
 * never here. Well-known statuses ship as constants + factories; modules may
 * mint custom string statuses through of().
 *
 * Degenerate-ADR rule: an action under ~30 lines with one response variant
 * may skip the split and return an HttpResponse directly — Payload is opt-in
 * structure, not ceremony.
 *
 * @tier extended
 */
final readonly class Payload
{
    public const SUCCESS = 'success';
    public const CREATED = 'created';
    public const NOT_FOUND = 'not_found';
    public const NOT_VALID = 'not_valid';
    public const FORBIDDEN = 'forbidden';
    public const NONE = 'none';

    /**
     * @param array<string, mixed> $output
     * @param array<string, mixed> $errors
     */
    private function __construct(
        public string $status,
        public array $output = [],
        public array $errors = [],
        public ?string $forwardTo = null,
    ) {
    }

    public static function success(array $output = []): self
    {
        return new self(self::SUCCESS, $output);
    }

    public static function created(array $output = []): self
    {
        return new self(self::CREATED, $output);
    }

    public static function notFound(string $message = ''): self
    {
        return new self(self::NOT_FOUND, [], $message === '' ? [] : ['message' => $message]);
    }

    public static function notValid(array $errors): self
    {
        return new self(self::NOT_VALID, [], $errors);
    }

    public static function forbidden(string $message = ''): self
    {
        return new self(self::FORBIDDEN, [], $message === '' ? [] : ['message' => $message]);
    }

    /** "Already responded, skip rendering" (file streamed, redirect sent). */
    public static function none(): self
    {
        return new self(self::NONE);
    }

    /** Custom module-defined status. */
    public static function of(string $status, array $output = [], array $errors = []): self
    {
        if (trim($status) === '') {
            throw new \InvalidArgumentException('Payload status must not be empty.');
        }
        return new self($status, $output, $errors);
    }

    /** Xadr-style internal forwarding to another action. */
    public function forward(string $actionClass): self
    {
        return new self($this->status, $this->output, $this->errors, $actionClass);
    }

    public function is(string $status): bool
    {
        return $this->status === $status;
    }
}
