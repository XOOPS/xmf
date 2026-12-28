<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class FieldDefinition
{
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $nullable = false,
        public bool $required = false,
        public ?int $maximumLength = null,
        public mixed $default = null,
        public ?string $column = null,
        public AccessHint $access = new AccessHint(),
        public PresentationHint $presentation = new PresentationHint(),
    ) {
        self::assertIdentifier($name);
        if ($column !== null) {
            self::assertIdentifier($column);
        }
        if ($required && $nullable) {
            throw new \InvalidArgumentException("Field '{$name}' cannot be required and nullable.");
        }
        if ($maximumLength !== null && ($maximumLength < 1 || !in_array($type, [FieldType::String, FieldType::Text], true))) {
            throw new \InvalidArgumentException('Maximum length is valid only for string and text fields.');
        }
    }

    public function columnName(): string
    {
        return $this->column ?? $this->name;
    }

    private static function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $identifier) !== 1) {
            throw new \InvalidArgumentException("Invalid schema identifier '{$identifier}'.");
        }
    }
}
