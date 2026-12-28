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

namespace Xmf\Validation;

/**
 * Contract for a single validation rule.
 *
 * Returns null if the value passes, or a ConstraintViolation on failure.
 * Rules are stateless — the same instance can validate multiple values.
 *
 * @tier     core
 */
interface RuleInterface
{
    /**
     * Validate a value for a given field.
     *
     * @param string $field The field name (used in violation messages)
     */
    public function validate(mixed $value, string $field): ?ConstraintViolation;
}
