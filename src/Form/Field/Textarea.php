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
 * Multi-line text area field.
 *
 * Usage:
 *   $field = new Textarea('body', 'Content', rows: 10);
 */
final readonly class Textarea implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $label,
        private bool $required = false,
        private string $default = '',
        private int $rows = 5,
        private int $cols = 60,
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
        return 'textarea';
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): string
    {
        return $this->default;
    }

    public function getRows(): int
    {
        return $this->rows;
    }

    public function getCols(): int
    {
        return $this->cols;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'textarea',
            'required' => $this->required,
            'default' => $this->default,
            'rows' => $this->rows,
            'cols' => $this->cols,
        ];
    }
}
