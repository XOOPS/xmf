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

namespace Xmf\Presentation\Widget;

use Xmf\Presentation\Widget\Attribute\Prop;

/** @tier extended */
final readonly class PropSchema
{
    /** @param array<string, PropDefinition> $props keyed by property name */
    public function __construct(
        private array $props = [],
    ) {
    }

    /**
     * Merge defaults with overrides, cast types, return resolved props.
     * Schema-defined keys are validated and cast. Unknown keys in $overrides
     * are preserved as-is (needed for data-carrying props like columns/rows).
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public function resolve(array $overrides): array
    {
        $result = [];

        // Apply schema defaults + overrides with type casting
        foreach ($this->props as $name => $def) {
            $value = $overrides[$name] ?? $def->default;
            $result[$name] = $this->castValue($value, $def->type);
            if ($def->type === 'select' && is_string($result[$name])) {
                $result[$name] = $def->optionValue($result[$name]);
            }
        }

        // Preserve unknown keys (passthrough) — widgets may need data
        // props that aren't in the schema (e.g., TableWidget columns/rows)
        foreach ($overrides as $key => $value) {
            if (!isset($this->props[$key])) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Validate props against constraints. Returns list of error strings.
     *
     * @param array<string, mixed> $props
     * @return list<string>
     */
    public function validate(array $props): array
    {
        $errors = [];
        foreach ($this->props as $name => $def) {
            $value = $props[$name] ?? $def->default;

            // Skip null values (not required by schema)
            if ($value === null) {
                continue;
            }

            // Type mismatch check
            $typeValid = match ($def->type) {
                'int' => is_int($value) || is_numeric($value),
                'bool' => is_bool($value),
                'string', 'text' => is_string($value) || is_scalar($value),
                'select' => is_string($value) || is_scalar($value),
                default => true,
            };
            if (!$typeValid) {
                $errors[] = "'{$name}' must be of type {$def->type}";
                continue; // Skip constraint checks on type-mismatched values
            }

            // Check int min/max (cast numeric strings for comparison)
            if ($def->type === 'int' && is_numeric($value)) {
                $intValue = (int) $value;
                if ($def->min !== null && $intValue < $def->min) {
                    $errors[] = "'{$name}' must be >= {$def->min}";
                }
                if ($def->max !== null && $intValue > $def->max) {
                    $errors[] = "'{$name}' must be <= {$def->max}";
                }
            }
            // Check string minLength/maxLength
            if (($def->type === 'string' || $def->type === 'text') && is_string($value)) {
                if ($def->minLength !== null && mb_strlen($value) < $def->minLength) {
                    $errors[] = "'{$name}' must be at least {$def->minLength} characters";
                }
                if ($def->maxLength !== null && mb_strlen($value) > $def->maxLength) {
                    $errors[] = "'{$name}' must be at most {$def->maxLength} characters";
                }
            }
            // Check select options
            if ($def->type === 'select' && $def->options !== []) {
                $values = array_column($def->optionChoices(), 'value');
                if (!in_array(self::strVal($value), $values, true)) {
                    $opts = implode(', ', $values);
                    $errors[] = "'{$name}' must be one of: {$opts}";
                }
            }
        }
        return $errors;
    }

    /**
     * Build PropSchema from a PHP class's #[Prop] attributes.
     *
     * @param class-string $className
     */
    public static function fromClass(string $className): self
    {
        $ref = new \ReflectionClass($className);
        $props = [];
        foreach ($ref->getProperties() as $property) {
            $attrs = $property->getAttributes(Prop::class);
            if ($attrs === []) {
                continue;
            }
            $attr = $attrs[0]->newInstance();
            $props[$property->getName()] = new PropDefinition(
                name: $property->getName(),
                type: $attr->type,
                default: $attr->default,
                label: $attr->label,
                description: $attr->description,
                min: $attr->min,
                max: $attr->max,
                minLength: $attr->minLength,
                maxLength: $attr->maxLength,
                options: $attr->options,
                choices: $attr->choices,
            );
        }
        return new self($props);
    }

    /**
     * Build PropSchema from a JSON manifest's "props" section.
     *
     * @param array<string, array<string, mixed>> $propsSection
     */
    public static function fromManifest(array $propsSection): self
    {
        $props = [];
        foreach ($propsSection as $name => $def) {
            /** @var array<string, mixed> $def */
            $props[$name] = new PropDefinition(
                name: $name,
                type: self::strVal($def['type'] ?? 'string'),
                default: $def['default'] ?? null,
                label: self::strVal($def['label'] ?? ''),
                description: self::strVal($def['description'] ?? ''),
                min: isset($def['min']) ? self::intVal($def['min']) : null,
                max: isset($def['max']) ? self::intVal($def['max']) : null,
                minLength: isset($def['minLength']) ? self::intVal($def['minLength']) : null,
                maxLength: isset($def['maxLength']) ? self::intVal($def['maxLength']) : null,
                options: self::optionsVal($def['options'] ?? []),
                choices: self::strVal($def['choices'] ?? '') ?: null,
            );
        }
        return new self($props);
    }

    /**
     * Export as JSON-serializable array.
     *
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array
    {
        $result = [];
        foreach ($this->props as $name => $def) {
            $entry = ['type' => $def->type, 'default' => $def->default, 'label' => $def->label];
            if ($def->description !== '') {
                $entry['description'] = $def->description;
            }
            if ($def->min !== null) {
                $entry['min'] = $def->min;
            }
            if ($def->max !== null) {
                $entry['max'] = $def->max;
            }
            if ($def->minLength !== null) {
                $entry['minLength'] = $def->minLength;
            }
            if ($def->maxLength !== null) {
                $entry['maxLength'] = $def->maxLength;
            }
            if ($def->options !== []) {
                $entry['options'] = $def->options;
            }
            if ($def->choices !== null) {
                // The name of the class is nobody's business outside: see WidgetRegistry::choiceProvider().
                $entry['hasChoices'] = true;
            }
            $result[$name] = $entry;
        }
        return $result;
    }

    /**
     * Generate admin form field definitions suitable for XoopsFormBridge.
     *
     * @return list<array{name: string, type: string, label: string, value: mixed, options?: array<int|string, string>}>
     */
    public function toFormFields(): array
    {
        $fields = [];
        foreach ($this->props as $name => $def) {
            $field = [
                'name'  => $name,
                'type'  => $def->type,
                'label' => $def->label !== '' ? $def->label : $name,
                'value' => $def->default,
            ];
            if ($def->options !== []) {
                $field['options'] = array_column($def->optionChoices(), 'label', 'value');
            }
            $fields[] = $field;
        }
        return $fields;
    }

    /** @return array<string, PropDefinition> */
    public function definitions(): array
    {
        return $this->props;
    }

    public function has(string $name): bool
    {
        return isset($this->props[$name]);
    }

    private function castValue(mixed $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }
        return match ($type) {
            'int'                      => self::intVal($value),
            'bool'                     => (bool) $value,
            'string', 'text', 'select' => self::strVal($value),
            default                    => $value,
        };
    }

    private static function strVal(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }

    private static function intVal(mixed $value): int
    {
        return is_scalar($value) ? (int) $value : 0;
    }

    /** @return array<int|string, string> */
    private static function optionsVal(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        return array_map(
            static fn(mixed $item): string => is_scalar($item) || $item instanceof \Stringable
                ? (string) $item
                : '',
            $value,
        );
    }
}
