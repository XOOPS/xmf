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
 * Rich-text editor field.
 *
 * Similar to Textarea but type='editor', signaling renderers to use
 * a rich-text editor (WYSIWYG) rather than a plain text area.
 *
 * Usage:
 *   $field = new Editor('body', 'Content', rows: 15, required: true);
 */
final readonly class Editor implements FieldInterface
{
    public function __construct(
        private string $name,
        private string $label,
        private bool $required = false,
        private string $default = '',
        private int $rows = 10,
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
        return 'editor';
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

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => 'editor',
            'required' => $this->required,
            'default' => $this->default,
            'rows' => $this->rows,
        ];
    }
}
