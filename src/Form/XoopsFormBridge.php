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
 * Converts FormBuilder definitions to XoopsThemeForm.
 *
 * Bridge between XMF's template-agnostic forms and XOOPS's native
 * form system. Unlike FormBinder which also supports entity binding,
 * this class focuses on pure form-definition conversion and POST
 * data extraction.
 *
 * Usage:
 *   $xoopsForm = XoopsFormBridge::toXoopsForm($builder);
 *   echo $xoopsForm->render();
 *
 *   $data = XoopsFormBridge::extractFormData($_POST, $builder);
 */
final class XoopsFormBridge
{
    /**
     * Convert a FormBuilder to a XoopsThemeForm with a submit button.
     */
    public static function toXoopsForm(FormBuilder $builder): \XoopsThemeForm
    {
        $form = new \XoopsThemeForm(
            $builder->getTitle(),
            $builder->getName(),
            $builder->getAction(),
            $builder->getMethod(),
        );

        foreach ($builder->fields() as $field) {
            $element = self::createXoopsElement($field);
            if ($element !== null) {
                $form->addElement($element, $field->isRequired());
            }
        }

        $form->addElement(new \XoopsFormButton('', 'submit', 'Submit', 'submit'));

        return $form;
    }

    /**
     * Create the appropriate XoopsFormElement for a field definition.
     */
    private static function createXoopsElement(FieldInterface $field): ?\XoopsFormElement
    {
        $strDefault = is_scalar($field->getDefault()) ? (string) $field->getDefault() : '';

        return match ($field->getType()) {
            'text' => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                50,
                255,
                $strDefault,
            ),
            'textarea' => new \XoopsFormTextArea(
                $field->getLabel(),
                $field->getName(),
                $strDefault,
            ),
            'editor' => new \XoopsFormTextArea(
                $field->getLabel(),
                $field->getName(),
                $strDefault,
                $field instanceof Field\Editor ? $field->getRows() : 10,
            ),
            'select' => self::createSelect($field),
            'hidden' => new \XoopsFormHidden(
                $field->getName(),
                $strDefault,
            ),
            'password' => new \XoopsFormPassword(
                $field->getLabel(),
                $field->getName(),
                50,
                $field instanceof Field\Password ? $field->getMaxLength() : 255,
            ),
            'email' => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                50,
                255,
                $strDefault,
            ),
            'number' => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                20,
                20,
                $strDefault,
            ),
            'date' => new \XoopsFormText(
                $field->getLabel(),
                $field->getName(),
                20,
                20,
                $strDefault,
            ),
            'checkbox' => self::createCheckbox($field, $field->getDefault()),
            default => null,
        };
    }

    /**
     * Create a checkbox with the value 1. A box without a check sends nothing, see extractFormData().
     *
     * @internal for this class and FormBinder
     */
    public static function createCheckbox(FieldInterface $field, mixed $value): \XoopsFormCheckBox
    {
        $element = new \XoopsFormCheckBox($field->getLabel(), $field->getName(), $value ? 1 : null);
        $yes = defined('_YES') ? constant('_YES') : null;
        $element->addOption(1, is_string($yes) ? $yes : 'Yes');

        return $element;
    }

    /**
     * Create a XoopsFormSelect populated with options from a Select field.
     */
    private static function createSelect(FieldInterface $field): \XoopsFormSelect
    {
        $element = new \XoopsFormSelect(
            $field->getLabel(),
            $field->getName(),
            $field->getDefault(),
        );

        if ($field instanceof Field\Select) {
            foreach ($field->getOptions() as $value => $label) {
                $element->addOption((string) $value, $label);
            }
        }

        return $element;
    }

    /**
     * Extract POST data matching a form's fields, using defaults for missing keys.
     *
     * @param array<string, mixed> $postData
     * @return array<string, mixed>
     */
    public static function extractFormData(array $postData, FormBuilder $builder): array
    {
        $data = [];
        foreach ($builder->fields() as $field) {
            $name = $field->getName();
            // A box without a check sends nothing. Its default would check it again.
            $data[$name] = $postData[$name] ?? ($field->getType() === 'checkbox' ? 0 : $field->getDefault());
        }

        return $data;
    }
}
