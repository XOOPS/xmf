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

namespace Xmf\Presentation;

/** @tier extended  @source SmartObject  @requires PHP 8.1+ */
class SmartForm extends \XoopsThemeForm
{
    private \XoopsObject $object;

    public function __construct(\XoopsObject $object, string $action = '')
    {
        $this->object = $object;
        $title = $object->isNew() ? 'Add' : 'Edit';
        parent::__construct($title, 'xmf_form', $action, 'POST');
    }

    /**
     * @param array<string, array{type: string, caption: string, required?: bool, options?: array<int|string, string>}> $fieldDefs
     */
    public function addFieldsFromDefinition(array $fieldDefs): void
    {
        foreach ($fieldDefs as $name => $def) {
            $caption = $def['caption'] ?? $name;
            $value = $this->object->getVar($name) ?? '';
            $required = $def['required'] ?? false;

            $element = match ($def['type'] ?? 'text') {
                'textarea' => new \XoopsFormTextArea($caption, $name, (string) $value),
                'select' => $this->buildSelect($caption, $name, $value, $def['options'] ?? []),
                'hidden' => new \XoopsFormHidden($name, $value),
                default => new \XoopsFormText($caption, $name, 50, 255, (string) $value),
            };

            $this->addElement($element, $required);
        }
    }

    /**
     * @param array<int|string, string> $options
     */
    private function buildSelect(string $caption, string $name, mixed $value, array $options): \XoopsFormSelect
    {
        $element = new \XoopsFormSelect($caption, $name, $value);
        foreach ($options as $optValue => $optName) {
            $element->addOption((string) $optValue, $optName);
        }
        return $element;
    }
}
