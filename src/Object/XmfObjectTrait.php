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

/**
 * Core trait applied to any XoopsObject to add XMF capabilities.
 * Provides typed getVar/setVar wrappers, DataType integration.
 *
 * @tier     core
 * @source   SmartObject
 * @requires PHP 8.1+
 */
trait XmfObjectTrait
{
    public function getTypedVar(string $key, \Xmf\Enum\DataType $type): mixed
    {
        $value = $this->getVar($key);

        return match ($type->phpType()) {
            'int' => (int) $value,
            'float' => (float) $value,
            'array' => is_array($value) ? $value : (is_string($value) && $value !== '' ? json_decode($value, true) ?? [] : []),
            'void' => null,
            default => (string) $value,
        };
    }

    public function isNew(): bool
    {
        return parent::isNew();
    }
}
