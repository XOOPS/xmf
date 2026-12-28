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
 * Validates that a value is in an allowed list.
 *
 * Uses strict comparison by default.
 *
 * @tier     core
 */
final readonly class InList implements RuleInterface
{
    /**
     * @param list<string|int> $allowed
     */
    public function __construct(
        private array $allowed,
        private bool $strict = true,
        private string $message = 'The %s field must be one of: %s',
    ) {
    }

    public function validate(mixed $value, string $field): ?ConstraintViolation
    {
        if (!in_array($value, $this->allowed, $this->strict)) {
            return new ConstraintViolation(
                field: $field,
                message: sprintf(
                    $this->message,
                    $field,
                    implode(', ', array_map(static fn(string|int $v): string => (string) $v, $this->allowed)),
                ),
                rule: 'in_list',
                invalidValue: $value,
            );
        }

        return null;
    }
}
