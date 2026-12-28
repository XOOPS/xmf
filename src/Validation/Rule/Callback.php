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

namespace Xmf\Validation\Rule;

use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\RuleInterface;

/**
 * Wraps a user-provided callable for custom validation logic.
 *
 * The callable receives the value and must return true if valid.
 *
 * @tier     core
 */
final class Callback implements RuleInterface
{
    /** @var \Closure(mixed): bool */
    private \Closure $callback;

    /**
     * @param callable(mixed): bool $callback Returns true if valid
     */
    public function __construct(
        callable $callback,
        private readonly string $message = 'The %s field is invalid',
        private readonly string $ruleName = 'callback',
    ) {
        $this->callback = $callback(...);
    }

    public function validate(mixed $value, string $field): ?ConstraintViolation
    {
        if (!($this->callback)($value)) {
            return new ConstraintViolation(
                field: $field,
                message: sprintf($this->message, $field),
                rule: $this->ruleName,
                invalidValue: $value,
            );
        }

        return null;
    }
}
