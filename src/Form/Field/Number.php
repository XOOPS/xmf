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
 * Numeric input field with optional min/max/step constraints.
 *
 * Usage:
 *   $field = new Number('weight', 'Display Order', min: 0, max: 999, default: 0);
 */
final readonly class Number implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $label,
        private bool $required = false,
        private int|float $default = 0,
        private int|float|null $min = null,
        private int|float|null $max = null,
        private int|float $step = 1,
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
        return 'number';
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): int|float
    {
        return $this->default;
    }

    public function getMin(): int|float|null
    {
        return $this->min;
    }

    public function getMax(): int|float|null
    {
        return $this->max;
    }

    public function getStep(): int|float
    {
        return $this->step;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'number',
            'required' => $this->required,
            'default' => $this->default,
            'min' => $this->min,
            'max' => $this->max,
            'step' => $this->step,
        ];
    }
}
