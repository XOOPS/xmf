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

namespace Xmf\Validation\Event;

/**
 * Dispatched after validation finds at least one violation.
 *
 * Carries summary data only — not the full violation list.
 *
 * @tier     core
 */
final readonly class ValidationFailed
{
    /**
     * @param list<string> $fields The field names that were validated
     */
    public function __construct(
        public array $fields,
        public int $violationCount,
        public string $firstMessage,
    ) {
    }
}
