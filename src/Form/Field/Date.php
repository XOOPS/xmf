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
 * Date input field.
 *
 * Stores and returns Unix timestamps (int). Renderers should convert
 * the timestamp to an appropriate date format for display.
 *
 * Usage:
 *   $field = new Date('publish_date', 'Publish Date', default: time());
 */
final readonly class Date implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $label,
        private bool $required = false,
        private int $default = 0,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getType(): string
    {
        return 'date';
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): int
    {
        return $this->default;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'date',
            'required' => $this->required,
            'default' => $this->default,
        ];
    }
}
