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

namespace Xmf\Object;

use Xmf\Enum\DataType;
use Xmf\Enum\ObjectStatus;

/**
 * Defines the 6 common fields every content entity needs:
 * uid, title, status, date_created, date_updated, weight.
 *
 * Provides initCommonVar() as a concrete helper that registers
 * individual common fields using the DataType enum, allowing
 * entities to pick which common fields they need.
 *
 * @tier     core
 * @source   SmartObject
 * @requires PHP 8.4+
 */
trait CommonFieldsTrait
{
    abstract protected function initCommonFields(): void;

    /**
     * Register a single common field by name.
     *
     * Usage in entity constructor:
     *   $this->initCommonVar('uid');
     *   $this->initCommonVar('title');
     *   $this->initCommonVar('status');
     */
    protected function initCommonVar(string $field): void
    {
        match ($field) {
            'uid'          => $this->initVar('uid', DataType::Integer->value, 0),
            'title'        => $this->initVar('title', DataType::TxtBox->value, '', true, 255),
            'status'       => $this->initVar('status', DataType::Integer->value, ObjectStatus::Draft->value),
            'date_created' => $this->initVar('date_created', DataType::MediumTime->value, 0),
            'date_updated' => $this->initVar('date_updated', DataType::MediumTime->value, 0),
            'weight'       => $this->initVar('weight', DataType::Integer->value, 0),
            default        => throw new \InvalidArgumentException("Unknown common field: {$field}"),
        };
    }
}
