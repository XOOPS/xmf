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

namespace Xmf\Form\Field;

use Xmf\Form\FieldInterface;

/**
 * Hidden input field.
 *
 * Carries a value without user-visible UI. Label is always empty,
 * required is always false.
 *
 * Usage:
 *   $field = new Hidden('post_id', '42');
 */
final readonly class Hidden implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $value = '',
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return '';
    }

    public function getType(): string
    {
        return 'hidden';
    }

    public function isRequired(): bool
    {
        return false;
    }

    public function getDefault(): string
    {
        return $this->value;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => '',
            'type' => 'hidden',
            'required' => false,
            'default' => $this->value,
        ];
    }
}
