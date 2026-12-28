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

namespace Xmf\Blueprint;

use Xmf\Convention\NamingConvention;
use Xmf\Enum\DataType;

/**
 * Generates admin CRUD page and Smarty templates from a BlueprintDefinition.
 *
 * Produces the admin PHP controller and listing/form templates that follow
 * XMF conventions (ResourceController, FormBuilder, Smarty .tpl files).
 *
 * Usage:
 *   $gen = new AdminGenerator(new TemplateEngine());
 *   $adminPage = $gen->generateAdminPage($definition, 'post', $naming);
 *   $listTpl = $gen->generateListTemplate($definition, 'post', $naming);
 *
 * @tier 2 (extended — uses NamingConvention)
 */
final class AdminGenerator
{
    public function __construct(
        private readonly TemplateEngine $engine,
    ) {
    }

    /**
     * Generate admin CRUD page (PHP controller).
     *
     * @return string PHP source code
     */
    public function generateAdminPage(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $className = $naming->className($entityName);
        $namespace = $naming->namespace;
        $moduleDirname = $definition->moduleDirname;
        $moduleUpper = strtoupper($moduleDirname);
        $entityLower = strtolower($entityName);
        $entityUpper = strtoupper($entityName);

        $fields = $definition->getFields($entityName);
        $primaryKey = $this->extractPrimaryKey($fields, $entityLower);

        // Build form field registration lines
        $formFieldLines = $this->buildFormFieldLines($fields);

        // Build setVar lines for save
        $setVarLines = $this->buildSetVarLines($fields);

        // Build template column assignments
        $templateColumns = $this->buildTemplateColumns($fields);

        $template = EntityStyle::Attribute === $definition->getEntityStyle($entityName)
            ? $this->adminPageRepositoryTemplate()
            : $this->adminPageTemplate();

        return $this->engine->render(
            $template,
            [
                'moduleDirname' => $moduleDirname,
                'moduleUpper' => $moduleUpper,
                'namespace' => $namespace,
                'className' => $className,
                'entityLower' => $entityLower,
                'entityUpper' => $entityUpper,
                'primaryKey' => $primaryKey,
                'formFieldLines' => $formFieldLines,
                'setVarLines' => $setVarLines,
                'templateColumns' => $templateColumns,
            ],
        );
    }

    /**
     * Generate Smarty list template.
     *
     * @return string Smarty template source
     */
    public function generateListTemplate(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $fields = $definition->getFields($entityName);
        $moduleDirname = $definition->moduleDirname;
        $moduleUpper = strtoupper($moduleDirname);
        $entityLower = strtolower($entityName);
        $entityUpper = strtoupper($entityName);
        $primaryKey = $this->extractPrimaryKey($fields, $entityLower);

        // Build table header columns (skip primary key and text areas)
        $headerCols = '';
        $dataCols = '';
        foreach ($fields as $i => $field) {
            if ($i === 0) {
                continue; // Skip primary key in listing
            }
            $name = $this->fieldStr($field, 'name');
            $type = $this->resolveDataType($field['type'] ?? null);
            if (in_array($type, [DataType::TxtArea, DataType::Source, DataType::Other], true)) {
                continue; // Skip large text / source-code / catch-all fields
            }
            $label = ucfirst(str_replace('_', ' ', $name));
            $headerCols .= "        <th>{$label}</th>\n";
            $dataCols .= "        <td><{" . '$item.' . $name . "}></td>\n";
        }

        return $this->engine->render(
            $this->listTemplate(),
            [
                'moduleDirname' => $moduleDirname,
                'moduleUpper' => $moduleUpper,
                'entityLower' => $entityLower,
                'entityUpper' => $entityUpper,
                'primaryKey' => $primaryKey,
                'headerCols' => $headerCols,
                'dataCols' => $dataCols,
            ],
        );
    }

    /**
     * Generate admin menu entry for this entity.
     *
     * @return string PHP array entry source
     */
    public function generateMenuEntry(
        BlueprintDefinition $definition,
        string $entityName,
    ): string {
        $moduleUpper = strtoupper($definition->moduleDirname);
        $entityUpper = strtoupper($entityName);
        $entityLower = strtolower($entityName);

        return <<<PHP
\$adminmenu[] = [
    'title' => _MI_{$moduleUpper}_ADMIN_{$entityUpper}S,
    'link'  => 'admin/{$entityLower}.php',
    'icon'  => \$pathIcon32 . '/content.png',
];
PHP;
    }

