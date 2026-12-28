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
 * Validates minimum string length using mb_strlen.
 *
 * Skips non-string values silently — use Required for presence checks.
 *
 * @tier     core
 */
final readonly class MinLength implements RuleInterface
{
    public function __construct(
        private int $min,
        private string $message = 'The %s field must be at least %d characters',
    ) {
    }

    public function validate(mixed $value, string $field): ?ConstraintViolation
    {
        if (!is_string($value)) {
            return null;
        }

        if (mb_strlen($value) < $this->min) {
            return new ConstraintViolation(
                field: $field,
                message: sprintf($this->message, $field, $this->min),
                rule: 'min_length',
                invalidValue: $value,
            );
        }

        return null;
    }
}
