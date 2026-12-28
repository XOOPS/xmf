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

namespace Xmf\Attribute;

use Xmf\Enum\DataType;

/**
 * Field attribute — declares metadata for entity properties.
 *
 * Applied to PHP 8.4 property-hook properties to provide column mapping,
 * data type, validation constraints, and form labels for introspection
 * by FieldDefinitionReader::readFromAttributes().
 *
 * @tier     core
 * @requires PHP 8.4+
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
readonly class Field
{
    public function __construct(
        public string $column = '',
        public DataType $type = DataType::TxtBox,
        public int $maxLength = 0,
        public bool $required = false,
        public string $label = '',
    ) {
    }
}
