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

namespace Xmf\Validation;

use Xmf\Validation\Attribute\Validate;

/**
 * Reads #[Validate] attributes from an entity and runs rules.
 *
 * Works with any object that has properties annotated with #[Validate].
 * For XoopsObject entities, values are read via getVar().
 * For plain objects, values are read via property reflection.
 *
 * Usage:
 *   $result = AttributeValidator::validate($entity);
 *   if ($result->failed()) {
 *       foreach ($result->getViolations() as $v) {
 *           echo "{$v->field}: {$v->message}\n";
 *       }
 *   }
 *
 * @tier 1 (core — uses only Validation components + reflection)
 */
final class AttributeValidator
{
    /**
     * Validate an entity by reading #[Validate] attributes.
     *
     * For XoopsObject instances, uses getVar() to read field values.
     * For other objects, reads property values directly.
     */
    public static function validate(object $entity): ValidationResult
    {
        $violations = [];
        $ref = new \ReflectionClass($entity);

        foreach ($ref->getProperties() as $property) {
            $attributes = $property->getAttributes(Validate::class);
            if ($attributes === []) {
                continue;
            }

            $fieldName = $property->getName();
            $value = self::readValue($entity, $property, $fieldName);

            foreach ($attributes as $attr) {
                /** @var Validate $validate */
                $validate = $attr->newInstance();

                foreach ($validate->rules as $rule) {
                    $violation = $rule->validate($value, $fieldName);
                    if ($violation !== null) {
                        $violations[] = $violation;
                    }
                }
            }
        }

        return new ValidationResult($violations);
    }

    /**
     * Build a Validator instance pre-configured with rules from #[Validate] attributes.
     *
     * Useful when you need the Validator for event dispatch integration.
     *
     * @param class-string $className
     * @return array{Validator, list<string>} Validator instance and list of field names
     */
    public static function buildValidator(string $className, ?\Xmf\Event\EventBus $eventBus = null): array
    {
        $validator = new Validator($eventBus);
        $fields = [];
        $ref = new \ReflectionClass($className);

        foreach ($ref->getProperties() as $property) {
            $attributes = $property->getAttributes(Validate::class);
            if ($attributes === []) {
                continue;
            }

            $fieldName = $property->getName();
            $fields[] = $fieldName;

            foreach ($attributes as $attr) {
                /** @var Validate $validate */
                $validate = $attr->newInstance();
                $validator->addRules($fieldName, $validate->rules);
            }
        }

        return [$validator, $fields];
    }

    /**
     * Read a property value from an entity.
     *
     * XoopsObject: uses getVar() with the property name.
     * Plain object: reads the property value via reflection.
     */
    private static function readValue(object $entity, \ReflectionProperty $property, string $fieldName): mixed
    {
        // XoopsObject stores values in an internal vars array, accessed via getVar()
        if ($entity instanceof \XoopsObject) {
            return $entity->getVar($fieldName, 'n');
        }

        // For plain objects, read the property directly
        if ($property->isInitialized($entity)) {
            return $property->getValue($entity);
        }

        return null;
    }
}
