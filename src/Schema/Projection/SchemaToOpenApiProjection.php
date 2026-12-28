<?php

declare(strict_types=1);

namespace Xmf\Schema\Projection;

use Xmf\Schema\FieldDefinition;
use Xmf\Schema\FieldType;
use Xmf\Schema\SchemaDefinition;

final class SchemaToOpenApiProjection
{
    /** @return array<string, mixed> */
    public function project(SchemaDefinition $schema, bool $forInput = false): array
    {
        $properties = [];
        $required = [];
        foreach ($schema->fields as $field) {
            $visible = $forInput ? $field->access->apiWritable : $field->access->apiReadable;
            if (!$visible || $field->access->sensitive) {
                continue;
            }
            $properties[$field->name] = $this->property($field, $forInput);
            if ($field->required) {
                $required[] = $field->name;
            }
        }

        $result = [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => $properties,
            'x-xoops-schema-version' => $schema->version->value,
        ];
        if ($required !== []) {
            $result['required'] = $required;
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private function property(FieldDefinition $field, bool $forInput): array
    {
        [$type, $format] = match ($field->type) {
            FieldType::Integer => ['integer', 'int64'],
            FieldType::Number => ['number', 'double'],
            FieldType::Boolean => ['boolean', null],
            FieldType::DateTime => ['string', 'date-time'],
            FieldType::Json => ['object', null],
            FieldType::Binary => ['string', 'binary'],
            default => ['string', null],
        };

        return array_filter([
            'type' => $field->nullable ? [$type, 'null'] : $type,
            'format' => $format,
            'maxLength' => $field->maximumLength,
            'readOnly' => !$forInput && !$field->access->apiWritable,
            'writeOnly' => $forInput && !$field->access->apiReadable,
        ], static fn(mixed $value): bool => $value !== null && $value !== false);
    }
}
