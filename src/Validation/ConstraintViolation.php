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
 * Immutable value object representing a single validation failure.
 *
 * @tier     core
 */
final readonly class ConstraintViolation implements \JsonSerializable
{
    public function __construct(
        public string $field,
        public string $message,
        public string $rule,
        public mixed $invalidValue = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'field' => $this->field,
            'message' => $this->message,
            'rule' => $this->rule,
            'invalidValue' => $this->invalidValue,
        ];
    }
}
