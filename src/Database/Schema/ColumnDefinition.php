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

namespace Xmf\Database\Schema;

/**
 * Fluent definition for a single database column.
 *
 * Used by Blueprint to collect column specifications before SQL generation.
 * Supports chaining: $blueprint->string('title', 191)->nullable()->default('');
 */
final class ColumnDefinition
{
    private bool $isNullable = false;
    private int|float|string|bool|null $defaultValue = null;
    private ?string $defaultExpr = null;
    private bool $isUnsigned = false;
    private bool $isAutoIncrement = false;
    private bool $isPrimary = false;
    private bool $hasDefault = false;

    public function __construct(
        private readonly string $name,
        private readonly string $type,
        private readonly ?int $length = null,
    ) {
    }

    // ---------------------------------------------------------------
    // Fluent setters
    // ---------------------------------------------------------------

    public function nullable(bool $nullable = true): self
    {
        $this->isNullable = $nullable;
        return $this;
    }

    public function default(int|float|string|bool|null $value): self
    {
        $this->defaultValue = $value;
        $this->defaultExpr = null;
        $this->hasDefault = true;
        return $this;
    }

    public function defaultExpression(string $expression): self
    {
        $this->defaultExpr = $expression;
        $this->defaultValue = null;
        $this->hasDefault = true;
        return $this;
    }

    public function unsigned(bool $unsigned = true): self
    {
        $this->isUnsigned = $unsigned;
        return $this;
    }

    public function autoIncrement(bool $autoIncrement = true): self
    {
        $this->isAutoIncrement = $autoIncrement;
        return $this;
    }

    public function primary(bool $primary = true): self
    {
        $this->isPrimary = $primary;
        return $this;
    }

    // ---------------------------------------------------------------
    // Getters
    // ---------------------------------------------------------------

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLength(): ?int
    {
        return $this->length;
    }

    public function isNullable(): bool
    {
        return $this->isNullable;
    }

    public function getDefault(): int|float|string|bool|null
    {
        return $this->defaultValue;
    }

    public function getDefaultExpression(): ?string
    {
        return $this->defaultExpr;
    }

    public function hasDefault(): bool
    {
        return $this->hasDefault;
    }

    public function isUnsigned(): bool
    {
        return $this->isUnsigned;
    }

    public function isAutoIncrement(): bool
    {
        return $this->isAutoIncrement;
    }

    public function isPrimary(): bool
    {
        return $this->isPrimary;
    }
}
