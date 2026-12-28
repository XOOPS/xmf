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

namespace Xmf\Form;

/**
 * Contract for form field definitions.
 *
 * Each field knows its name, label, type, validation rules, and
 * how to convert between form input and entity values. Fields are
 * template-agnostic — rendering is delegated to FormRenderer.
 */
interface FieldInterface
{
    /**
     * Field name (matches entity property / form input name).
     */
    public function getName(): string;

    /**
     * Human-readable label.
     */
    public function getLabel(): string;

    /**
     * Field type identifier (e.g., 'text', 'textarea', 'select').
     */
    public function getType(): string;

    /**
     * Whether this field is required.
     */
    public function isRequired(): bool;

    /**
     * Default value for new entities.
     */
    public function getDefault(): mixed;

    /**
     * Convert to a plain array for template rendering.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
