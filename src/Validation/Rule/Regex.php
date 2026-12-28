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
 * Validates a string value against a PCRE pattern.
 *
 * Skips non-string values silently.
 *
 * @tier     core
 */
final readonly class Regex implements RuleInterface
{
    public function __construct(
        private string $pattern,
        private string $message = 'The %s field format is invalid',
    ) {
    }

    public function validate(mixed $value, string $field): ?ConstraintViolation
    {
        if (!is_string($value)) {
            return null;
        }

        if (preg_match($this->pattern, $value) !== 1) {
            return new ConstraintViolation(
                field: $field,
                message: sprintf($this->message, $field),
                rule: 'regex',
                invalidValue: $value,
            );
        }

        return null;
    }
}
