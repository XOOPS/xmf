<?php

declare(strict_types=1);

/**
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.

 @category  XMF
 @package   Xmf\Blueprint
 @author    XOOPS Project
 @copyright 2001-2026 XOOPS Project (https://xoops.org)
 @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 @link      https://xoops.org
 */

namespace Xmf\Blueprint;

use Xmf\Enum\DataType;
use Xmf\Form\Field\Number;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FormBinder;
use Xmf\Form\FormBuilder;

/**
 * Builds a runtime XOOPS edit form from a blueprint entity definition.
 *
 * @category  XMF
 * @package   Xmf\Blueprint
 * @author    XOOPS Project
 * @copyright 2001-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class AutoAdminFormFactory
{
    /**
     * Build an entity edit form populated from the supplied object.
     *
     * @param BlueprintDefinition $definition Blueprint entity definition
     * @param string              $entityName Entity name
     * @param object $entity Entity exposing getVar(), normally XoopsObject
     * @param string              $pkField Primary-key field name
     * @param int                 $id Current entity identifier
     *
     * @return \XoopsThemeForm
     */
    public function build(
        BlueprintDefinition $definition,
        string $entityName,
        object $entity,
        string $pkField,
        int $id,
    ): \XoopsThemeForm {
        $entityLower = strtolower($entityName);
        $entityTitle = ucwords(str_replace('_', ' ', $entityName));
        $formTitle = ($id > 0 ? 'Edit ' : 'Create ') . $entityTitle;

        $builder = new FormBuilder(
            "{$entityLower}_form",
            $formTitle,
            "{$entityLower}.php",
        );
        foreach ($definition->getFields($entityName) as $index => $field) {
            if (0 === $index) {
                continue;
            }

            $name = $field['name'] ?? '';
            if (!is_string($name) || '' === $name) {
                continue;
            }

            $label = $field['label'] ?? '';
            if (!is_string($label) || '' === $label) {
                $label = ucwords(str_replace('_', ' ', $name));
            }

            $required = (bool) ($field['required'] ?? false);
            $default = $field['default'] ?? '';
            $type = $this->resolveDataType($field['type'] ?? null);

            if (in_array(
                $type,
                [DataType::TxtArea, DataType::Source, DataType::Other, DataType::Json],
                true,
            )) {
                $builder->add(new Textarea(
                    $name,
                    $label,
                    $required,
                    is_scalar($default) ? (string) $default : '',
                ));
                continue;
            }

            if (in_array(
                $type,
                [
                    DataType::Integer,
                    DataType::ShortTime,
                    DataType::MediumTime,
                    DataType::LongTime,
                    DataType::Float,
                    DataType::Decimal,
                    DataType::Money,
                    DataType::Boolean,
                ],
                true,
            )) {
                $builder->add(new Number(
                    $name,
                    $label,
                    $required,
                    is_numeric($default) ? $default + 0 : 0,
                ));
                continue;
            }

            $maxLength = isset($field['maxlength']) && is_numeric($field['maxlength'])
                ? max(1, (int) $field['maxlength'])
                : ($type === DataType::Date ? 10 : 255);

            $builder->add(new Text(
                $name,
                $label,
                $required,
                is_scalar($default) ? (string) $default : '',
                $maxLength,
            ));
        }

        $form = FormBinder::toXoopsForm($builder, $entity);
        $form->addElement(new \XoopsFormHidden('op', 'save'));
        $form->addElement(new \XoopsFormHidden($pkField, (string) $id));
        $submitLabel = defined('_SUBMIT') ? (string) constant('_SUBMIT') : 'Submit';
        $form->addElement(new \XoopsFormButton('', 'submit', $submitLabel, 'submit'));

        return $form;
    }

    /**
     * Resolve current enum values and legacy Blueprint type strings.
     *
     * @param mixed $rawType Raw field type
     *
     * @return DataType
     */
    private function resolveDataType(mixed $rawType): DataType
    {
        if ($rawType instanceof DataType) {
            return $rawType;
        }

        return match (strtoupper((string) $rawType)) {
            'TXTAREA' => DataType::TxtArea,
            'SOURCE' => DataType::Source,
            'OTHER' => DataType::Other,
            'INT' => DataType::Integer,
            'STIME' => DataType::ShortTime,
            'MTIME' => DataType::MediumTime,
            'LTIME' => DataType::LongTime,
            'FLOAT' => DataType::Float,
            'DECIMAL' => DataType::Decimal,
            'MONEY' => DataType::Money,
            'EMAIL' => DataType::Email,
            'URL' => DataType::Url,
            'JSON' => DataType::Json,
            'IMAGE' => DataType::Image,
            'FILE' => DataType::File,
            'ENUM' => DataType::Enum,
            'DATE' => DataType::Date,
            'BOOL', 'BOOLEAN' => DataType::Boolean,
            default => DataType::TxtBox,
        };
    }
}
