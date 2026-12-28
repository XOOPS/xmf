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
 * Dropdown select field with key-value options.
 *
 * Usage:
 *   $field = new Select('status', 'Status', options: ['draft' => 'Draft', 'published' => 'Published']);
 */
final readonly class Select implements FieldInterface
{
    /**
     * @param array<int|string, string> $options Value => label pairs
     */
    public function __construct(
        private string $name,
        private string $label,
        private array $options = [],
        private bool $required = false,
        private string $default = '',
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
        return 'select';
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): string
    {
        return $this->default;
    }

    /**
     * @return array<int|string, string>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'select',
            'required' => $this->required,
            'default' => $this->default,
            'options' => $this->options,
        ];
    }
}
