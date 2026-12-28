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

namespace Xmf\Reflection;

use Xmf\Attribute\Field;

/** @tier extended  @source SmartObject  @requires PHP 8.4+ */
class FieldDefinitionReader
{
    /**
     * Read field definitions from XoopsObject vars array (legacy).
     *
     * @return array<string, array{value: mixed, data_type: int, maxlength: int, options: array}>
     */
    public function readFromObject(\XoopsObject $object): array
    {
        $result = [];
        foreach ($object->getVars() as $key => $meta) {
            $result[$key] = [
                'value' => $meta['value'],
                'data_type' => $meta['data_type'],
                'maxlength' => $meta['maxlength'],
                'options' => $meta['options'],
            ];
        }
        return $result;
    }

    /**
     * @return array<string, int>
     */
    public function getFieldTypes(\XoopsObject $object): array
    {
        $types = [];
        foreach ($object->getVars() as $key => $meta) {
            $types[$key] = $meta['data_type'];
        }
        return $types;
    }

    /**
     * Read field definitions from #[Field] attributes on a class (modern).
     *
     * Returns metadata keyed by database column name, enabling
     * auto-generation of forms, tables, and validation rules.
     *
     * @param class-string $className
     * @return array<string, array{property: string, type: \Xmf\Enum\DataType, maxLength: int, required: bool, label: string}>
     */
    public function readFromAttributes(string $className): array
    {
        $ref = new \ReflectionClass($className);
        $fields = [];
        foreach ($ref->getProperties() as $prop) {
            $attrs = $prop->getAttributes(Field::class);
            if ($attrs !== []) {
                $field = $attrs[0]->newInstance();
                $column = $field->column !== '' ? $field->column : $prop->getName();
                $fields[$column] = [
                    'property'  => $prop->getName(),
                    'type'      => $field->type,
                    'maxLength' => $field->maxLength,
                    'required'  => $field->required,
                    'label'     => $field->label,
                ];
            }
        }
        return $fields;
    }
}
