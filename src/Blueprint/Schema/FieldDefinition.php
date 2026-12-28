<?php

declare(strict_types=1);

namespace Xmf\Blueprint\Schema;

use Xmf\Enum\DataType;

/**
 * FieldDefinition — typed, immutable specification for a single entity field.
 *
 * Created via static factory methods; fluent modifiers return new instances.
 * Converts to a raw array via toArray() for consumption by BlueprintDefinition.
 *
 * @tier blueprint
 */
final class FieldDefinition
{
    private function __construct(
        public readonly string $name,
        public readonly DataType $type,
        public readonly bool $required = false,
        public readonly int $maxLength = 0,
        public readonly mixed $default = null,
        public readonly string $label = '',
        public readonly ?string $enumClass = null,
    ) {}

    // =========================================================================
    // Factory Methods
    // =========================================================================

    public static function string(string $name, int $maxLength = 255): self
    {
        return new self(name: $name, type: DataType::TxtBox, maxLength: $maxLength);
    }

    public static function text(string $name): self
    {
        return new self(name: $name, type: DataType::TxtArea);
    }

    public static function integer(string $name): self
    {
        return new self(name: $name, type: DataType::Integer);
    }

    public static function float(string $name): self
    {
        return new self(name: $name, type: DataType::Float);
    }

    public static function decimal(string $name): self
    {
        return new self(name: $name, type: DataType::Decimal);
    }

    public static function money(string $name): self
    {
        return new self(name: $name, type: DataType::Money);
    }

    public static function email(string $name): self
    {
        return new self(name: $name, type: DataType::Email);
    }

    public static function url(string $name): self
    {
        return new self(name: $name, type: DataType::Url);
    }

    public static function datetime(string $name): self
    {
        return new self(name: $name, type: DataType::DateTime);
    }

    public static function date(string $name): self
    {
        return new self(name: $name, type: DataType::Date);
    }

    public static function timezone(string $name): self
    {
        return new self(name: $name, type: DataType::TimeZone);
    }

    public static function boolean(string $name): self
    {
        return new self(name: $name, type: DataType::Boolean, default: 0);
    }

    public static function enum(string $name, ?string $enumClass = null): self
    {
        return new self(name: $name, type: DataType::Enum, enumClass: $enumClass);
    }

    public static function json(string $name): self
    {
        return new self(name: $name, type: DataType::Json);
    }

    public static function image(string $name): self
    {
        return new self(name: $name, type: DataType::Image);
    }

    public static function file(string $name): self
    {
        return new self(name: $name, type: DataType::File);
    }

    /**
     * Create a field with an explicit DataType.
     */
    public static function of(string $name, DataType $type): self
    {
        return new self(name: $name, type: $type);
    }

    // =========================================================================
    // Fluent Modifiers — return new instances (immutable)
    // =========================================================================

    public function required(): self
    {
        return new self(
            name: $this->name,
            type: $this->type,
            required: true,
            maxLength: $this->maxLength,
            default: $this->default,
            label: $this->label,
            enumClass: $this->enumClass,
        );
    }

    public function optional(): self
    {
        return new self(
            name: $this->name,
            type: $this->type,
            required: false,
            maxLength: $this->maxLength,
            default: $this->default,
            label: $this->label,
            enumClass: $this->enumClass,
        );
    }

    public function maxLength(int $length): self
    {
        return new self(
            name: $this->name,
            type: $this->type,
            required: $this->required,
            maxLength: $length,
            default: $this->default,
            label: $this->label,
            enumClass: $this->enumClass,
        );
    }

    public function default(mixed $value): self
    {
        return new self(
            name: $this->name,
            type: $this->type,
            required: $this->required,
            maxLength: $this->maxLength,
            default: $value,
            label: $this->label,
            enumClass: $this->enumClass,
        );
    }

    public function label(string $label): self
    {
        return new self(
            name: $this->name,
            type: $this->type,
            required: $this->required,
            maxLength: $this->maxLength,
            default: $this->default,
            label: $label,
            enumClass: $this->enumClass,
        );
    }

    // =========================================================================
    // Output
    // =========================================================================

    /**
     * Convert to a raw array compatible with BlueprintDefinition::addEntity().
     *
     * The 'type' key carries a DataType enum case rather than a legacy string
     * such as 'TXTBOX'. The Blueprint generator reads DataType cases directly.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $arr = [
            'name'     => $this->name,
            'type'     => $this->type,
            'required' => $this->required,
        ];

        if ($this->maxLength > 0) {
            $arr['maxlength'] = $this->maxLength;
        }

        if ($this->default !== null) {
            $arr['default'] = $this->default;
        }

        if ($this->label !== '') {
            $arr['label'] = $this->label;
        }

        if ($this->enumClass !== null) {
            $arr['enum_class'] = $this->enumClass;
        }

        return $arr;
    }
}
