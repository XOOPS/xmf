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
 * Bridges FormBuilder to XoopsThemeForm for legacy rendering.
 *
 * Converts template-agnostic field definitions into XOOPS form elements
 * and populates field values from an entity (XoopsObject).
 *
 * Usage:
 *   $form = new FormBuilder('post_form', 'Edit Post', 'post.php');
 *   $form->add(new Text('title', 'Title', required: true));
 *
 *   // Convert to XoopsThemeForm with entity values
 *   $xoopsForm = FormBinder::toXoopsForm($form, $entity);
 *   echo $xoopsForm->render();
 *
 *   // Or extract submitted data back to an entity
 *   FormBinder::bindRequest($form, $entity, $_POST);
 */
final class FormBinder
{
    /**
     * Convert a FormBuilder to a XoopsThemeForm populated with entity values.
     *
     * @param string|null $titleOverride Optional title to use instead of the builder's default
     */
    public static function toXoopsForm(FormBuilder $builder, ?object $entity = null, ?string $titleOverride = null): \XoopsThemeForm
    {
        $form = new \XoopsThemeForm(
            $titleOverride ?? $builder->getTitle(),
            $builder->getName(),
            $builder->getAction(),
            $builder->getMethod(),
        );

        foreach ($builder->fields() as $field) {
            $value = self::resolveValue($field, $entity);
            $element = self::createXoopsElement($field, $value);
            $form->addElement($element, $field->isRequired());
        }

        return $form;
    }

    /**
     * Bind request data to an entity using the form's field definitions.
     *
     * @param array<string, mixed> $data Request data ($_POST or similar)
     */
    public static function bindRequest(FormBuilder $builder, object $entity, array $data): void
    {
        if (!method_exists($entity, 'setVar')) {
            return;
        }

        foreach ($builder->fields() as $field) {
            $name = $field->getName();
            if (!array_key_exists($name, $data)) {
                // Checkboxes are absent when unchecked
                if ($field->getType() === 'checkbox') {
                    $entity->setVar($name, 0);
                }
                continue;
            }

            $value = $data[$name];

            if ($field->getType() === 'checkbox') {
                $entity->setVar($name, $value ? 1 : 0);
            } elseif ($field->getType() === 'number') {
                $entity->setVar($name, is_numeric($value) ? $value + 0 : 0);
            } else {
                $entity->setVar($name, $value);
            }
        }
    }

    /**
     * Extract form field values from an entity as a flat array.
     *
     * @return array<string, mixed>
     */
    public static function extractValues(FormBuilder $builder, object $entity): array
    {
        $values = [];
        foreach ($builder->fields() as $field) {
            $values[$field->getName()] = self::resolveValue($field, $entity);
        }

        return $values;
    }

    /**
     * Resolve the display value for a field from an entity.
     */
    private static function resolveValue(FieldInterface $field, ?object $entity): mixed
    {
        if ($entity === null || !method_exists($entity, 'getVar')) {
            return $field->getDefault();
        }

        $value = $entity->getVar($field->getName());

        return $value ?? $field->getDefault();
    }

    /**
     * Create the appropriate XoopsFormElement for a field.
     */
    private static function createXoopsElement(FieldInterface $field, mixed $value): \XoopsFormElement
    {
        $strValue = is_scalar($value) ? (string) $value : '';

        return match ($field->getType()) {
            'textarea' => new \XoopsFormTextArea(
                $field->getLabel(),
                $field->getName(),
                $strValue,
            ),
            'select' => self::createSelectElement($field, $value),
            'number' => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                10,
                20,
                $strValue,
            ),
            'checkbox' => self::createCheckbox($field, $value),
            default => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                50,
                $field instanceof Field\Text ? $field->getMaxLength() : 255,
                $strValue,
            ),
        };
    }

    /**
     * Create a checkbox with the value 1. A box without a check sends nothing, see bindRequest().
     */
    private static function createCheckbox(FieldInterface $field, mixed $value): \XoopsFormCheckBox
    {
        $element = new \XoopsFormCheckBox($field->getLabel(), $field->getName(), $value ? 1 : null);
        $yes = defined('_YES') ? constant('_YES') : null;
        $element->addOption(1, is_string($yes) ? $yes : 'Yes');

        return $element;
    }

    /**
     * Create a XoopsFormSelect from a Select field.
     */
    private static function createSelectElement(FieldInterface $field, mixed $value): \XoopsFormSelect
    {
        $element = new \XoopsFormSelect(
            $field->getLabel(),
            $field->getName(),
            $value,
        );

        if ($field instanceof Field\Select) {
            foreach ($field->getOptions() as $optValue => $optLabel) {
                $element->addOption((string) $optValue, $optLabel);
            }
        }

        return $element;
    }
}
