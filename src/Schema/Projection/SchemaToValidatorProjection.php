<?php

declare(strict_types=1);

namespace Xmf\Schema\Projection;

use Xmf\Schema\FieldDefinition;
use Xmf\Schema\SchemaDefinition;

final class SchemaToValidatorProjection
{
    /** @return array<string, array<string, mixed>> */
    public function project(SchemaDefinition $schema): array
    {
        $rules = [];
        foreach ($schema->fields as $field) {
            if (!$field->access->apiWritable) {
                continue;
            }
            $rules[$field->name] = $this->rules($field);
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    private function rules(FieldDefinition $field): array
    {
        return array_filter([
            'type' => $field->type->value,
            'required' => $field->required,
            'nullable' => $field->nullable,
            'maximumLength' => $field->maximumLength,
        ], static fn(mixed $value): bool => $value !== null);
    }
}
