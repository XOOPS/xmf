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

namespace Xmf\ImportExport;

use Xmf\Validation\ValidationResult;

/**
 * Represents a single failed row during import.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class RowError implements \JsonSerializable
{
    /**
     * @param array<string, mixed> $sourceData
     */
    public function __construct(
        public int $rowIndex,
        public ValidationResult $validationResult,
        public array $sourceData = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'rowIndex' => $this->rowIndex,
            'errors' => $this->validationResult->jsonSerialize(),
            'sourceData' => $this->sourceData,
        ];
    }
}