    /**
     * Generate language constants for the entity.
     *
     * @return string PHP define() statements
     */
    public function generateLanguageConstants(
        BlueprintDefinition $definition,
        string $entityName,
        ?NamingConvention $naming = null,
    ): string {
        $naming ??= new NamingConvention($definition->moduleDirname);
        $moduleUpper = strtoupper($definition->moduleDirname);
        $entityUpper = strtoupper($entityName);
        $entityTitle = $naming->className($entityName);

        $lines = [];
        $lines[] = "// {$entityTitle} management";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_LIST', '{$entityTitle} List');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_ADD', 'Add {$entityTitle}');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_EDIT', 'Edit {$entityTitle}');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_DELETE', 'Delete {$entityTitle}');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_SAVED', '{$entityTitle} saved successfully.');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_DELETED', '{$entityTitle} deleted successfully.');";
        $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_CONFIRM_DELETE', 'Are you sure you want to delete this {$entityTitle}?');";

        $fields = $definition->getFields($entityName);
        foreach ($fields as $field) {
            $name = $this->fieldStr($field, 'name');
            $nameUpper = strtoupper($name);
            $label = ucfirst(str_replace('_', ' ', $name));
            $lines[] = "define('_AM_{$moduleUpper}_{$entityUpper}_{$nameUpper}', '{$label}');";
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Resolve a field 'type' value to a DataType enum case.
     *
     * Accepts either a DataType enum case (from FieldDefinition::toArray()) or a
     * legacy uppercase string ('TXTBOX', 'TXTAREA', 'INT', …) for backwards
     * compatibility with hand-written BlueprintDefinition arrays.
     */
    private function resolveDataType(mixed $rawType): DataType
    {
        if ($rawType instanceof DataType) {
            return $rawType;
        }

        // Legacy string fallback — keep old modules working without changes
        return match (strtoupper((string) $rawType)) {
            'TXTAREA'           => DataType::TxtArea,
            'SOURCE'            => DataType::Source,
            'OTHER'             => DataType::Other,
            'INT'               => DataType::Integer,
            'STIME'             => DataType::ShortTime,
            'MTIME'             => DataType::MediumTime,
            'LTIME'             => DataType::LongTime,
            'FLOAT'             => DataType::Float,
            'DECIMAL'           => DataType::Decimal,
            'MONEY'             => DataType::Money,
            'EMAIL'             => DataType::Email,
            'URL'               => DataType::Url,
            'JSON'              => DataType::Json,
            'IMAGE'             => DataType::Image,
            'FILE'              => DataType::File,
            'ENUM'              => DataType::Enum,
            'DATE'              => DataType::Date,
            'BOOL', 'BOOLEAN'   => DataType::Boolean,
            default             => DataType::TxtBox,
        };
    }

    /**
     * Extract primary key from fields.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function extractPrimaryKey(array $fields, string $fallbackPrefix): string
    {
        if (count($fields) > 0 && isset($fields[0]['name']) && is_string($fields[0]['name'])) {
            return $fields[0]['name'];
        }

        return $fallbackPrefix . '_id';
    }

    /**
     * Extract a string value from a field definition array.
     *
     * @param array<string, mixed> $field
     */
    private function fieldStr(array $field, string $key, string $default = ''): string
    {
        $value = $field[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Build FormBuilder field lines.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function buildFormFieldLines(array $fields): string
    {
        $lines = [];
        foreach ($fields as $i => $field) {
            if ($i === 0) {
                continue; // Skip primary key
            }
            $name      = $this->fieldStr($field, 'name');
            $type      = $this->resolveDataType($field['type'] ?? null);
            $label     = ucfirst(str_replace('_', ' ', $name));
            $required  = !empty($field['required']) ? 'true' : 'false';
            $maxlength = isset($field['maxlength']) && is_numeric($field['maxlength']) ? (int) $field['maxlength'] : 255;

            $lines[] = match (true) {
                in_array($type, [DataType::TxtArea, DataType::Source, DataType::Other], true)
                    => "    ->addTextArea('{$name}', '{$label}', {$required})",
                in_array($type, [DataType::Integer, DataType::ShortTime, DataType::MediumTime, DataType::LongTime, DataType::Boolean], true)
                    => "    ->addNumber('{$name}', '{$label}')",
                in_array($type, [DataType::Float, DataType::Decimal, DataType::Money], true)
                    => "    ->addDecimal('{$name}', '{$label}')",
                $type === DataType::Email
                    => "    ->addEmail('{$name}', '{$label}', {$required})",
                $type === DataType::Url
                    => "    ->addUrl('{$name}', '{$label}', {$required})",
                $type === DataType::Date
                    => "    ->addDate('{$name}', '{$label}', {$required})",
                in_array($type, [DataType::DateTime, DataType::MediumTime, DataType::LongTime], true)
                    => "    ->addDateTime('{$name}', '{$label}', {$required})",
                $type === DataType::Image
                    => "    ->addImage('{$name}', '{$label}')",
                $type === DataType::File
                    => "    ->addFile('{$name}', '{$label}')",
                default
                    => "    ->addText('{$name}', '{$label}', {$required}, {$maxlength})",
            };
        }

        return implode("\n", $lines);
    }

    /**
     * Build setVar lines for save operation.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function buildSetVarLines(array $fields): string
    {
        $lines = [];
        foreach ($fields as $i => $field) {
            if ($i === 0) {
                continue; // Skip primary key
            }
            $name = $this->fieldStr($field, 'name');
            $type = $this->resolveDataType($field['type'] ?? null);

            $isInt   = in_array($type, [DataType::Integer, DataType::ShortTime, DataType::MediumTime, DataType::LongTime, DataType::Boolean], true);
            $isFloat = in_array($type, [DataType::Float, DataType::Decimal, DataType::Money], true);

            $requestMethod = match (true) {
                $isInt   => 'getInt',
                $isFloat => 'getFloat',
                default  => 'getString',
            };

            $default = match (true) {
                $isInt || $isFloat => '0',
                default            => "''",
            };

            $lines[] = "    \$entity->setVar('{$name}', \\Xmf\\Request::{$requestMethod}('{$name}', {$default}));";
        }

        return implode("\n", $lines);
    }

    /**
     * Build template column assignments.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function buildTemplateColumns(array $fields): string
    {
        $lines = [];
        foreach ($fields as $field) {
            $name = $this->fieldStr($field, 'name');
            $lines[] = "        '{$name}' => \$entity->getVar('{$name}'),";
        }

        return implode("\n", $lines);
    }

    /**
     * Admin CRUD controller for an attribute entity, driven by an EntityRepository.
     *
     * Same page as adminPageTemplate() but against the repository API:
     * findAll()/find()/save()/delete() instead of getObjects()/get()/create()/insert().
     */
    private function adminPageRepositoryTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/mainfile.php';
require_once XOOPS_ROOT_PATH . '/include/cp_header.php';
require_once dirname(__DIR__, 3) . '/class/xoopsformloader.php';
require_once dirname(__DIR__) . '/autoload.php';

xoops_cp_header();

$moduleDirName = basename(dirname(__DIR__));
xoops_loadLanguage('admin', $moduleDirName);
xoops_loadLanguage('modinfo', $moduleDirName);

use Xmf\Module\Admin as ModuleAdmin;
use Xmf\Request;

$adminObject = ModuleAdmin::getInstance();
$adminObject->displayNavigation('{{entityLower}}.php');

$db = \XoopsDatabaseFactory::getDatabaseConnection();
$repository = new \{{namespace}}\{{className}}Repository($db);

$op = Request::getString('op', 'list');

switch ($op) {
    case 'list':
        $objects = $repository->findAll();
        $items = [];
        foreach ($objects as $entity) {
            $items[] = [
{{templateColumns}}
            ];
        }
        $GLOBALS['xoopsTpl']->assign('items', $items);
        $GLOBALS['xoopsTpl']->assign('token', $GLOBALS['xoopsSecurity']->createToken());
        $GLOBALS['xoopsTpl']->display('db:{{moduleDirname}}_admin_{{entityLower}}s.tpl');
        break;

    case 'edit':
        $id = Request::getInt('{{primaryKey}}', 0);
        $entity = ($id > 0) ? $repository->find($id) : new \{{namespace}}\{{className}}();
        // Build and display form
        break;

    case 'save':
        // Both state-changing branches must be POST + token: a GET delete link is
        // followable by any page the admin visits while logged in.
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('{{entityLower}}.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            break;
        }

        $id = Request::getInt('{{primaryKey}}', 0);
        $entity = ($id > 0) ? $repository->find($id) : new \{{namespace}}\{{className}}();
        if (null === $entity) {
            break;
        }

{{setVarLines}}
        $repository->save($entity);
        redirect_header('{{entityLower}}.php', 2, _AM_{{moduleUpper}}_{{entityUpper}}_SAVED);
        break;

    case 'delete':
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('{{entityLower}}.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            break;
        }

        $id = Request::getInt('{{primaryKey}}', 0);
        if ($id > 0 && $repository->delete($id)) {
            redirect_header('{{entityLower}}.php', 2, _AM_{{moduleUpper}}_{{entityUpper}}_DELETED);
        }
        break;
}

xoops_cp_footer();
TPL;
    }

    private function adminPageTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/mainfile.php';
require_once XOOPS_ROOT_PATH . '/include/cp_header.php';
require_once dirname(__DIR__, 3) . '/class/xoopsformloader.php';
require_once dirname(__DIR__) . '/autoload.php';

xoops_cp_header();

$moduleDirName = basename(dirname(__DIR__));
xoops_loadLanguage('admin', $moduleDirName);
xoops_loadLanguage('modinfo', $moduleDirName);

use Xmf\Module\Admin as ModuleAdmin;
use Xmf\Request;

$adminObject = ModuleAdmin::getInstance();
$adminObject->displayNavigation('{{entityLower}}.php');

$db = \XoopsDatabaseFactory::getDatabaseConnection();
$handler = new \{{namespace}}\{{className}}Handler($db);

$op = Request::getString('op', 'list');

switch ($op) {
    case 'list':
        $objects = $handler->getObjects();
        $items = [];
        foreach ($objects as $entity) {
            $items[] = [
{{templateColumns}}
            ];
        }
        $GLOBALS['xoopsTpl']->assign('items', $items);
        $GLOBALS['xoopsTpl']->assign('token', $GLOBALS['xoopsSecurity']->createToken());
        $GLOBALS['xoopsTpl']->display('db:{{moduleDirname}}_admin_{{entityLower}}s.tpl');
        break;

    case 'edit':
        $id = Request::getInt('{{primaryKey}}', 0);
        $entity = ($id > 0) ? $handler->get($id) : $handler->create();
        // Build and display form
        break;

    case 'save':
        $id = Request::getInt('{{primaryKey}}', 0);
        $entity = ($id > 0) ? $handler->get($id) : $handler->create();
{{setVarLines}}
        if ($handler->insert($entity)) {
            redirect_header('{{entityLower}}.php', 2, _AM_{{moduleUpper}}_{{entityUpper}}_SAVED);
        }
        break;

    case 'delete':
        $id = Request::getInt('{{primaryKey}}', 0);
        $entity = $handler->get($id);
        if ($entity && $handler->delete($entity)) {
            redirect_header('{{entityLower}}.php', 2, _AM_{{moduleUpper}}_{{entityUpper}}_DELETED);
        }
        break;
}

xoops_cp_footer();
TPL;
    }

    private function listTemplate(): string
    {
        return <<<'TPL'
<h3><{$smarty.const._AM_{{moduleUpper}}_{{entityUpper}}_LIST}></h3>

<div style="margin-bottom: 10px;">
    <a href="{{entityLower}}.php?op=edit" class="xmf-btn xmf-btn--sm xmf-btn--primary">
        <{$smarty.const._AM_{{moduleUpper}}_{{entityUpper}}_ADD}>
    </a>
</div>

<table class="xmf-table" cellspacing="1">
    <thead>
    <tr class="head">
{{headerCols}}        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <{foreach from=$items item=item}>
    <tr class="<{cycle values='even,odd'}>">
{{dataCols}}        <td>
            <a href="{{entityLower}}.php?op=edit&{{primaryKey}}=<{$item.{{primaryKey}}}>" class="xmf-btn xmf-btn--xs xmf-btn--default">Edit</a>
            <a href="{{entityLower}}.php?op=delete&{{primaryKey}}=<{$item.{{primaryKey}}}>&XOOPS_TOKEN_REQUEST=<{$token}>" class="xmf-btn xmf-btn--xs xmf-btn--danger">Delete</a>
        </td>
    </tr>
    <{/foreach}>
    </tbody>
</table>
TPL;
    }
}
