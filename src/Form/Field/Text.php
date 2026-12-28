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
 * Single-line text input field.
 *
 * Usage:
 *   $field = new Text('title', 'Post Title', required: true, maxLength: 255);
 */
final readonly class Text implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $label,
        private bool $required = false,
        private string $default = '',
        private int $maxLength = 255,
        private string $placeholder = '',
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
        return 'text';
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): string
    {
        return $this->default;
    }

    public function getMaxLength(): int
    {
        return $this->maxLength;
    }

    public function getPlaceholder(): string
    {
        return $this->placeholder;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'text',
            'required' => $this->required,
            'default' => $this->default,
            'maxLength' => $this->maxLength,
            'placeholder' => $this->placeholder,
        ];
    }
}
